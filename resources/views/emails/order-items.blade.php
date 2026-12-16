<x-mail::table>
| Item | Qty | Total |
|:-----|:---:|------:|
@foreach ($order->items as $item)
| {{ str_replace('|', '/', $item->product_name.($item->variantLabel() ? " ({$item->variantLabel()})" : '')) }} | {{ $item->quantity }} | MMK {{ number_format($item->price * $item->quantity) }} |
@endforeach
| Delivery | | MMK {{ number_format((float) $order->delivery_fees) }} |
| **Total** | | **MMK {{ number_format((float) $order->total_amount) }}** |
</x-mail::table>
