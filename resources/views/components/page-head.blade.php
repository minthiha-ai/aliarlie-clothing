@props(['title', 'banner' => null, 'quoted' => false])
@if ($banner?->image)
  <section class="grid bg-ink text-white md:grid-cols-[minmax(280px,1fr)_2fr]">
    <div class="order-last flex flex-col justify-end gap-2 px-4 py-6 md:order-first md:px-8 md:py-8">
      <h1 class="display text-5xl md:text-7xl {{ $quoted ? 'quoted' : '' }}"><span data-split-title>{{ $title }}</span></h1>
      {{ $slot }}
    </div>
    <div class="aspect-[16/5] overflow-hidden md:aspect-auto md:h-60" data-parallax>
      <x-photo :path="$banner->image" eager />
    </div>
  </section>
@else
  <div class="shell pt-8 pb-6 md:pt-12">
    <h1 class="display text-5xl md:text-6xl {{ $quoted ? 'quoted' : '' }}">{{ $title }}</h1>
    {{ $slot }}
  </div>
@endif
