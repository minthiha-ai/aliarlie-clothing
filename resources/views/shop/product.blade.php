@extends('layouts.app')

@section('title', "{$product->name} | AliarLIE Clothing")
@section('description', $product->shareDescription())
@section('share-type', 'product')
@section('canonical', $product->url())
@if ($product->images->isNotEmpty())
  @section('share-image', app(\App\Services\PhotoSizes::class)->shareUrl($product->images->first()->image_path))
@endif

@section('content')
  @php($canBuy = $variantOptions->contains(fn (array $option): bool => $option['max'] > 0))

  <div class="lg:shell lg:grid lg:grid-cols-[minmax(0,1.5fr)_minmax(380px,1fr)] lg:items-start lg:gap-12 lg:pt-8">
    <section class="relative" aria-label="Photos">
      <div data-gallery class="flex snap-x snap-mandatory overflow-x-auto [scrollbar-width:none] lg:grid lg:grid-cols-2 lg:gap-3 lg:overflow-visible">
        @forelse ($product->images as $image)
          <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}" data-zoom class="aspect-square w-full shrink-0 snap-center overflow-hidden bg-smoke lg:cursor-zoom-in {{ $loop->first ? 'main-photo lg:col-span-2' : '' }}" @if ($loop->first) data-main-photo @endif aria-label="View photo {{ $loop->iteration }} larger">
            <x-photo :path="$image->image_path" :alt="$loop->first ? $product->name : $product->name.', photo '.$loop->iteration" :eager="$loop->first" :sizes="$loop->first ? '(min-width: 1024px) 60vw, 100vw' : '(min-width: 1024px) 30vw, 100vw'" />
          </a>
        @empty
          <div class="aspect-square w-full shrink-0 lg:col-span-2"><x-photo /></div>
        @endforelse
      </div>
      @if ($product->images->count() > 1)
        <p class="absolute right-0 bottom-0 bg-ink px-3 py-1 text-sm text-white tabular-nums lg:hidden" aria-hidden="true"><span data-gallery-position>1</span> / {{ $product->images->count() }}</p>
      @endif
    </section>

    <div class="px-4 pt-6 md:px-8 lg:sticky lg:top-24 lg:px-0 lg:pt-0">
      @if ($product->category)
        <a class="link text-sm" href="{{ route('shop.index', ['category' => $product->category_id]) }}">{{ $product->category->name }}</a>
      @endif
      <h1 class="display mt-2 text-5xl lg:text-6xl"><span data-split-title>{{ $product->name }}</span></h1>
      <p class="mt-3 flex flex-wrap items-baseline gap-x-3 text-xl font-medium">
        <span data-price class="tabular-nums">MMK {{ number_format((float) ($product->discount_price ?? $product->price)) }}</span>
        @if ($product->discount_price)
          <s class="text-base font-normal text-mute"><span class="sr-only">Was </span><x-money :amount="$product->price" /></s>
        @endif
      </p>

      @if ($canBuy)
        <form method="POST" action="{{ route('shop.cart.add') }}" id="product-form" class="mt-6" data-product-form novalidate>
          @csrf
          <input type="hidden" name="product_id" value="{{ $product->id }}">
          <input type="hidden" name="variant_id">
          <span id="sold-out-label" hidden>Sold out</span>

          <div data-options class="space-y-6">
            <fieldset>
              <legend class="mb-2 text-sm font-medium">Colour</legend>
              <div class="flex flex-wrap gap-2">
                @foreach ($colors as $color)
                  <label class="option"><input type="radio" name="color" value="{{ $color }}" @checked($colors->count() === 1)>{{ $color }}</label>
                @endforeach
              </div>
            </fieldset>
            <div class="relative">
              @if ($sizeGuide)
                <button type="button" class="link absolute top-0 right-0 text-sm" data-open="size-guide">Size guide</button>
              @endif
              <fieldset>
                <legend class="mb-2 text-sm font-medium">Size</legend>
                <div class="flex flex-wrap gap-2">
                  @foreach ($sizes as $size)
                    <label class="option"><input type="radio" name="size" value="{{ $size }}" @checked($sizes->count() === 1)>{{ $size }}</label>
                  @endforeach
                </div>
              </fieldset>
            </div>
          </div>

          <p data-stock-note class="mt-3 text-sm font-medium text-red-text empty:hidden" aria-live="polite"></p>
          <p data-problem role="alert" class="mt-3 font-medium text-red-text" hidden></p>

          <div class="mt-6 flex gap-2">
            <div class="flex items-center border border-fog">
              <button type="button" class="inline-flex h-12 w-10 items-center justify-center hover:bg-smoke" data-step="-1" aria-label="One less"><x-shop-icon name="minus" class="size-4" /></button>
              <input type="number" name="quantity" value="1" min="1" max="10" inputmode="numeric" aria-label="Quantity" class="h-12 w-8 [appearance:textfield] text-center tabular-nums [&::-webkit-inner-spin-button]:appearance-none">
              <button type="button" class="inline-flex h-12 w-10 items-center justify-center hover:bg-smoke" data-step="1" aria-label="One more"><x-shop-icon name="plus" class="size-4" /></button>
            </div>
            <button type="submit" class="btn grow" data-add-button>Add to cart</button>
          </div>
          <noscript><p class="mt-3 text-sm">Please turn on JavaScript to choose a size and order.</p></noscript>
        </form>
        <p class="mt-4 text-sm text-mute">Cash on delivery or online payment. Delivery depends on your township.</p>
      @else
        <div class="mt-6 bg-smoke p-4">
          <p class="font-semibold">Sold out</p>
          <p class="mt-1 text-sm text-mute">This drop is gone. Sign up below to hear about the next one.</p>
          <a href="{{ route('shop.index', ['in_stock' => 1]) }}" class="btn btn-small mt-4">See what’s in stock</a>
        </div>
      @endif

      @if ($product->description)
        <div class="mt-8 max-w-prose border-t border-line pt-6 leading-relaxed whitespace-pre-line">{{ trim($product->description) }}</div>
      @endif
    </div>
  </div>

  @if ($relatedProducts->isNotEmpty())
    <section class="shell pt-16 md:pt-24" aria-labelledby="related-title">
      <h2 id="related-title" class="display mb-6 text-4xl md:mb-8 md:text-5xl"><span data-split-title>More from the shop</span></h2>
      <div class="grid grid-cols-2 gap-x-3 gap-y-8 md:gap-x-6 lg:grid-cols-4" data-cards>
        @foreach ($relatedProducts as $related)
          <x-product-card :product="$related" />
        @endforeach
      </div>
    </section>
  @endif

  @if ($canBuy)
    <div data-buy-bar inert class="invisible fixed inset-x-0 bottom-0 z-30 flex translate-y-full items-center gap-4 border-t border-line bg-white p-3 pb-[max(12px,env(safe-area-inset-bottom))] transition-[translate,visibility] duration-200 data-visible:visible data-visible:translate-y-0 lg:hidden">
      <div class="min-w-0 grow">
        <p class="truncate text-sm">{{ $product->name }}</p>
        <p class="font-semibold tabular-nums" data-price>MMK {{ number_format((float) ($product->discount_price ?? $product->price)) }}</p>
      </div>
      <button type="submit" form="product-form" class="btn shrink-0" data-add-button>Add to cart</button>
    </div>
  @endif

  <dialog id="photo-viewer" class="m-0 size-full max-h-none max-w-none overflow-auto bg-ink p-0" aria-label="Photo">
    <button type="button" data-close class="icon-btn fixed top-3 right-3 z-10 bg-white" aria-label="Close photo"><x-shop-icon name="close" /></button>
    <img alt="{{ $product->name }}" class="mx-auto min-h-full w-[160vw] max-w-none object-contain md:h-full md:w-auto">
  </dialog>

  @if ($sizeGuide)
    <dialog id="size-guide" class="drawer drawer-right" aria-labelledby="size-guide-title">
      <div class="p-4 md:p-6">
        <div class="mb-6 flex items-center justify-between">
          <h2 id="size-guide-title" class="display text-3xl">{{ $sizeGuide->title }}</h2>
          <button type="button" class="icon-btn -mr-3" data-close aria-label="Close size guide"><x-shop-icon name="close" /></button>
        </div>
        <div class="prose-page">{!! \Illuminate\Support\Str::sanitizeHtml($sizeGuide->body) !!}</div>
      </div>
    </dialog>
  @endif
@endsection

@push('scripts')
  <script type="application/ld+json">{!! json_encode($product->structuredData(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
  <script type="application/json" id="product-variants">{!! json_encode($variantOptions, JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
