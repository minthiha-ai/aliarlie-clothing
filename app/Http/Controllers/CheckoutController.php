<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutException;
use App\Http\Requests\CheckoutRequest;
use App\Models\Banner;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StateRegion;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class CheckoutController extends Controller
{
    private const CART_CHANGED = 'Some prices or quantities in your cart changed. Please review your order before placing it.';

    public function __construct(private readonly CartService $cart) {}

    public function show(): View|RedirectResponse
    {
        $changed = $this->cart->refresh();
        $cartItems = $this->cart->items();

        if ($cartItems->isEmpty()) {
            return redirect()
                ->route('shop.cart')
                ->with('error', 'Your cart is empty.');
        }

        if ($changed) {
            session()->now('warning', self::CART_CHANGED);
        }

        $customer = Auth::guard('customer')->user();

        return view('shop.checkout', [
            'cartItems' => $cartItems,
            'subtotal' => $this->cart->subtotal($cartItems),
            'payments' => Payment::query()->availableOnline()->orderBy('name')->get(),
            'banner' => Banner::forPage('shop'),
            'stateRegions' => StateRegion::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'code', 'name']),
            'defaultAddress' => $customer->addresses()
                ->with(['stateRegion', 'townshipRelation'])
                ->latest()
                ->first(),
            'customer' => $customer,
        ]);
    }

    public function store(CheckoutRequest $request, OrderService $orders): RedirectResponse
    {
        // Never charge a price or quantity the customer has not seen.
        if ($this->cart->refresh()) {
            return redirect()
                ->route($this->cart->items()->isEmpty() ? 'shop.cart' : 'shop.checkout')
                ->withInput($request->except('payment_proof_photo'))
                ->with('warning', self::CART_CHANGED);
        }

        $cartItems = $this->cart->items();

        if ($cartItems->isEmpty()) {
            return redirect()
                ->route('shop.cart')
                ->with('error', 'Your cart is empty.');
        }

        $data = $request->validated();

        $paymentProof = $data['payment_method'] === 'online_payment'
            ? $request->file('payment_proof_photo')->store('payments/proofs', Order::PROOF_DISK)
            : null;

        try {
            $order = $orders->place(Auth::guard('customer')->user(), $data, $cartItems, $paymentProof);
        } catch (Throwable $exception) {
            if ($paymentProof) {
                Storage::disk(Order::PROOF_DISK)->delete($paymentProof);
            }

            $message = 'We could not place your order. Please try again.';

            if ($exception instanceof CheckoutException) {
                $message = $exception->getMessage();
            } else {
                report($exception);
            }

            return back()
                ->withInput($request->except('payment_proof_photo'))
                ->with('error', $message);
        }

        $this->cart->clear();

        return redirect()
            ->route('shop.orders.show', $order->id)
            ->with('success', 'Order placed. We sent the details to your email.');
    }
}
