@php($shipping = $order->addresses->firstWhere('type', 'shipping'))
<x-mail::message>
# {{ $heading }}

Hi {{ $order->customer?->name ?? 'there' }},

{{ $statusMessage }}

Order number: **{{ $order->order_code }}**

@includeWhen($order->items->isNotEmpty(), 'emails.order-items')

@if ($shipping && $status !== \App\Enums\OrderStatus::Cancelled)
**Delivery address**<br>
{{ $shipping->receiver_name }}, {{ $shipping->phone }}<br>
{{ $shipping->address_line1 }}<br>
{{ $shipping->township }}, {{ $shipping->city }}
@endif

<x-mail::button :url="route('shop.orders.show', $order->id)">
View your order
</x-mail::button>

Questions? Just reply to this email.

{{ config('app.name') }}
</x-mail::message>
