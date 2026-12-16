@if ($cartItems->isEmpty())
  <p class="mb-6">Your cart is empty.</p>
  <a class="btn" href="{{ route('shop.index') }}">Shop all</a>
@else
  <div class="grid items-start gap-8 lg:grid-cols-[1fr_380px] lg:gap-16">
    <div class="border-y border-line">
      @include('partials.cart-lines')
    </div>
    <section class="bg-smoke p-4 md:p-6 lg:sticky lg:top-24" aria-labelledby="cart-total">
      <h2 id="cart-total" class="sr-only">Total</h2>
      <p class="mb-1 flex justify-between text-lg font-semibold"><span>Subtotal</span><x-money :amount="$subtotal" /></p>
      <p class="mb-6 text-sm text-mute">Delivery depends on your township and is added at checkout</p>
      <a class="btn w-full" href="{{ route('shop.checkout') }}">Checkout</a>
    </section>
  </div>
@endif
