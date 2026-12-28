<?php

namespace App\Http\Controllers;

use App\Domain\Pos\Offline\Allocations;
use App\Domain\Pos\Offline\Pairing;
use App\Domain\Pos\Offline\SynchronizeSale;
use App\Domain\Pos\PosAccess;
use App\Domain\Pos\Shifts;
use App\Enums\OfflineAllocationStatus;
use App\Enums\PosSyncOperationStatus;
use App\Models\OfflineAllocation;
use App\Models\PosDevice;
use App\Models\PosSyncOperation;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class OfflinePosController
{
    public function token(Request $request): JsonResponse
    {
        abort_unless(PosAccess::sell($this->actor()), 403);

        return response()->json(['token' => $request->session()->token(), 'actor' => $this->actor()->id]);
    }

    public function bootstrap(Request $request, Pairing $pairing): JsonResponse
    {
        return response()->json($pairing->bootstrap($this->actor(), $this->secret($request)));
    }

    public function sync(Request $request, SynchronizeSale $sync): JsonResponse
    {
        $data = $request->validate([
            'device' => 'required|integer|min:1|max:9007199254740991',
            'shift' => 'required|integer|min:1|max:9007199254740991',
            'uuid' => 'required|uuid', 'sequence' => 'required|integer|min:1|max:9007199254740991',
            'occurred' => 'required|integer|min:1|max:4102444800',
            'total' => ['required', 'string', 'regex:'.Shifts::MONEY],
            'hash' => 'required|string|regex:/\A[a-f0-9]{64}\z/',
            'items' => 'required|array|min:1|max:50',
            'items.*.id' => 'required|integer|distinct|min:1|max:9007199254740991',
            'items.*.quantity' => 'required|integer|min:1|max:2147483647',
        ]);

        return response()->json($sync->run($this->actor(), $this->secret($request), $data));
    }

    public function finish(Request $request, Pairing $pairing): JsonResponse
    {
        $data = $request->validate(['device' => 'required|integer|min:1', 'shift' => 'required|integer|min:1', 'cursor' => 'required|integer|min:0']);
        $pairing->finish($this->actor(), (int) $data['device'], (int) $data['shift'], $this->secret($request), (int) $data['cursor']);

        return response()->json(['finished' => true]);
    }

    public function manage(): View
    {
        $this->manager();

        return view('pos.offline-management', [
            'devices' => PosDevice::where('is_active', true)->with('cashRegister')->orderBy('name')->limit(100)->get(),
            'allocations' => OfflineAllocation::where('status', OfflineAllocationStatus::Active)->with('posDevice', 'productVariant')->latest('id')->simplePaginate(25, pageName: 'allocations'),
            'rejected' => PosSyncOperation::where('status', PosSyncOperationStatus::Rejected)->with('posDevice')->latest('id')->simplePaginate(25, pageName: 'rejected'),
        ]);
    }

    public function allocate(Request $request, Allocations $allocations): RedirectResponse
    {
        $actor = $this->manager();
        $data = $request->validate([
            'device' => 'required|integer|min:1', 'sku' => 'required|string|max:64',
            'quantity' => 'required|integer|min:1|max:2147483647',
        ]);
        $variant = ProductVariant::where('sku', $data['sku'])->first();
        if (! $variant) {
            throw ValidationException::withMessages(['sku' => 'SKU topilmadi.']);
        }
        $allocations->add($actor, (int) $data['device'], $variant->id, (int) $data['quantity']);

        return back()->with('pos_status', 'Qoldiq ajratildi.');
    }

    public function release(Allocations $allocations, int $id): RedirectResponse
    {
        $allocations->release($this->manager(), $id);

        return back()->with('pos_status', 'Qolgan ajratma qaytarildi.');
    }

    public function review(Request $request, Pairing $pairing, int $id): RedirectResponse
    {
        $actor = $this->manager();
        $note = $request->validate(['note' => 'required|string|max:500'])['note'];
        $pairing->review($actor, $id, $note);

        return back()->with('pos_status', 'Tekshiruv saqlandi.');
    }

    public function abandon(Request $request, Pairing $pairing, int $id): RedirectResponse
    {
        $actor = $this->manager();
        $input = $request->validate(['note' => 'required|string|max:500', 'confirmed' => 'accepted']);
        $pairing->abandon($actor, $id, $input['note']);

        return back()->with('pos_status', 'Qurilma o‘chirildi va tekshiruv saqlandi.');
    }

    private function secret(Request $request): string
    {
        $secret = $request->header('X-POS-Pairing', '');
        abort_unless(preg_match('/\A[a-f0-9]{64}\z/', $secret) === 1, 403);

        return $secret;
    }

    private function actor(): User
    {
        return Auth::guard('web')->user();
    }

    private function manager(): User
    {
        $actor = $this->actor();
        abort_unless(PosAccess::manage($actor), 403);

        return $actor;
    }
}
