@extends('layouts.app')

@section('title', 'Checkout | AliarLIE Clothing')

@section('content')
  @php
    $customerPhone = str_starts_with((string) $customer->phone, 'google-') ? '' : $customer->phone;
    $paymentMethod = $payments->isEmpty() ? 'cod' : old('payment_method', 'cod');
  @endphp

  <x-page-head title="Checkout" />

  <form action="{{ route('shop.checkout.store') }}" method="POST" enctype="multipart/form-data" class="shell grid items-start gap-10 lg:grid-cols-[1fr_400px] lg:gap-16" data-once>
    @csrf
    <div class="max-w-2xl space-y-10">
      <section aria-labelledby="delivery-title">
        <h2 id="delivery-title" class="mb-4 text-xl font-semibold">Delivery</h2>
        <div class="space-y-4">
          <x-field name="billing_name" label="Receiver’s name" :value="old('billing_name', $defaultAddress?->receiver_name ?? $customer->name)" autocomplete="name" required />
          <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="billing_phone" label="Phone" type="tel" :value="old('billing_phone', $defaultAddress?->phone ?? $customerPhone)" autocomplete="tel" hint="We call this number to deliver" required />
            <x-field name="billing_email" label="Email" type="email" :value="old('billing_email', $customer->email)" autocomplete="email" hint="For updates about this order" required />
          </div>
          <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="billing_state_region_id" label="State or region" type="select" required
              :data-townships-url="route('shop.account.townships')" data-township-field="billing_township_id"
              :data-township="old('billing_township_id', $defaultAddress?->township_id)">
              <option value="">Choose a state or region</option>
              @foreach ($stateRegions as $region)
                <option value="{{ $region->id }}" @selected((string) old('billing_state_region_id', $defaultAddress?->state_region_id) === (string) $region->id)>{{ $region->name }}</option>
              @endforeach
            </x-field>
            <x-field name="billing_township_id" label="Township" type="select" required disabled>
              <option value="">Choose a state or region first</option>
            </x-field>
          </div>
          <x-field name="billing_address_line1" label="Address" :value="old('billing_address_line1', $defaultAddress?->address)" autocomplete="street-address" hint="House number, street and ward" maxlength="255" required />
          <x-field name="order_notes" label="Notes for us" type="textarea" :value="old('order_notes')" optional />
        </div>
      </section>

      <section aria-labelledby="payment-title">
        <h2 id="payment-title" class="mb-4 text-xl font-semibold">Payment</h2>
        <fieldset class="space-y-2">
          <legend class="sr-only">How do you want to pay?</legend>
          <label class="pay-card">
            <input type="radio" name="payment_method" value="cod" class="mt-1 size-5 accent-ink" @checked($paymentMethod === 'cod')>
            <span><span class="block font-medium">Cash on delivery</span><span class="text-sm text-mute">Pay when your order arrives</span></span>
          </label>
          @if ($payments->isNotEmpty())
            <label class="pay-card">
              <input type="radio" name="payment_method" value="online_payment" class="mt-1 size-5 accent-ink" @checked($paymentMethod === 'online_payment')>
              <span><span class="block font-medium">Online payment</span><span class="text-sm text-mute">Transfer now and upload a screenshot</span></span>
            </label>
          @endif
          @error('payment_method')
            <p class="text-sm font-medium text-red-text">{{ $message }}</p>
          @enderror
        </fieldset>

        @if ($payments->isNotEmpty())
          <div data-payment-accounts class="mt-6 space-y-6" @if ($paymentMethod !== 'online_payment') hidden @endif>
            <fieldset>
              <legend class="mb-2 text-sm font-medium">1. Transfer <span data-transfer class="font-semibold">the total</span> to one of these accounts</legend>
              <div class="space-y-2">
                @foreach ($payments as $payment)
                  <label class="pay-card items-center">
                    <input type="radio" name="payment_id" value="{{ $payment->id }}" @checked((string) old('payment_id') === (string) $payment->id)>
                    <span class="min-w-0 grow">
                      <span class="block font-medium">{{ $payment->name }}</span>
                      @if ($payment->number)
                        <span class="tabular-nums">{{ $payment->number }}</span>
                      @endif
                    </span>
                    @if ($payment->payment_logo)
                      <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($payment->payment_logo) }}" target="_blank" rel="noopener" class="relative z-10 size-28 shrink-0 bg-white" aria-label="Open the {{ $payment->name }} image">
                        <x-photo :path="$payment->payment_logo" class="object-contain!" />
                      </a>
                    @endif
                  </label>
                @endforeach
              </div>
              @error('payment_id')
                <p class="mt-2 text-sm font-medium text-red-text">{{ $message }}</p>
              @enderror
            </fieldset>
            <x-field name="payment_proof_photo" label="2. Upload a screenshot of the transfer" type="file" accept="image/*" hint="An image, up to 2 MB" class="file:mr-4 file:h-8 file:border-0 file:bg-ink file:px-4 file:text-sm file:font-medium file:text-white" />
          </div>
        @endif
      </section>
    </div>

    <section class="bg-smoke p-4 md:p-6 lg:sticky lg:top-24" aria-labelledby="summary-title" data-summary data-subtotal="{{ $subtotal }}">
      <div class="mb-2 flex items-center justify-between">
        <h2 id="summary-title" class="text-xl font-semibold">Your order</h2>
        <a href="{{ route('shop.cart') }}" class="link text-sm">Change</a>
      </div>
      <ul class="divide-y divide-line">
        @foreach ($cartItems as $item)
          <li class="flex gap-3 py-3">
            <div class="size-16 shrink-0"><x-photo :path="$item['image'] ?? null" sizes="96px" /></div>
            <div class="min-w-0 grow">
              <p class="leading-snug font-medium">{{ $item['name'] }}</p>
              <p class="text-sm text-mute">{{ $item['variant'] }}, qty {{ $item['quantity'] }}</p>
            </div>
            <x-money :amount="$item['price'] * $item['quantity']" />
          </li>
        @endforeach
      </ul>
      <dl class="space-y-2 border-t border-line pt-4">
        <div class="flex justify-between"><dt>Subtotal</dt><dd><x-money :amount="$subtotal" /></dd></div>
        <div class="flex justify-between"><dt>Delivery</dt><dd data-delivery class="tabular-nums" aria-live="polite">Choose a township</dd></div>
        <div class="flex justify-between pt-2 text-lg font-semibold"><dt>Total</dt><dd data-total class="tabular-nums" aria-live="polite">MMK {{ number_format($subtotal) }}</dd></div>
      </dl>
      <button class="btn mt-6 w-full" type="submit" data-busy="Placing your order">Place order</button>
    </section>
  </form>
@endsection
