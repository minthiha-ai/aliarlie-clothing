<ul class="divide-y divide-line">
  @foreach ($cartItems as $key => $item)
    @php($button = 'inline-flex size-11 items-center justify-center hover:bg-smoke disabled:text-fog')
    <li class="flex gap-4 py-4">
      <a href="{{ route('shop.product', $item['product_id']) }}" class="size-24 shrink-0 bg-smoke" tabindex="-1" aria-hidden="true">
        <x-photo :path="$item['image'] ?? null" sizes="96px" />
      </a>
      <div class="flex min-w-0 grow flex-col">
        <div class="flex justify-between gap-4">
          <a href="{{ route('shop.product', $item['product_id']) }}" class="leading-snug font-medium hover:underline">{{ $item['name'] }}</a>
          <x-money :amount="$item['price'] * $item['quantity']" class="font-medium" />
        </div>
        <p class="mt-1 text-sm text-mute">{{ $item['variant'] }}</p>
        <div class="mt-auto flex items-center justify-between pt-2">
          <div class="flex items-center border border-line" role="group" aria-label="Quantity of {{ $item['name'] }}">
            <button type="button" class="{{ $button }}" data-cart-url="{{ route('shop.cart.update') }}" data-cart-key="{{ $key }}" data-quantity="{{ $item['quantity'] - 1 }}" data-focus-key="{{ $key }}-less" @disabled($item['quantity'] <= 1) aria-label="One less"><x-shop-icon name="minus" class="size-4" /></button>
            <span class="w-8 text-center tabular-nums">{{ $item['quantity'] }}</span>
            <button type="button" class="{{ $button }}" data-cart-url="{{ route('shop.cart.update') }}" data-cart-key="{{ $key }}" data-quantity="{{ $item['quantity'] + 1 }}" data-focus-key="{{ $key }}-more" aria-label="One more"><x-shop-icon name="plus" class="size-4" /></button>
          </div>
          <button type="button" class="link min-h-11 text-sm" data-cart-url="{{ route('shop.cart.remove') }}" data-cart-key="{{ $key }}" data-focus-key="{{ $key }}-remove">Remove<span class="sr-only"> {{ $item['name'] }}</span></button>
        </div>
      </div>
    </li>
  @endforeach
</ul>
