@extends('layouts.app')

@section('title', "{$collection->name} | AliarLIE Clothing")
@section('description', \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($collection->description), 160))
@section('canonical', route('shop.collection', array_filter(['slug' => $collection->slug, 'page' => $products->currentPage() > 1 ? $products->currentPage() : null])))
@if ($collection->image)
  @section('share-image', app(\App\Services\PhotoSizes::class)->shareUrl($collection->image))
@endif

@section('content')
  <x-page-head :title="$collection->name" :banner="$collection" quoted>
    @if ($collection->description)
      <p class="max-w-prose {{ $collection->image ? 'text-fog' : 'mt-2 text-mute' }}">{{ $collection->description }}</p>
    @endif
  </x-page-head>
  <div class="shell pt-8">
    @if ($products->isEmpty())
      <p class="mb-6">There is nothing in this collection right now.</p>
      <a class="btn" href="{{ route('shop.index') }}">Shop all</a>
    @else
      <div class="grid grid-cols-2 gap-x-3 gap-y-8 md:grid-cols-3 md:gap-x-6 md:gap-y-12 lg:grid-cols-4" data-cards>
        @foreach ($products as $product)
          <x-product-card :product="$product" />
        @endforeach
      </div>
      @include('partials.pagination', ['paginator' => $products])
    @endif
  </div>
@endsection
