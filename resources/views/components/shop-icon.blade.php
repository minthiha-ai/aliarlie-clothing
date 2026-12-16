@props(['name'])
@php
    $paths = [
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'bag' => '<path d="M5 8h14l1 13H4L5 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'minus' => '<path d="M6 12h12"/>',
        'plus' => '<path d="M6 12h12M12 6v12"/>',
        'arrow' => '<path d="M5 12h14m-5-5 5 5-5 5"/>',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'size-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">{!! $paths[$name] !!}</svg>
