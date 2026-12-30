<?php

namespace App\Http\Controllers;

use App\Domain\Operations\Audit;
use App\Domain\Operations\Drawer;
use App\Domain\Operations\Settlements;
use App\Domain\Operations\Staff;
use App\Domain\Operations\StockCount;
use App\Domain\Operations\StoreProfile;
use App\Domain\Pos\Shifts;
use App\Enums\SalesReturnStatus;
use App\Models\AuditLog;
use App\Models\CashierSession;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\ProductVariant;
use App\Models\SalesReturn;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class OperationsController
{
    public function index(Request $request, string $section): View
    {
        $this->actor($request, $section);
        $sku = $request->validate(['sku' => 'nullable|string|max:64'])['sku'] ?? '';
        $reference = $request->validate(['reference' => 'nullable|uuid'])['reference'] ?? null;
        $data = match ($section) {
            'staff' => ['records' => User::whereHas('roles', fn ($query) => $query->whereIn('name', Staff::ROLES)->where('guard_name', 'web'))
                ->whereDoesntHave('roles', fn ($query) => $query->where('name', 'customer'))->with('roles')->orderBy('name')->simplePaginate(20), 'history' => $this->history(['staff.created', 'staff.updated'])],
            'settings' => ['values' => StoreProfile::values(), 'history' => $this->history(['settings.updated'])],
            'stock' => [
                'variant' => $sku === '' ? null : ProductVariant::where('sku', $sku)->with(['inventory', 'productColor.product', 'productColor.color', 'size'])->first(),
                'records' => AuditLog::where('action', 'inventory.counted')->with('actor')->latest('id')->simplePaginate(20),
            ],
            'settlements' => $this->settlementData($reference),
            'expenses' => [
                'categories' => ExpenseCategory::orderBy('name')->limit(1000)->get(),
                'records' => Expense::with(['expenseCategory', 'user'])->latest('id')->simplePaginate(20),
                'shifts' => $this->openShifts(),
            ],
            'audit' => ['records' => AuditLog::whereIn('action', [
                'refund.recorded', 'exchange.quoted', 'exchange.collected', 'expense.recorded', 'expense.category_created',
            ])->with('actor')->latest('id')->simplePaginate(30)],
        };

        return view('operations.'.$section, $data + ['section' => $section, 'sku' => $sku]);
    }

    public function write(Request $request, string $section): RedirectResponse
    {
        $actor = $this->actor($request, $section);
        try {
            match ($section) {
                'staff' => $this->staff($request, $actor),
                'settings' => StoreProfile::write($actor, $request->validate(StoreProfile::rules())),
                'stock' => $this->stock($request, $actor),
                'settlements' => $this->settlement($request, $actor),
                'expenses' => $this->expense($request, $actor),
                default => abort(405),
            };
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['record' => 'Bu raqam yoki nom avval ishlatilgan.']);
        }

        return back()->with('operation_status', 'Yozuv saqlandi.');
    }

    private function actor(Request $request, string $section): User
    {
        $actor = $request->user('web');
        abort_unless($actor && ! $actor->hasRole('cashier') && $actor->canAccessPanel(Filament::getPanel('admin')), 403);
        abort_unless(match ($section) {
            'staff' => Staff::permits($actor),
            'settings' => $actor->can('users.manage'),
            'stock' => $actor->can('inventory.manage'),
            'settlements', 'expenses', 'audit' => Settlements::permits($actor),
            default => false,
        }, 403);

        return $actor;
    }

    private function staff(Request $request, User $actor): void
    {
        $create = ! $request->filled('staff_id');
        $data = $request->validate([
            'staff_id' => 'nullable|integer|min:1', 'name' => $create ? 'required|string|max:150' : 'exclude',
            'email' => $create ? 'required|email|max:255|unique:users,email' : 'exclude',
            'role' => 'required|in:'.implode(',', Staff::ROLES), 'active' => 'required|boolean',
            'current_password' => 'required|current_password:web',
            'password' => [$create ? 'required' : 'nullable', 'string', 'max:72', 'confirmed', Password::min(12)->letters()->numbers()],
        ]);
        app(Staff::class)->save($actor, $data, isset($data['staff_id']) ? (int) $data['staff_id'] : null);
    }

    private function stock(Request $request, User $actor): void
    {
        $data = $request->validate([
            'sku' => 'required|string|max:64', 'expected' => 'required|integer|between:0,4294967295',
            'counted' => 'required|integer|between:0,4294967295', 'reason' => 'required|string|max:255',
        ]);
        app(StockCount::class)->post($actor, $data['sku'], (int) $data['expected'], (int) $data['counted'], $data['reason']);
    }

    private function settlementData(?string $reference): array
    {
        $return = $reference ? SalesReturn::byUuid($reference)->where('status', SalesReturnStatus::Completed)
            ->with(['order.payments', 'replacementOrder', 'refunds.payment'])->first() : null;
        $quoted = null;
        if ($return?->replacement_order_id) {
            try {
                $quoted = app(Settlements::class)->replacementValue($return);
            } catch (ValidationException) {
                // Older exchanges retained the replacement without a price snapshot.
            }
        }

        return ['record' => $return, 'reference' => $reference, 'shifts' => $this->openShifts(),
            'credit' => $return ? Settlements::credit($return) : null, 'quoted' => $quoted,
            'recent' => SalesReturn::where('status', SalesReturnStatus::Completed)->with('order')->latest('id')->limit(20)->get()];
    }

    private function settlement(Request $request, User $actor): void
    {
        $data = $request->validate([
            'action' => 'required|in:refund,collect', 'return_id' => 'required|integer|min:1',
            'payment' => 'required_if:action,refund|nullable|integer|min:1', 'method' => 'required_if:action,collect|nullable|in:1,2',
            'request_id' => 'required|uuid', 'amount' => ['required', 'numeric', 'gt:0', 'regex:'.Shifts::MONEY],
            'reference' => 'nullable|string|ascii|max:191', 'shift' => 'nullable|integer|min:1', 'confirmed' => 'nullable|accepted',
        ]);
        $service = app(Settlements::class);
        if ($data['action'] === 'refund') {
            $service->refund($actor, (int) $data['return_id'], $data);
        } else {
            $service->collect($actor, (int) $data['return_id'], $data);
        }
    }

    private function expense(Request $request, User $actor): void
    {
        $action = $request->validate(['action' => 'required|in:category,expense'])['action'];
        if ($action === 'category') {
            $data = $request->validate(['name' => 'required|string|max:150|unique:expense_categories,name', 'description' => 'nullable|string|max:500']);
            DB::transaction(function () use ($actor, $data): void {
                $category = ExpenseCategory::create($data);
                Audit::record($actor, 'expense.category_created', $category, after: ['name' => $category->name]);
            });

            return;
        }

        $data = $request->validate([
            'expense_category_id' => 'required|integer|exists:expense_categories,id',
            'amount' => ['required', 'numeric', 'gt:0', 'regex:'.Shifts::MONEY], 'description' => 'required|string|max:500',
            'expense_date' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Tashkent')->toDateString(),
            'shift' => 'nullable|integer|min:1', 'confirmed' => 'accepted',
        ]);
        DB::transaction(function () use ($actor, $data): void {
            $shift = isset($data['shift']) ? Drawer::shift($data['shift']) : null;
            if ($shift && ($data['expense_date'] !== now('Asia/Tashkent')->toDateString() || Drawer::expected($shift)->isLessThan($data['amount']))) {
                throw ValidationException::withMessages(['shift' => 'Kassa xarajati bugungi sana va yetarli naqd pulni talab qiladi.']);
            }

            $expense = new Expense($data);
            $expense->forceFill(['user_id' => $actor->id, 'cashier_session_id' => $shift?->id, 'amount' => $data['amount']])->save();
            Audit::record($actor, 'expense.recorded', $expense, after: [
                'category' => $expense->expense_category_id, 'amount' => $expense->amount, 'shift' => $shift?->id,
            ]);
        }, 3);
    }

    private function history(array $actions): Collection
    {
        return AuditLog::whereIn('action', $actions)->with('actor')->latest('id')->limit(20)->get();
    }

    private function openShifts(): \Illuminate\Database\Eloquent\Collection
    {
        return CashierSession::open()->with(['cashRegister', 'cashier'])->orderByDesc('id')->limit(100)->get();
    }
}
