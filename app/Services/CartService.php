<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Customer;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * The session holds the working cart. For logged-in customers it is mirrored to
 * the carts / cart_items tables so it survives logout and follows them between devices.
 */
class CartService
{
    /**
     * @return Collection<string, array{product_id: int, variant_id: int, name: string, variant: string, price: float, quantity: int, image: ?string}>
     */
    public function items(): Collection
    {
        return collect(session('cart', []));
    }

    /**
     * @param  Collection<string, array<string, mixed>>  $items
     */
    public function subtotal(Collection $items): float
    {
        return (float) $items->sum(
            fn (array $item): float => (float) ($item['price'] ?? 0) * (int) ($item['quantity'] ?? 0)
        );
    }

    public function quantityOf(ProductVariant $variant): int
    {
        return (int) ($this->items()->get($this->key($variant))['quantity'] ?? 0);
    }

    public function put(ProductVariant $variant, int $quantity): void
    {
        $this->store($this->items()->put($this->key($variant), $this->line($variant, $quantity)));
    }

    public function remove(string $key): void
    {
        $this->store($this->items()->forget($key));
    }

    /**
     * Bring the cart in line with current prices, stock and availability.
     *
     * @return bool Whether anything the customer had been shown changed.
     */
    public function refresh(): bool
    {
        $items = $this->items();

        if ($items->isEmpty()) {
            return false;
        }

        $fresh = $this->buildLines(
            $items->filter(fn (array $item): bool => ! empty($item['variant_id']))
                ->mapWithKeys(fn (array $item): array => [(int) $item['variant_id'] => (int) $item['quantity']])
        );

        $summary = fn (Collection $lines): array => $lines
            ->map(fn (array $item): array => [(float) $item['price'], (int) $item['quantity']])
            ->sortKeys()
            ->all();

        $changed = $summary($items) !== $summary($fresh);

        $this->store($fresh);

        return $changed;
    }

    /**
     * Merge the customer's saved cart into the session cart after login.
     */
    public function restoreFor(Customer $customer): void
    {
        $quantities = $this->items()
            ->filter(fn (array $item): bool => ! empty($item['variant_id']))
            ->mapWithKeys(fn (array $item): array => [(int) $item['variant_id'] => (int) $item['quantity']]);

        $saved = $customer->carts()->latest('id')->first()?->items ?? collect();

        foreach ($saved as $item) {
            $quantities[$item->product_variant_id] = max(
                $quantities[$item->product_variant_id] ?? 0,
                $item->quantity
            );
        }

        $lines = $this->buildLines($quantities);

        $this->storeInSession($lines);
        $this->persist($customer, $lines);
    }

    public function clear(): void
    {
        $this->store(collect());
    }

    /**
     * @param  Collection<int, int>  $quantities  Quantity keyed by variant id.
     * @return Collection<string, array<string, mixed>>
     */
    private function buildLines(Collection $quantities): Collection
    {
        $variants = ProductVariant::query()
            ->purchasable()
            ->with(['product.images', 'stock'])
            ->findMany($quantities->keys())
            ->keyBy('id');

        return $quantities
            ->filter(fn (int $quantity, int $variantId): bool => $quantity > 0 && $variants->has($variantId))
            ->mapWithKeys(function (int $quantity, int $variantId) use ($variants): array {
                $variant = $variants[$variantId];

                return [$this->key($variant) => $this->line($variant, min($quantity, $variant->availableStock()))];
            });
    }

    private function key(ProductVariant $variant): string
    {
        return "variant_{$variant->id}";
    }

    /**
     * @return array<string, mixed>
     */
    private function line(ProductVariant $variant, int $quantity): array
    {
        return [
            'product_id' => $variant->product_id,
            'variant_id' => $variant->id,
            'name' => $variant->product->name,
            'variant' => "{$variant->size} / {$variant->color}",
            'price' => $variant->currentPrice(),
            'quantity' => $quantity,
            'image' => $variant->product->images->sortByDesc('is_primary')->first()?->image_path,
        ];
    }

    private function store(Collection $items): void
    {
        $this->storeInSession($items);

        $customer = Auth::guard('customer')->user();

        if ($customer) {
            $this->persist($customer, $items);
        }
    }

    private function storeInSession(Collection $items): void
    {
        session([
            'cart' => $items->all(),
            'cart_count' => $items->sum('quantity'),
        ]);
    }

    private function persist(Customer $customer, Collection $items): void
    {
        $cart = $customer->carts()->latest('id')->first();

        if (! $cart && $items->isEmpty()) {
            return;
        }

        $cart ??= Cart::create(['customer_id' => $customer->id]);

        $cart->items()->whereNotIn('product_variant_id', $items->pluck('variant_id'))->delete();

        foreach ($items as $item) {
            $cart->items()->updateOrCreate(
                ['product_variant_id' => $item['variant_id']],
                ['quantity' => $item['quantity']]
            );
        }
    }
}
