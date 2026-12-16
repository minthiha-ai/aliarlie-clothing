@if ($paginator->hasPages())
  <nav class="mt-12 flex items-center justify-between gap-4 border-t border-line pt-6" aria-label="Pages">
    @if ($paginator->onFirstPage())
      <span class="w-28"></span>
    @else
      <a class="btn btn-ghost btn-small w-28" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
    @endif
    <p class="text-sm tabular-nums">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</p>
    @if ($paginator->hasMorePages())
      <a class="btn btn-ghost btn-small w-28" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
    @else
      <span class="w-28"></span>
    @endif
  </nav>
@endif
