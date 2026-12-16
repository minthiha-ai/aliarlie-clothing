<?php

use App\Models\Banner;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;

function dropProduct(string $name, int $stock = 5): Product
{
    $product = Product::factory()->create(['name' => $name, 'is_active' => true]);
    ProductImage::factory()->count(3)->create(['product_id' => $product->id]);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'is_active' => true]);
    $variant->stock->update(['quantity' => $stock]);

    return $product->refresh();
}

function homeBanner(?Product $product, string $title): Banner
{
    return Banner::query()->create([
        'title' => $title, 'image' => 'banners/a.jpg', 'page' => 'home', 'is_active' => true, 'product_id' => $product?->id,
    ]);
}

test('the opening shows banners people can buy from, then the newest products', function () {
    $lead = dropProduct('Lead Tee');
    $newest = dropProduct('Newest Tee');
    homeBanner(dropProduct('Gone Tee', 0), 'Gone drop');
    homeBanner($lead, 'Lead drop');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Lead drop')
        ->assertDontSee('Gone drop')
        ->assertViewHas('drops', fn ($drops): bool => $drops->pluck('title')->all() === ['Lead drop', 'Newest Tee']
            && count($drops[0]['extras']) === 2)
        ->assertViewHas('products', fn ($products): bool => ! $products->contains($lead) && ! $products->contains($newest));
});

test('the opening never has more than three drops', function () {
    foreach (range(1, 5) as $number) {
        homeBanner(dropProduct("Tee {$number}"), "Drop {$number}");
    }

    $this->get(route('home'))->assertViewHas('drops', fn ($drops): bool => $drops->count() === 3);
});

test('the home page still opens with a banner when nothing is in stock', function () {
    homeBanner(null, 'Coming back');

    $this->get(route('home'))->assertOk()->assertSee('Coming back')->assertSee('Shop all');
});

test('the home page loads when the shop is empty', function () {
    $this->get(route('home'))->assertOk()->assertDontSee('data-scene ', false);
});
