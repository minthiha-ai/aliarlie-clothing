@extends('layouts.app')

@section('title', ($search !== '' ? "Results for {$search}" : 'Shop').' | AliarLIE Clothing')
@section('description', 'Tees, hoodies, jackets and pants by A Liar Lie. Order online with cash on delivery or online payment across Myanmar.')
@section('canonical', route('shop.index', array_filter(['category' => request()->integer('category'), 'page' => $products->currentPage() > 1 ? $products->currentPage() : null])))

@section('content')
  @php
    $activeCategory = $categories->firstWhere('id', request()->integer('category'));
    $hasFilters = $size !== '' || request()->boolean('in_stock');
    $title = $search !== '' ? "Results for {$search}" : ($activeCategory?->name ?? 'Shop all');
  @endphp

  <x-page-head :title="$title" :banner="$search === '' ? $banner : null">
    <p class="{{ $search === '' && $banner?->image ? 'text-fog' : 'mt-2 text-mute' }}">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('piece', $products->total()) }}</p>
  </x-page-head>

  <div class="shell pt-4 md:pt-6">
    <nav class="-mx-4 overflow-x-auto px-4 [scrollbar-width:none] md:mx-0 md:px-0" aria-label="Categories">
      <ul class="flex gap-2">
        <li><a class="chip" href="{{ route('shop.index', request()->except(['category', 'page'])) }}" @if (! $activeCategory) aria-current="true" @endif>All</a></li>
        @foreach ($categories as $category)
          <li><a class="chip" href="{{ route('shop.index', [...request()->except(['page']), 'category' => $category->id]) }}" @if ($activeCategory?->is($category)) aria-current="true" @endif>{{ $category->name }}</a></li>
        @endforeach
      </ul>
    </nav>

    <form method="get" action="{{ route('shop.index') }}" class="mt-3 mb-6 grid grid-cols-2 gap-2 md:mb-8 md:flex md:items-center">
      @foreach (['category', 'search'] as $kept)
        @if (request()->filled($kept))
          <input type="hidden" name="{{ $kept }}" value="{{ request()->string($kept) }}">
        @endif
      @endforeach
      <select name="size" class="input min-h-11 md:w-40" aria-label="Size" data-submit-on-change>
        <option value="">Any size</option>
        @foreach ($sizes as $option)
          <option value="{{ $option }}" @selected($size === $option)>Size {{ $option }}</option>
        @endforeach
      </select>
      <select name="sort" class="input min-h-11 md:order-last md:ml-auto md:w-52" aria-label="Sort by" data-submit-on-change>
        @foreach ($sorts as $value => $label)
          <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
        @endforeach
      </select>
      <label class="flex min-h-11 cursor-pointer items-center gap-3 md:px-2">
        <input type="checkbox" name="in_stock" value="1" class="size-5 accent-ink" @checked(request()->boolean('in_stock')) data-submit-on-change>
        In stock only
      </label>
      @if ($hasFilters)
        <a class="link inline-flex min-h-11 items-center justify-self-end text-sm" href="{{ route('shop.index', request()->only(['category', 'search'])) }}">Clear filters</a>
      @endif
      <noscript><button class="btn btn-small">Apply</button></noscript>
    </form>

    @if ($products->isEmpty())
      <div class="border-t border-line py-12">
        <p class="mb-6 text-lg">Nothing matches that. Try another size or category.</p>
        <a class="btn" href="{{ route('shop.index') }}">Shop all</a>
      </div>
    @else
      <div class="grid grid-cols-2 gap-x-3 gap-y-8 md:grid-cols-3 md:gap-x-6 md:gap-y-12 lg:grid-cols-4" data-cards>
        @foreach ($products as $product)
          <x-product-card :product="$product" :eager="$loop->index < 2" />
        @endforeach
      </div>
      @include('partials.pagination', ['paginator' => $products])
    @endif
  </div>
@endsection
