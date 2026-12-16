@extends('layouts.app')

@section('title', "Order {$order->order_code} | AliarLIE Clothing")

@section('content')
  @php
    $shipping = $order->addresses->firstWhere('type', 'shipping');
    $steps = $order->progressSteps();
    $currentStep = array_search($order->status, array_keys($steps), true);
  @endphp

  <x-page-head :title="$order->order_code">
    <p class="mt-2 text-mute">Placed {{ $order->created_at?->format('j M Y') }}</p>
  </x-page-head>
  @include('shop.partials.account-nav')

  <div class="shell grid items-start gap-10 lg:grid-cols-[1fr_380px] lg:gap-16">
    <div>
      <section class="bg-ink p-4 text-white md:p-6" aria-label="Status">
        <p class="display text-4xl">{{ \App\Enums\OrderStatus::from($order->status)->name }}</p>
        <p class="mt-2 max-w-prose text-fog">{{ $order->statusMessage() }}</p>
        @if ($currentStep !== false)
          <ol class="mt-6 grid auto-cols-fr grid-flow-col gap-1">
            @foreach ($steps as $label)
              <li class="border-t-4 pt-2 text-sm {{ $loop->index <= $currentStep ? 'border-lie' : 'border-coal text-fog' }}" @if ($loop->index === $currentStep) aria-current="step" @endif>{{ $label }}</li>
            @endforeach
          </ol>
        @endif
      </section>

      <section class="mt-8" aria-labelledby="items-title">
        <h2 id="items-title" class="mb-2 text-xl font-semibold">Items</h2>
        <ul class="divide-y divide-line border-y border-line">
          @forelse ($order->items as $item)
            <li class="flex gap-4 py-4">
              <div class="size-20 shrink-0"><x-photo :path="$item->productVariant?->product?->images->sortByDesc('is_primary')->first()?->image_path" sizes="80px" class="text-center text-xs!" /></div>
              <div class="min-w-0 grow">
                <p class="font-medium">{{ $item->product_name ?? 'Product' }}</p>
                <p class="text-sm text-mute">{{ collect([$item->variantLabel(), "qty {$item->quantity}"])->filter()->join(', ') }}</p>
              </div>
              <x-money :amount="$item->price * $item->quantity" />
            </li>
          @empty
            <li class="py-4 text-mute">Item details are not available for this order.</li>
          @endforelse
        </ul>
        <dl class="mt-4 space-y-2">
          <div class="flex justify-between"><dt>Delivery</dt><dd><x-money :amount="$order->delivery_fees" /></dd></div>
          <div class="flex justify-between text-lg font-semibold"><dt>Total</dt><dd><x-money :amount="$order->total_amount" /></dd></div>
        </dl>
      </section>
    </div>

    <div class="space-y-8">
      <section aria-labelledby="to-title">
        <h2 id="to-title" class="mb-2 font-semibold">Delivery to</h2>
        @if ($shipping)
          <address class="leading-relaxed not-italic">
            {{ $shipping->receiver_name }}<br>{{ $shipping->phone }}<br>{{ $shipping->address_line1 }}<br>
            @if ($shipping->address_line2){{ $shipping->address_line2 }}<br>@endif
            {{ $shipping->township }}, {{ $shipping->city }}
          </address>
        @else
          <p class="text-mute">Not available</p>
        @endif
      </section>
      <section aria-labelledby="paid-title">
        <h2 id="paid-title" class="mb-2 font-semibold">Payment</h2>
        <p>{{ $order->payment_method === 'online_payment' ? 'Online payment' : 'Cash on delivery' }}</p>
        @if ($order->payment_proof_photo)
          <a href="{{ $order->paymentProofUrl() }}" target="_blank" rel="noopener" class="link inline-flex min-h-11 items-center">View your payment screenshot</a>
        @endif
      </section>
      @if ($order->notes)
        <section aria-labelledby="notes-title">
          <h2 id="notes-title" class="mb-2 font-semibold">Your notes</h2>
          <p class="whitespace-pre-line">{{ $order->notes }}</p>
        </section>
      @endif
      @if ($order->canBeCancelledByCustomer())
        <form method="POST" action="{{ route('shop.orders.cancel', $order->id) }}" data-confirm="Cancel this order? This cannot be undone.">
          @csrf
          <button type="submit" class="btn btn-ghost btn-small">Cancel order</button>
        </form>
      @else
        <p class="text-sm text-mute">Something wrong? <a class="link" href="{{ route('contact') }}">Contact us</a></p>
      @endif
    </div>
  </div>
@endsection
