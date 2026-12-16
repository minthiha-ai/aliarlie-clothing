@extends('layouts.app')

@section('title', "{$story->title} | AliarLIE Clothing")
@section('description', \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($story->description), 160))
@section('share-type', 'article')
@if ($story->image)
  @section('share-image', app(\App\Services\PhotoSizes::class)->shareUrl($story->image))
@endif

@section('content')
  <article class="-mb-16 bg-ink text-white md:-mb-24">
    <div class="scene scene-story" data-scene style="--stops: 1">
      <div class="scene-stage" data-stage>
        <canvas class="scene-canvas" aria-hidden="true"></canvas>
        <div class="drop" data-drop data-active>
          <div class="drop-photo" data-drop-photo><x-photo :path="$story->image" eager /></div>
          <h1 class="display quoted drop-title text-center"><span data-title>{{ $story->title }}</span></h1>
        </div>
      </div>
    </div>
    <div class="mx-auto max-w-2xl px-4 py-16 md:py-24">
      @if ($story->description)
        <div class="text-lg leading-loose md:text-xl md:leading-loose">
          @foreach (preg_split('/\R/u', trim($story->description)) as $line)
            @if (trim($line) === '')
              <br>
            @else
              <p data-light>{{ $line }}</p>
            @endif
          @endforeach
        </div>
      @endif
      <a href="{{ route('shop.stories') }}" class="btn btn-invert mt-12">All stories</a>
    </div>
  </article>
@endsection
