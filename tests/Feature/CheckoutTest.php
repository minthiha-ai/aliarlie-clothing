<?php

use App\Exceptions\CheckoutException;
use App\Models\Customer;
use App\Models\DeliveryInfo;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StateRegion;
use App\Models\Township;
use App\Services\OrderService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->customer = Customer::factory()->create(['email_verified_at' => now(), 'status' => 'active', 'password' => 'password']);
    $this->product = Product::factory()->create(['is_active' => true]);
    $this->variant = ProductVariant::factory()->create([
        'product_id' => $this->product->id,
        'price' => 100,
        'discount_price' => null,
        'is_active' => true,
    ]);
    $this->variant->stock->update(['quantity' => 5]);

    $region = StateRegion::query()->create(['code' => 'YGN', 'name' => 'Yangon', 'is_active' => true]);
    $this->township = Township::query()->create(['state_region_id' => $region->id, 'code' => 'HLG', 'name' => 'Hlaing', 'is_active' => true]);
    DeliveryInfo::query()->create(['state_region_id' => $region->id, 'township_id' => $this->township->id, 'delivery_fees' => 20]);

    $this->checkoutData = [
        'billing_first_name' => 'Aye',
        'billing_last_name' => 'Aye',
        'billing_phone' => '0912345',
        'billing_email' => 'aye@example.com',
        'billing_address_line1' => 'No 1',
        'billing_state_region_id' => $region->id,
        'billing_township_id' => $this->township->id,
        'billing_country' => 'Myanmar',
        'order_notes' => 'Call first',
        'payment_method' => 'cod',
    ];
    $this->add = fn (int $quantity = 1, array $extra = []) => $this->postJson(route('shop.cart.add'), [
        'product_id' => $this->product->id,
        'variant_id' => $this->variant->id,
        'quantity' => $quantity,
        ...$extra,
    ]);
});

test('placing an order records everything and reduces stock', function () {
    $this->actingAs($this->customer, 'customer');
    ($this->add)(5)->assertOk();
    $this->get(route('shop.checkout'))->assertOk();

    $this->post(route('shop.checkout.store'), $this->checkoutData)
        ->assertRedirect(route('shop.orders.show', Order::sole()->id))
        ->assertSessionHas('cart_count', 0);

    $order = Order::sole();
    expect((float) $order->total_amount)->toBe(520.0)
        ->and($order->contact_email)->toBe('aye@example.com')
        ->and($order->notes)->toBe('Call first')
        ->and($order->addresses)->toHaveCount(2)
        ->and($this->variant->stock->refresh()->quantity)->toBe(0)
        ->and($this->product->refresh()->instock)->toBeFalse()
        ->and($this->variant->refresh()->is_active)->toBeTrue();

    $this->get(route('shop.orders.show', $order->id))->assertOk()->assertSee('Call first');
});

test('the cart rejects unavailable items and excess quantities', function () {
    ($this->add)(6)->assertUnprocessable();

    $this->variant->update(['is_active' => false]);
    ($this->add)()->assertUnprocessable();

    $this->variant->update(['is_active' => true]);
    $this->product->update(['is_active' => false]);
    ($this->add)()->assertUnprocessable();

    $withoutVariants = Product::factory()->create(['is_active' => true]);
    $this->postJson(route('shop.cart.add'), ['product_id' => $withoutVariants->id, 'quantity' => 1])->assertUnprocessable();
});

test('cart quantities can be updated and items removed', function () {
    ($this->add)();
    $key = "variant_{$this->variant->id}";

    $this->postJson(route('shop.cart.update'), ['cart_key' => $key, 'quantity' => 9])->assertOk()->assertJson(['cart_count' => 5]);
    $this->postJson(route('shop.cart.remove'), ['cart_key' => $key])->assertOk()->assertJson(['cart_count' => 0]);
});

test('a price change must be reviewed before ordering', function () {
    $this->actingAs($this->customer, 'customer');
    ($this->add)();
    $this->variant->update(['price' => 150]);

    $this->post(route('shop.checkout.store'), $this->checkoutData)->assertRedirect(route('shop.checkout'));
    expect(Order::count())->toBe(0);

    $this->post(route('shop.checkout.store'), $this->checkoutData)->assertRedirect(route('shop.orders.show', Order::sole()->id));
    expect((float) Order::sole()->total_amount)->toBe(170.0);
});

test('an order is refused when stock ran out after the cart was checked', function () {
    $items = collect([['variant_id' => $this->variant->id, 'name' => 'Shirt', 'variant' => 'M / Red', 'price' => 100, 'quantity' => 6]]);

    expect(fn () => app(OrderService::class)->place($this->customer, $this->checkoutData, $items, null))
        ->toThrow(CheckoutException::class);
    expect(Order::count())->toBe(0)->and($this->variant->stock->refresh()->quantity)->toBe(5);
});

test('payment proofs are private, and removed with a generic message when the order fails', function () {
    Storage::fake('public');
    Storage::fake(Order::PROOF_DISK);
    $this->actingAs($this->customer, 'customer');
    $payment = Payment::factory()->create(['payment_type' => 'online_payment', 'status' => 'active']);
    $data = fn () => [
        ...$this->checkoutData,
        'payment_method' => 'online_payment',
        'payment_id' => $payment->id,
        'payment_proof_photo' => UploadedFile::fake()->image('proof.jpg'),
    ];

    ($this->add)();
    $this->post(route('shop.checkout.store'), $data());
    Storage::disk(Order::PROOF_DISK)->assertExists(Order::sole()->payment_proof_photo);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();

    ($this->add)();
    $this->mock(OrderService::class)->shouldReceive('place')->andThrow(new RuntimeException('SQL secret'));
    $this->post(route('shop.checkout.store'), $data())
        ->assertSessionHas('error', 'We could not place your order. Please try again.');
    expect(Storage::disk(Order::PROOF_DISK)->allFiles())->toHaveCount(1);
});

test('a payment proof opens only through its signed link', function () {
    Storage::disk(Order::PROOF_DISK)->put('payments/proofs/test-proof.txt', 'proof');
    $order = new Order(['payment_proof_photo' => 'payments/proofs/test-proof.txt']);

    $this->get($order->paymentProofUrl())->assertOk();
    $this->get('/storage/payments/proofs/test-proof.txt')->assertForbidden();

    Storage::disk(Order::PROOF_DISK)->delete('payments/proofs/test-proof.txt');
});

test('old payment proofs can be moved off the public disk', function () {
    Storage::fake('public')->put('payments/proofs/a.jpg', 'x');
    Storage::fake(Order::PROOF_DISK);

    $this->artisan('payments:secure-proofs')->assertSuccessful();

    Storage::disk('public')->assertMissing('payments/proofs/a.jpg');
    Storage::disk(Order::PROOF_DISK)->assertExists('payments/proofs/a.jpg');
});

test('checkout needs a verified customer', function () {
    $this->get(route('shop.checkout'))->assertRedirect(route('login'));

    $this->customer->update(['email_verified_at' => null]);
    $this->actingAs($this->customer, 'customer')
        ->get(route('shop.checkout'))
        ->assertRedirect(route('shop.verification.notice'));
});

test('townships without a delivery fee are reported as unpriced', function () {
    DeliveryInfo::query()->delete();

    $this->actingAs($this->customer, 'customer')
        ->getJson(route('shop.account.townships', ['state_region_id' => $this->township->state_region_id]))
        ->assertJsonPath('0.delivery_fees', null);
});

test('a cart survives logout', function () {
    ($this->add)(2);
    $login = fn () => $this->post(route('shop.account.login'), ['login' => $this->customer->email, 'password' => 'password']);

    $login();
    $this->post(route('shop.account.logout'));
    expect(session('cart_count', 0))->toBe(0);

    $login();
    expect(session('cart_count'))->toBe(2);
});
