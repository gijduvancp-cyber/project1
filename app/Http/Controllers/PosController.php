<?php

namespace App\Http\Controllers;

use App\Domain\Orders\OrderPricing;
use App\Domain\Orders\PlaceOrder;
use App\Domain\Pos\Code128;
use App\Domain\Pos\Offline\DeviceState;
use App\Domain\Pos\PosAccess;
use App\Domain\Pos\Shifts;
use App\Enums\OrderSource;
use App\Models\CashierSession;
use App\Models\CashRegister;
use App\Models\Order;
use App\Models\PosDevice;
use App\Models\ProductVariant;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class PosController
{
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:255']);
        if (! Auth::guard('web')->attemptWhen($data, fn (User $user) => PosAccess::sell($user) || PosAccess::manage($user) || PosAccess::labels($user))) {
            throw ValidationException::withMessages(['email' => 'Kirish ma’lumotlari mos kelmadi.']);
        }

        $request->session()->regenerate();

        return redirect()->route('pos.home');
    }

    public function logout(Request $request): RedirectResponse
    {
        $actor = $this->actor();
        DB::transaction(function () use ($actor): void {
            $shift = $actor->cashierSessions()->open()->lockForUpdate()->first();
            if ($shift && DeviceState::get('lease.'.$shift->pos_device_id)) {
                throw ValidationException::withMessages(['offline' => 'Chiqishdan oldin oflayn navbatni solishtiring va juftlashni yakunlang.']);
            }
        }, 3);
        Auth::guard('web')->logout();
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return redirect()->route('pos.login');
    }

    public function index(): View
    {
        $actor = $this->actor();
        $shift = $actor->cashierSessions()->open()->with(['cashRegister', 'posDevice'])->first();

        return view('pos.index', [
            'actor' => $actor, 'shift' => $shift, 'sell' => PosAccess::sell($actor), 'manage' => PosAccess::manage($actor),
            'devices' => PosAccess::sell($actor) && ! $shift ? PosDevice::where('is_active', true)->whereHas('cashRegister', fn ($query) => $query->where('is_active', true))
                ->with('cashRegister')->orderBy('name')->limit(100)->get() : collect(),
        ]);
    }

    public function history(): View
    {
        $actor = $this->actor();
        abort_unless(PosAccess::sell($actor) || PosAccess::manage($actor), 403);
        $own = ! PosAccess::manage($actor);

        return view('pos.history', [
            'manage' => ! $own,
            'shifts' => CashierSession::query()->when($own, fn ($query) => $query->where('cashier_id', $actor->id))
                ->with(['cashRegister', 'cashier'])->latest('id')->paginate(15, pageName: 'shifts'),
            'sales' => Order::where('source', OrderSource::Pos)->when($own, fn ($query) => $query->where('created_by', $actor->id))
                ->latest('id')->paginate(20, pageName: 'sales'),
        ]);
    }

    public function provision(Request $request): RedirectResponse
    {
        abort_unless(PosAccess::manage($this->actor()), 403);
        $data = $request->validate([
            'name' => 'required|string|max:100', 'code' => 'required|alpha_dash:ascii|max:32|unique:cash_registers,code',
            'device' => 'required|string|max:100',
        ]);
        try {
            DB::transaction(function () use ($data): void {
                $register = CashRegister::create(['name' => $data['name'], 'code' => $data['code'], 'is_active' => true]);
                $register->posDevices()->create(['name' => $data['device'], 'is_active' => true]);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'Kassa kodi band.']);
        }

        return back()->with('pos_status', 'Kassa va qurilma yaratildi.');
    }

    public function open(Request $request, Shifts $shifts): RedirectResponse
    {
        $actor = $this->actor();
        abort_unless(PosAccess::sell($actor), 403);
        $data = $request->validate(['device' => 'required|integer|min:1', 'cash' => ['required', 'regex:'.Shifts::MONEY]]);
        $shifts->open($actor, (int) $data['device'], $data['cash']);

        return redirect()->route('pos.home')->with('pos_status', 'Smena ochildi.');
    }

    public function close(Request $request, Shifts $shifts, int $id): RedirectResponse
    {
        $actor = $this->actor();
        abort_unless(PosAccess::sell($actor) || PosAccess::manage($actor), 403);
        $data = $request->validate(['cash' => ['required', 'regex:'.Shifts::MONEY]]);
        $shifts->close($actor, $id, $data['cash']);

        return redirect()->route('pos.history')->with('pos_status', 'Smena yopildi.');
    }

    public function movement(Request $request, Shifts $shifts, int $id): RedirectResponse
    {
        $actor = $this->actor();
        abort_unless(PosAccess::manage($actor), 403);
        $data = $request->validate(['type' => 'required|in:1,2', 'reason' => 'required|string|max:255',
            'amount' => ['required', 'numeric', 'gt:0', 'regex:'.Shifts::MONEY]]);
        $shifts->movement($actor, $id, $data);

        return back()->with('pos_status', 'Naqd pul harakati yozildi.');
    }

    public function lookup(Request $request): JsonResponse
    {
        $this->assertOpen();
        // Read the query value as a string, without interpreting leading zeros.
        $term = $request->validate(['q' => 'required|string|max:100', 'exact' => 'nullable|boolean'])['q'];
        $variants = self::variants()->when($request->boolean('exact'),
            fn ($query) => $query->where('barcode', $term)->whereRaw('BINARY barcode = ?', [$term])->limit(1),
            fn ($query) => self::search($query, $term)->limit(20)
        )->get();

        return response()->json($variants->map(fn (ProductVariant $variant) => $this->summary($variant)));
    }

    public function quote(Request $request): JsonResponse
    {
        $this->assertOpen();
        $lines = $request->validate([
            'items' => 'present|array|max:50',
            'items.*.product_variant_id' => 'required|integer|distinct',
            'items.*.quantity' => 'required|integer|min:1|max:2147483647',
        ])['items'];
        $variants = self::variants()->whereKey(array_column($lines, 'product_variant_id'))->get()->keyBy('id');
        $requestedByPool = [];
        foreach ($lines as $line) {
            $variant = $variants->get($line['product_variant_id']);
            if ($variant) {
                $requestedByPool[$variant->pool_variant_id] = ($requestedByPool[$variant->pool_variant_id] ?? 0) + (int) $line['quantity'];
            }
        }
        $total = BigDecimal::zero()->toScale(2);
        $rows = [];
        foreach ($lines as $line) {
            $variant = $variants->get($line['product_variant_id']);
            $quantity = (int) $line['quantity'];
            if (! $variant || ($variant->inventory?->available_quantity ?? 0) < $requestedByPool[$variant->pool_variant_id]) {
                throw ValidationException::withMessages(['items' => 'Mahsulot yoki tanlangan miqdor mavjud emas.']);
            }

            $product = $variant->productColor->product;
            $base = BigDecimal::of($variant->price_override ?? $product->base_price);
            $discount = OrderPricing::discount($base, $quantity, $product->discounts->first());
            $price = $base->multipliedBy($quantity)->minus($discount);
            $total = $total->plus($price);
            $rows[] = $this->summary($variant) + ['quantity' => $quantity, 'discount' => (string) $discount->toScale(2), 'total' => (string) $price];
        }

        return response()->json(['items' => $rows, 'total' => (string) $total]);
    }

    public function postSale(Request $request, PlaceOrder $orders): JsonResponse
    {
        $actor = $this->actor();
        abort_unless(PosAccess::sell($actor), 403);
        $request->validate([
            'expected_total' => ['required', 'regex:'.Shifts::MONEY],
            'tender' => ['required_if:method,1', 'nullable', 'regex:'.Shifts::MONEY],
        ]);
        $order = $orders->sell($actor, $request->all());

        return response()->json(['receipt' => route('pos.receipt', $order->order_number), 'number' => $order->order_number]);
    }

    public function receipt(Request $request, string $number): View
    {
        $actor = $this->actor();
        abort_unless(PosAccess::sell($actor) || PosAccess::manage($actor), 403);
        $order = Order::where('source', OrderSource::Pos)->where('order_number', $number)
            ->when(! PosAccess::manage($actor), fn ($query) => $query->where('created_by', $actor->id))
            ->with(['items', 'payments', 'creator', 'cashierSession.cashRegister'])->firstOrFail();

        return view('pos.receipt', ['order' => $order, 'width' => $request->query('width') === '58' ? 58 : 80]);
    }

    public function labels(Request $request): View
    {
        abort_unless(PosAccess::labels($this->actor()), 403);
        $q = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '';

        return view('pos.labels', ['variants' => self::search(self::variants(), $q)->orderBy('id')->paginate(24)->withQueryString(), 'q' => $q]);
    }

    public function printLabels(Request $request): View
    {
        abort_unless(PosAccess::labels($this->actor()), 403);
        $data = $request->validate(['selected' => 'required|array|max:24', 'selected.*' => 'required|integer|distinct',
            'quantity' => 'required|array|max:24', 'quantity.*' => 'required|integer|between:1,30']);
        $variants = self::variants()->whereKey($data['selected'])->get();
        $labels = [];
        foreach ($variants as $variant) {
            $quantity = (int) ($data['quantity'][$variant->id] ?? 1);
            $labels[] = ['name' => $this->summary($variant)['name'], 'barcode' => $variant->barcode,
                'quantity' => $quantity, 'pattern' => Code128::encode($variant->barcode)];
        }

        return view('pos.print-labels', compact('labels'));
    }

    private function actor(): User
    {
        $user = Auth::guard('web')->user();
        abort_unless(PosAccess::sell($user) || PosAccess::manage($user) || PosAccess::labels($user), 403);

        return $user;
    }

    private function assertOpen(): void
    {
        $actor = $this->actor();
        abort_unless(PosAccess::sell($actor) && $actor->cashierSessions()->open()->exists(), 403);
    }

    private static function variants(): Builder
    {
        return ProductVariant::active()->whereHas('productColor.product', fn ($query) => $query->active())
            ->with(['size', 'inventory', 'productColor.color',
                'productColor.product.discounts' => fn ($query) => $query->currentlyActive()->orderByDesc('starts_at')->orderByDesc('id')->limit(1)]);
    }

    private static function search(Builder $query, string $term): Builder
    {
        return $term === '' ? $query : $query->where(fn ($query) => $query
            ->where('barcode', $term)->orWhere('sku', 'like', $term.'%')
            ->orWhereHas('productColor.product', fn ($product) => $product->where('name', 'like', '%'.$term.'%')->orWhere('article', 'like', $term.'%')));
    }

    private function summary(ProductVariant $variant): array
    {
        return [
            'id' => $variant->id, 'sku' => $variant->sku,
            'name' => $variant->productColor->product->name.' · '.$variant->productColor->color->name.' · '.$variant->size->name,
            'available' => $variant->inventory?->available_quantity ?? 0,
        ];
    }
}
