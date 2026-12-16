@extends('layouts.app')

@section('title', 'A Liar “Lie” | Streetwear from Yangon')

@section('content')
  <h1 class="sr-only">A Liar “Lie” clothing</h1>

  @if ($drops->isNotEmpty())
    <section class="scene" data-scene style="--stops: {{ $drops->count() }}" aria-label="Latest drops">
      <div class="scene-stage" data-stage>
        <canvas class="scene-canvas" aria-hidden="true"></canvas>
        @foreach ($drops as $drop)
          @include('shop.partials.drop')
        @endforeach
        @if ($drops->count() > 1)
          <div class="scene-jumps">
            @foreach ($drops as $drop)
              <button type="button" data-jump class="scene-jump" aria-label="Go to {{ $drop['title'] }}" aria-current="{{ $loop->first ? 'true' : 'false' }}"></button>
            @endforeach
          </div>
        @endif
      </div>
    </section>
  @endif

  @if ($products->isNotEmpty())
    <section class="shell pt-12 md:pt-20" aria-labelledby="products-title">
      <div class="mb-6 flex items-end justify-between gap-4 md:mb-8">
        <h2 id="products-title" class="display text-4xl md:text-7xl"><span data-split-title>In the shop now</span></h2>
        <a href="{{ route('shop.index') }}" class="link inline-flex min-h-11 shrink-0 items-center font-medium">See all</a>
      </div>
      <div class="grid grid-cols-2 gap-x-3 gap-y-8 md:gap-x-6 md:gap-y-12 lg:grid-cols-4" data-cards>
        @foreach ($products as $product)
          <x-product-card :product="$product" />
        @endforeach
      </div>
    </section>
  @endif

  @if ($categories->isNotEmpty())
    <nav class="overflow-x-clip pt-20 md:pt-32" aria-label="Categories">
      <ul class="shell">
        @foreach ($categories as $category)
          <li class="border-t border-line last:border-b">
            <a href="{{ route('shop.index', ['category' => $category->id]) }}" class="group flex items-center justify-between gap-4 overflow-hidden py-3 transition-colors duration-200 hover:bg-ink hover:text-white md:py-4">
              <span data-drift class="display inline-block text-7xl transition-[padding] duration-300 group-hover:pl-4 md:text-9xl">{{ $category->name }}</span>
              <x-shop-icon name="arrow" class="size-8 shrink-0 group-hover:text-lie md:mr-4 md:size-12" />
            </a>
          </li>
        @endforeach
      </ul>
    </nav>
  @endif

  @foreach ($infos as $info)
    <section class="shell pt-12 md:pt-20">
      <div class="grid bg-ink text-white md:grid-cols-2" data-reveal>
        @if ($info->image)
          <div class="aspect-square overflow-hidden" data-parallax><x-photo :path="$info->image" :alt="$info->title ?? ''" sizes="(min-width: 768px) 50vw, 100vw" /></div>
        @endif
        <div class="flex flex-col justify-end gap-4 px-4 py-6 md:p-12">
          <h2 class="display text-5xl md:text-8xl"><span data-split-title>{{ $info->title }}</span></h2>
          @if ($info->description)
            <p class="max-w-prose whitespace-pre-line text-fog">{{ $info->description }}</p>
          @endif
        </div>
      </div>
    </section>
  @endforeach

  @if ($stories->isNotEmpty())
    {{-- Runs straight into the black footer. --}}
    <section class="mt-12 -mb-16 bg-ink text-white md:mt-20 md:-mb-24" aria-labelledby="stories-title">
      <div class="shell py-12 md:py-20">
        <div class="mb-6 flex items-end justify-between gap-4 md:mb-8">
          <h2 id="stories-title" class="display text-4xl md:text-7xl"><span data-split-title>Stories behind the drops</span></h2>
          <a href="{{ route('shop.stories') }}" class="inline-flex min-h-11 shrink-0 items-center font-medium underline underline-offset-4">See all</a>
        </div>
        <div class="grid gap-8 md:grid-cols-2 md:gap-6">
          @foreach ($stories as $story)
            @include('shop.partials.story-card')
          @endforeach
        </div>
      </div>
    </section>
  @endif
@endsection
