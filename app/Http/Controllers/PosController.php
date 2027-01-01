<?php

namespace App\Http\Controllers;

use App\Domain\Pos\Code128;
use App\Domain\Pos\PosAccess;
use App\Enums\OrderSource;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\SqlLike;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

final class PosController
{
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

    private static function variants(): Builder
    {
        return ProductVariant::active()->whereHas('productColor.product', fn ($query) => $query->active())
            ->with(['size', 'inventory', 'productColor.color',
                'productColor.product.discounts' => fn ($query) => $query->currentlyActive()->orderByDesc('starts_at')->orderByDesc('id')->limit(1)]);
    }

    private static function search(Builder $query, string $term): Builder
    {
        return $term === '' ? $query : $query->where(fn ($query) => $query
            ->where('barcode', $term)->orWhere('sku', 'like', SqlLike::prefix($term))
            ->orWhereHas('productColor.product', fn ($product) => $product->where('name', 'like', SqlLike::contains($term))->orWhere('article', 'like', SqlLike::prefix($term))));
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
