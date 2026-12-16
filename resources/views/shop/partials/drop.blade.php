{{-- One stop in the opening scene. Without motion it is a plain block, so everything here works on its own. --}}
@php($product = $drop['product'])
<div class="drop" data-drop data-extras='@json($drop['extras'])' @if ($loop->first) data-active @endif>
  <a class="drop-photo" data-drop-photo href="{{ $product ? $product->url() : route('shop.index') }}" tabindex="-1" aria-hidden="true">
    <x-photo :path="$drop['image']" :eager="$loop->first" sizes="(min-width: 1024px) 50vw, 100vw" />
  </a>
  <div class="drop-copy">
    <h2 class="display quoted drop-title {{ mb_strlen($drop['title']) > 16 ? 'drop-title-long' : '' }}"><span data-title>{{ $drop['title'] }}</span></h2>
    @if ($product)
      <p class="flex flex-wrap gap-x-4 text-fog">
        <x-money :amount="$product->discount_price ?? $product->price" class="font-medium text-white" />
        @if ($product->availableSizes()->isNotEmpty())
          <span class="[word-spacing:0.3em]"><span class="sr-only">Sizes: </span>{{ $product->availableSizes()->join(' ') }}</span>
        @endif
      </p>
    @endif
    @if ($drop['description'])
      <p class="line-clamp-2 max-w-prose text-fog">{{ $drop['description'] }}</p>
    @endif
    <a href="{{ $product ? $product->url() : route('shop.index') }}" class="btn btn-invert">{{ $product?->instock ? 'Shop this drop' : 'Shop all' }}</a>
  </div>
</div>
