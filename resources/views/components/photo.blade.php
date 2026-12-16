{{-- "sizes" is how wide the photo is shown, so the browser can pick the smallest copy that stays sharp. --}}
@props(['path' => null, 'alt' => '', 'eager' => false, 'sizes' => '100vw'])
@if ($path)
  @php
      $copies = app(\App\Services\PhotoSizes::class)->urls($path);
      $srcset = collect($copies)->map(fn (string $url, int $width): string => "{$url} {$width}w")->implode(', ');
  @endphp
  <img @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif src="{{ collect($copies)->last() ?? \Illuminate\Support\Facades\Storage::disk('public')->url($path) }}" alt="{{ $alt }}" loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async" @if ($eager) fetchpriority="high" @endif {{ $attributes->merge(['class' => 'size-full object-cover']) }}>
@else
  <span {{ $attributes->merge(['class' => 'flex size-full items-center justify-center bg-smoke text-sm text-mute']) }}>No photo yet</span>
@endif
