@props(['path' => null, 'alt' => '', 'eager' => false])
@if ($path)
  <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($path) }}" alt="{{ $alt }}" loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async" @if ($eager) fetchpriority="high" @endif {{ $attributes->merge(['class' => 'size-full object-cover']) }}>
@else
  <span {{ $attributes->merge(['class' => 'flex size-full items-center justify-center bg-smoke text-sm text-mute']) }}>No photo yet</span>
@endif
