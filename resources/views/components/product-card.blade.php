@props(['product', 'eager' => false])
@php
    $images = $product->images;
    $sizes = $product->availableSizes();
@endphp
<article class="group relative" data-tilt>
  <div class="perspective-distant">
  <div class="relative aspect-square overflow-hidden bg-smoke" data-unveil data-tilt-surface>
    <x-photo :path="$images->first()?->image_path" :eager="$eager" sizes="(min-width: 1024px) 25vw, (min-width: 768px) 33vw, 50vw" class="{{ $product->instock ? '' : 'opacity-60' }}" />
    @if ($images->count() > 1)
      <x-photo :path="$images[1]->image_path" sizes="(min-width: 1024px) 25vw, (min-width: 768px) 33vw, 50vw" class="absolute inset-0 hidden opacity-0 transition-opacity duration-200 md:block md:group-hover:opacity-100" />
    @endif
    @unless ($product->instock)
      <span class="absolute top-0 left-0 bg-ink px-3 py-1 text-sm font-semibold text-white">Sold out</span>
    @endunless
  </div>
  </div>
  <h3 class="mt-3 leading-snug font-medium">
    <a href="{{ $product->url() }}" class="after:absolute after:inset-0">{{ $product->name }}</a>
  </h3>
  <p class="mt-1 flex flex-wrap gap-x-2 {{ $product->instock ? '' : 'text-mute' }}">
    <x-money :amount="$product->discount_price ?? $product->price" class="{{ $product->discount_price ? 'text-red-text' : '' }}" />
    @if ($product->discount_price)
      <s class="text-mute"><span class="sr-only">Was </span><x-money :amount="$product->price" /></s>
    @endif
  </p>
  @if ($sizes->isNotEmpty())
    <p class="mt-1 text-sm text-mute [word-spacing:0.3em]"><span class="sr-only">Sizes: </span>{{ $sizes->join(' ') }}</p>
  @endif
</article>
