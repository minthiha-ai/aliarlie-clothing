<li class="relative flex gap-4 py-4 hover:bg-smoke">
  <div class="size-20 shrink-0"><x-photo :path="$order->items->first()?->productVariant?->product?->images->sortByDesc('is_primary')->first()?->image_path" sizes="80px" class="text-center text-xs!" /></div>
  <div class="min-w-0 grow">
    <a href="{{ route('shop.orders.show', $order->id) }}" class="font-medium after:absolute after:inset-0">{{ $order->order_code }}</a>
    <p class="text-sm text-mute">{{ $order->created_at?->format('j M Y') }}@if ($order->items->isNotEmpty()), {{ $order->items->sum('quantity') }} {{ \Illuminate\Support\Str::plural('item', $order->items->sum('quantity')) }}@endif</p>
    <x-order-status :order="$order" class="mt-1" />
  </div>
  <x-money :amount="$order->total_amount" class="pr-2 font-medium" />
</li>
