@props(['amount'])
<span {{ $attributes->merge(['class' => 'tabular-nums whitespace-nowrap']) }}>MMK {{ number_format((float) $amount) }}</span>
