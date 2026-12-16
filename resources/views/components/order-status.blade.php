@props(['order'])
@php($status = \App\Enums\OrderStatus::from($order->status))
<span {{ $attributes->class(['badge', $status->textColor()]) }}>{{ $status->name }}</span>
