@extends('layouts.app')

@section('title', 'Stories | AliarLIE Clothing')
@section('description', 'The stories behind the drops of A Liar Lie, streetwear from Yangon.')

@section('content')
  <div class="-mb-16 bg-ink text-white md:-mb-24">
    <x-page-head :title="$banner?->title ?? 'Stories'" :banner="$banner">
      @if ($banner?->description)
        <p class="max-w-prose text-fog">{{ $banner->description }}</p>
      @endif
    </x-page-head>
    <div class="shell grid gap-12 py-12 md:gap-20 md:py-20">
      @forelse ($stories as $story)
        @include('shop.partials.story-card')
      @empty
        <p>No stories yet.</p>
      @endforelse
    </div>
  </div>
@endsection
