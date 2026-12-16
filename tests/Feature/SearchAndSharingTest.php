<?php

use App\Models\Page;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\PhotoSizes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(fn () => Storage::fake('public'));

function upload(string $path, int $width, int $height): void
{
    Storage::disk('public')->put($path, UploadedFile::fake()->image(basename($path), $width, $height)->getContent());
}

test('old product links lead to the readable one', function (string $key) {
    $product = Product::factory()->create(['id' => 7, 'slug' => 'night-tee', 'is_active' => true]);

    $this->get("/shop/product/{$key}?ref=fb")->assertStatus(301)->assertRedirect(url('/shop/product/7-night-tee?ref=fb'));
    $this->get($product->url())->assertOk()->assertSee('<link rel="canonical" href="'.$product->url().'">', false);
})->with(['7', '7-old-name']);

test('unknown and malformed product links are not found', function (string $key) {
    $this->get("/shop/product/{$key}")->assertNotFound();
})->with(['99', '99-tee', 'tee']);

test('a product page tells Google and chat apps about the product', function () {
    $product = Product::factory()->create(['name' => 'Night </script> "Tee"', 'description' => 'Heavy cotton.', 'price' => 45000, 'discount_price' => null, 'is_active' => true]);
    upload('products/a.jpg', 900, 900);
    ProductImage::create(['product_id' => $product->id, 'image_path' => 'products/a.jpg', 'is_primary' => true]);
    app(PhotoSizes::class)->make('products/a.jpg');

    $html = $this->get($product->url())->assertOk()
        ->assertSee('<meta name="description" content="Heavy cotton. MMK 45,000.">', false)
        ->assertSee('sizes/share/products/a.jpg.jpg', false)
        ->assertDontSee('Night </script>', false)
        ->getContent();

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match);
    expect(json_decode($match[1], true))
        ->name->toBe('Night </script> "Tee"')
        ->offers->toMatchArray(['price' => 45000, 'priceCurrency' => 'MMK', 'availability' => 'https://schema.org/OutOfStock']);
});

test('lost descriptions are not shown to Google', function () {
    expect(Product::factory()->make(['description' => '?? ??? ????', 'price' => 1000, 'discount_price' => null])->shareDescription())
        ->toBe('Streetwear from Yangon by A Liar Lie. MMK 1,000.');
});

test('photos get smaller copies and never larger ones', function () {
    upload('products/big.png', 2000, 1000);
    upload('products/small.jpg', 300, 300);
    $sizes = app(PhotoSizes::class);

    expect($sizes->make('products/big.png'))->toBeTrue()
        ->and($sizes->make('products/small.jpg'))->toBeTrue()
        ->and($sizes->make('products/missing.jpg'))->toBeFalse()
        ->and(array_keys($sizes->urls('products/big.png')))->toBe([400, 800, 1600])
        ->and(array_keys($sizes->urls('products/small.jpg')))->toBe([400])
        ->and(getimagesizefromstring(Storage::disk('public')->get('sizes/800/products/big.png.webp')))->toMatchArray([800, 400, 'mime' => 'image/webp'])
        ->and(getimagesizefromstring(Storage::disk('public')->get('sizes/400/products/small.jpg.webp'))[0])->toBe(300);

    Storage::disk('public')->put('products/broken.jpg', 'not a photo');
    expect($sizes->make('products/broken.jpg'))->toBeFalse()
        ->and($sizes->url('products/broken.jpg'))->toEndWith('/products/broken.jpg');
});

test('photos uploaded earlier are resized by the command', function () {
    upload('products/a.jpg', 900, 900);
    ProductImage::create(['product_id' => Product::factory()->create()->id, 'image_path' => 'products/a.jpg', 'is_primary' => true]);
    Storage::disk('public')->deleteDirectory('sizes');

    $this->artisan('photos:resize')->expectsOutput('Resized 1 photos.')->assertSuccessful();
    $this->artisan('photos:resize')->expectsOutput('Resized 0 photos.')->assertSuccessful();
});

test('the sitemap lists only public pages', function () {
    $shown = Product::factory()->create(['is_active' => true]);
    $hidden = Product::factory()->create(['is_active' => false]);
    $page = Page::query()->first();
    $page->update(['is_published' => false]);

    $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')
        ->assertSee($shown->url())
        ->assertDontSee($hidden->url())
        ->assertDontSee(route('pages.show', $page->slug));
    expect(simplexml_load_string($response->getContent()))->not->toBeFalse();

    $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.route('sitemap'));
});

test('private pages stay out of Google', function () {
    $this->get(route('shop.cart'))->assertSee('<meta name="robots" content="noindex">', false);
    $this->get(route('shop.index'))->assertDontSee('noindex', false);
});
