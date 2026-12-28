<?php

namespace App\Http\Controllers;

use App\Enums\OrderPaymentCondition;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\StockReservationStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

final class CustomerController
{
    private const PHONE_RULE = 'regex:/\A\+[1-9][0-9]{6,14}\z/';

    public function register(Request $request): RedirectResponse
    {
        $this->normalizePhone($request);
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'phone' => ['required', self::PHONE_RULE, 'unique:users,phone'],
            'password' => ['bail', 'required', 'string', Password::min(12), 'confirmed',
                fn ($attribute, $value, $fail) => strlen($value) > 72 ? $fail('Use at most 72 bytes for the password.') : null],
        ]);

        try {
            $customer = DB::transaction(function () use ($data): User {
                $user = new User($data);
                $user->forceFill(['is_active' => true])->save();
                $user->assignRole(Role::findByName('customer', 'web'));

                return $user;
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (! str_contains($exception->errorInfo[2] ?? '', 'uq_users_phone')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['phone' => 'This phone number is already registered.']);
        }

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->route($request->input('next') === 'cart' ? 'store.cart' : 'customer.account');
    }

    public function login(Request $request): RedirectResponse
    {
        $this->normalizePhone($request);
        $credentials = $request->validate([
            'phone' => ['required', self::PHONE_RULE],
            'password' => 'required|string|max:72',
        ]);
        $guard = Auth::guard('customer');

        if (strlen($credentials['password']) > 72 || ! $guard->attemptWhen(
            $credentials + ['is_active' => true],
            fn (User $user) => $user->hasRole('customer', 'web')
        )) {
            throw ValidationException::withMessages(['phone' => 'These credentials do not match our records.']);
        }

        $request->session()->regenerate();

        return redirect()->route($request->input('next') === 'cart' ? 'store.cart' : 'customer.account');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->regenerate(true);

        return redirect()->route('store.home');
    }

    public function account(): View
    {
        $customer = Auth::guard('customer')->user();
        $orders = $customer->customerOrders()->latest()->paginate(20);

        return view('store.account', compact('customer', 'orders'));
    }

    public function order(string $number): View
    {
        $order = Order::whereBelongsTo(Auth::guard('customer')->user(), 'customer')
            ->where('order_number', $number)->with(['items.reservations', 'delivery', 'payments', 'statusHistories'])->firstOrFail();

        $pendingOnline = $order->payment_condition === OrderPaymentCondition::Prepaid
            && $order->payment_status === OrderPaymentStatus::Pending
            && $order->status !== OrderStatus::Cancelled;
        $canPay = $pendingOnline && $order->items->isNotEmpty() && $order->items->every(fn ($item) => $item->reservations->contains(fn ($reservation) => $reservation->status === StockReservationStatus::Active && $reservation->expires_at->isFuture()));
        $expiredPayment = $pendingOnline && ! $canPay;

        return view('store.order', compact('order', 'canPay', 'expiredPayment'));
    }

    private function normalizePhone(Request $request): void
    {
        if (is_string($phone = $request->input('phone'))) {
            $request->merge(['phone' => preg_replace('/[ ()-]/', '', trim($phone))]);
        }
    }
}
