<?php

use App\Models\Category;
use App\Models\Collection;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Story;

test('public pages load', function () {
    $product = Product::factory()->create(['is_active' => true]);
    ProductVariant::factory()->create(['product_id' => $product->id, 'is_active' => true]);
    $collection = Collection::query()->create(['name' => 'Summer', 'slug' => 'summer', 'is_active' => true]);
    $collection->products()->attach($product);
    $story = Story::factory()->create();

    foreach ([
        route('home'),
        route('shop.index'),
        route('shop.product', $product->id),
        route('shop.collection', 'summer'),
        route('shop.stories'),
        route('shop.stories.show', $story),
        route('shop.cart'),
        route('shop.account'),
        route('contact'),
    ] as $url) {
        $this->get($url)->assertOk();
    }
});

test('account pages load for a logged-in customer', function () {
    $this->actingAs(Customer::factory()->create(['status' => 'active']), 'customer');

    foreach (['account', 'account.addresses', 'account.payments', 'account.returns', 'account.cancellations', 'account.reviews', 'orders.index', 'verification.notice'] as $name) {
        $this->get(route("shop.{$name}"))->assertOk();
    }
});

test('inactive products are hidden', function () {
    $product = Product::factory()->create(['is_active' => false]);

    $this->get(route('shop.product', $product->id))->assertNotFound();
});

test('search treats wildcards literally', function () {
    $category = Category::factory()->create();
    Product::factory()->create(['category_id' => $category->id, 'name' => '100% Cotton', 'slug' => 'a', 'description' => 'x', 'is_active' => true]);
    Product::factory()->create(['category_id' => $category->id, 'name' => 'Denim Jacket', 'slug' => 'b', 'description' => 'y', 'is_active' => true]);

    $this->get(route('shop.index', ['search' => '%']))
        ->assertSee('100% Cotton')
        ->assertDontSee('Denim Jacket');
});

test('price sorting uses the discounted price', function () {
    Product::factory()->create(['name' => 'Regular', 'slug' => 'r', 'price' => 50, 'discount_price' => null, 'is_active' => true]);
    Product::factory()->create(['name' => 'Discounted', 'slug' => 'd', 'price' => 100, 'discount_price' => 10, 'is_active' => true]);

    $this->get(route('shop.index', ['sort' => 'lowest_price']))->assertSeeInOrder(['Discounted', 'Regular']);
});
