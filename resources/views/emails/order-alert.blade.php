@php($shipping = $order->addresses->firstWhere('type', 'shipping'))
<x-mail::message>
# {{ $heading }}

Order number: **{{ $order->order_code }}**<br>
Customer: {{ $order->customer?->name }}<br>
Phone: {{ $shipping?->phone ?? $order->customer?->phone }}<br>
Payment: {{ $order->payment_method === 'online_payment' ? 'Online payment' : 'Cash on delivery' }}

@if ($isCancellation)
The items are back in stock.
@if ($order->payment_method === 'online_payment')
**The customer uploaded a payment proof. Check whether a refund is needed.**
@endif
@elseif ($order->payment_method === 'online_payment')
Check the payment proof, then mark the order as paid.
@endif

@includeWhen($order->items->isNotEmpty(), 'emails.order-items')

@if ($shipping)
**Deliver to**<br>
{{ $shipping->receiver_name }}<br>
{{ $shipping->address_line1 }}<br>
{{ $shipping->township }}, {{ $shipping->city }}
@endif

@if ($order->notes)
**Customer notes:** {{ $order->notes }}
@endif

<x-mail::button :url="$adminUrl">
Open in admin
</x-mail::button>
</x-mail::message>
