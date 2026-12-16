<a href="{{ route('shop.stories.show', $story) }}" class="group block">
  <div><div class="aspect-[8/3] overflow-hidden bg-coal" data-unveil data-parallax><x-photo :path="$story->image" /></div></div>
  <h3 class="display quoted mt-4 text-5xl md:text-7xl"><span data-split-title>{{ $story->title }}</span></h3>
  @if ($story->description)
    <p class="mt-3 line-clamp-2 leading-loose text-fog">{{ \Illuminate\Support\Str::squish($story->description) }}</p>
  @endif
</a>
