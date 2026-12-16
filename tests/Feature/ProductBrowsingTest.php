<?php

use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductVariant;

/** @param array<string, int> $stockBySize */
function productWithStock(string $name, array $stockBySize): Product
{
    $product = Product::factory()->create(['name' => $name, 'is_active' => true]);

    foreach ($stockBySize as $size => $quantity) {
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => $size,
            'color' => 'Black',
            'is_active' => true,
        ]);
        $variant->stock->update(['quantity' => $quantity]);
    }

    return $product;
}

test('the shop filters by a size that can be bought', function () {
    productWithStock('Medium Tee', ['M' => 4]);
    productWithStock('Empty Medium Tee', ['M' => 0, 'L' => 4]);

    $this->get(route('shop.index', ['size' => 'M']))
        ->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->pluck('name')->all() === ['Medium Tee']);
});

test('the shop can hide sold out products and otherwise lists them last', function () {
    productWithStock('Available Tee', ['M' => 4]);
    productWithStock('Gone Tee', ['M' => 0]);

    $this->get(route('shop.index'))
        ->assertViewHas('products', fn ($products): bool => $products->pluck('name')->all() === ['Available Tee', 'Gone Tee']);
    $this->get(route('shop.index', ['in_stock' => 1]))
        ->assertViewHas('products', fn ($products): bool => $products->pluck('name')->all() === ['Available Tee']);
});

test('unknown filter values do not break the shop', function () {
    productWithStock('Available Tee', ['M' => 4]);

    $this->get(route('shop.index', ['size' => 'nope', 'sort' => 'nope']))->assertOk();
});

test('the product page does not reveal how much stock the shop holds', function () {
    $product = productWithStock('Available Tee', ['M' => 87, 'L' => 3]);

    $this->get(route('shop.product', $product->id))
        ->assertOk()
        ->assertDontSee('"max":87', false)
        ->assertViewHas('variantOptions', fn ($options): bool => $options->pluck('max', 'size')->all() === ['M' => 10, 'L' => 3]
            && $options->pluck('low', 'size')->all() === ['M' => false, 'L' => true]);
});

test('a sold out product cannot be added from its page', function () {
    $product = productWithStock('Gone Tee', ['M' => 0]);

    $this->get(route('shop.product', $product->id))
        ->assertOk()
        ->assertSee('Sold out')
        ->assertDontSee('Add to cart');
});

test('the size guide appears on products once it is published', function () {
    $product = productWithStock('Available Tee', ['M' => 4]);
    $this->get(route('shop.product', $product->id))->assertDontSee('Size guide');

    Page::query()->firstWhere('slug', 'size-guide')->update(['is_published' => true, 'body' => '<p>M is 22 inches</p>']);

    $this->get(route('shop.product', $product->id))
        ->assertSee('Size guide')
        ->assertSee('M is 22 inches');
});

test('customers can remove only their own addresses', function () {
    $customer = Customer::factory()->create(['email_verified_at' => now(), 'status' => 'active']);
    $own = CustomerAddress::factory()->create(['customer_id' => $customer->id]);
    $other = CustomerAddress::factory()->create();
    $this->actingAs($customer, 'customer');

    $this->delete(route('shop.account.addresses.destroy', $other->id))->assertNotFound();
    $this->delete(route('shop.account.addresses.destroy', $own->id))->assertRedirect();

    expect(CustomerAddress::query()->pluck('id')->all())->toBe([$other->id]);
});

test('the shop links to its next page, which scrolling loads', function () {
    Product::factory()->count(14)->create(['is_active' => true]);

    $this->get(route('shop.index', ['sort' => 'latest']))
        ->assertSee('data-load-more', false)
        ->assertSee('rel="next"', false)
        ->assertSee('sort=latest&amp;page=2', false);
    $this->get(route('shop.index', ['page' => 2]))
        ->assertSee('data-shown="14"', false)
        ->assertDontSee('rel="next"', false);
});
