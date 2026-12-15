<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function index(): View
    {
        if ($this->cart->refresh()) {
            session()->now('warning', 'Some prices or quantities in your cart were updated.');
        }

        $cartItems = $this->cart->items();

        return view('shop.cart', [
            'cartItems' => $cartItems,
            'subtotal' => $this->cart->subtotal($cartItems),
            'banner' => Banner::forPage('shop'),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
            'variant_id' => ['nullable', 'integer'],
        ]);

        $variants = ProductVariant::query()
            ->purchasable()
            ->with(['product.images', 'stock'])
            ->where('product_id', $data['product_id']);

        // Quick-add buttons send no variant, so the first one in stock is used.
        $variant = empty($data['variant_id'])
            ? $variants->orderBy('id')->first()
            : $variants->find($data['variant_id']);

        if (! $variant) {
            return $this->rejectAdd($request, 'variant_id', 'This item is not available right now.');
        }

        $available = $variant->availableStock();
        $quantity = $this->cart->quantityOf($variant) + (int) $data['quantity'];

        if ($quantity > $available) {
            return $this->rejectAdd(
                $request,
                'quantity',
                "Only {$available} item(s) available for the selected variant."
            );
        }

        $this->cart->put($variant, $quantity);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Added to cart.', ...$this->payload()]);
        }

        return back()->with('success', 'Added to cart.');
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cart_key' => ['required', 'string'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $item = $this->cart->items()->get($data['cart_key']);

        if (! $item) {
            return response()->json(['message' => 'Cart item not found.'], 404);
        }

        $variant = ProductVariant::query()
            ->purchasable()
            ->with(['product.images', 'stock'])
            ->find($item['variant_id']);

        if (! $variant) {
            $this->cart->remove($data['cart_key']);

            return response()->json(['message' => 'This item is no longer available.', ...$this->payload()]);
        }

        $requested = (int) $data['quantity'];
        $quantity = min($requested, $variant->availableStock());

        $this->cart->put($variant, $quantity);

        $payload = $this->payload();

        if ($quantity !== $requested) {
            $payload['message'] = "Quantity adjusted to available stock ({$quantity}).";
        }

        return response()->json($payload);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cart_key' => ['required', 'string'],
        ]);

        if (! $this->cart->items()->has($data['cart_key'])) {
            return response()->json(['message' => 'Cart item not found.'], 404);
        }

        $this->cart->remove($data['cart_key']);

        return response()->json($this->payload());
    }

    private function rejectAdd(Request $request, string $field, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, ...$this->payload()], 422);
        }

        return back()->withErrors([$field => $message]);
    }

    /**
     * @return array{cart_count: int, subtotal: float, sidebar_cart: string, cart_content: string}
     */
    private function payload(): array
    {
        $cartItems = $this->cart->items();
        $subtotal = $this->cart->subtotal($cartItems);

        return [
            'cart_count' => $cartItems->sum('quantity'),
            'subtotal' => $subtotal,
            'sidebar_cart' => view('partials.sidebar-cart')->render(),
            'cart_content' => view('partials.cart-content', [
                'cartItems' => $cartItems,
                'subtotal' => $subtotal,
            ])->render(),
        ];
    }
}
