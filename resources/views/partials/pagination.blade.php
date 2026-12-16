{{-- resources/js/load-more.js loads the next page on scroll. Without JavaScript these are ordinary page links. --}}
@if ($paginator->hasPages())
  <nav class="load-more mt-12 flex flex-col items-center gap-4" aria-label="More products" data-load-more data-total="{{ $paginator->total() }}" data-shown="{{ $paginator->lastItem() }}">
    @unless ($paginator->onFirstPage())
      <a class="btn btn-ghost btn-small" href="{{ $paginator->previousPageUrl() }}" rel="prev">Earlier products</a>
    @endunless
    <p class="text-sm text-mute tabular-nums" aria-live="polite"><span data-shown-text>{{ $paginator->lastItem() }}</span> of {{ $paginator->total() }} pieces</p>
    <div class="h-0.5 w-40 bg-line" aria-hidden="true">
      <div data-shown-bar class="h-full origin-left bg-lie transition-transform duration-700 ease-out" style="transform: scaleX({{ round($paginator->lastItem() / $paginator->total(), 3) }})"></div>
    </div>
    <p class="load-more-mark display text-6xl text-lie" aria-hidden="true"><span>&ldquo;</span><span>&rdquo;</span></p>
    <p data-load-problem class="font-medium text-red-text" role="alert" hidden>Could not load more. Check your connection and try again.</p>
    @if ($paginator->hasMorePages())
      <a class="btn btn-ghost" href="{{ $paginator->nextPageUrl() }}" rel="next">Show more</a>
    @endif
  </nav>
@endif
