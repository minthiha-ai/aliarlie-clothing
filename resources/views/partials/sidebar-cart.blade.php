@inject('cart', 'App\Services\CartService')
@php($cartItems = $cart->items())
@if ($cartItems->isEmpty())
  <div class="flex grow flex-col items-start gap-6 p-4 md:p-6">
    <p>Your cart is empty.</p>
    <a href="{{ route('shop.index') }}" class="btn">Shop all</a>
  </div>
@else
  <div class="grow overflow-y-auto px-4 md:px-6">
    @include('partials.cart-lines')
  </div>
  <div class="border-t border-line p-4 md:p-6">
    <p class="mb-1 flex justify-between text-lg font-semibold"><span>Subtotal</span><x-money :amount="$cart->subtotal($cartItems)" /></p>
    <p class="mb-4 text-sm text-mute">Delivery is added at checkout</p>
    <a href="{{ route('shop.checkout') }}" class="btn w-full">Checkout</a>
    <a href="{{ route('shop.cart') }}" class="btn btn-ghost mt-2 w-full">View cart</a>
  </div>
@endif
