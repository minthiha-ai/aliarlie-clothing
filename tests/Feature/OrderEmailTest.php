<?php

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Mail\OrderAlert;
use App\Mail\OrderUpdate;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\StateRegion;
use App\Models\Township;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutDefer();
    Mail::fake();
    $this->variant = ProductVariant::factory()->create(['is_active' => true, 'size' => 'XL', 'color' => 'Black']);
    $this->variant->product->update(['name' => 'REVENANT | [x](http://evil.test)']);
    $this->variant->stock->update(['quantity' => 5]);
    $this->customer = Customer::factory()->create(['name' => 'Aye', 'email' => 'aye@example.com', 'status' => 'active', 'email_verified_at' => now()]);
    $this->order = Order::factory()->create([
        'customer_id' => $this->customer->id, 'status' => 'pending', 'payment_method' => 'cod', 'delivery_fees' => 0, 'contact_email' => 'contact@example.com',
    ]);
    OrderItem::factory()->create(['order_id' => $this->order->id, 'product_variant_id' => $this->variant->id, 'price' => 50000, 'quantity' => 2]);
    $this->order->refresh();
});

test('an admin status change emails the customer', function () {
    $this->actingAs(User::factory()->staff()->create());

    foreach (['paid', 'shipped', 'delivered'] as $status) {
        Livewire::test(EditOrder::class, ['record' => $this->order->id])->fillForm(['status' => $status])->call('save')->assertHasNoFormErrors();
        Mail::assertSent(OrderUpdate::class, fn (OrderUpdate $mail): bool => $mail->status->value === $status && $mail->hasTo('contact@example.com'));
    }

    Livewire::test(EditOrder::class, ['record' => $this->order->id])->fillForm(['notes' => 'x'])->call('save');
    Mail::assertSentCount(3);
});

test('nothing is sent when the change is rolled back', function () {
    try {
        DB::transaction(function (): void {
            $this->order->update(['status' => 'paid']);
            throw new RuntimeException;
        });
    } catch (RuntimeException) {
    }

    Mail::assertNothingSent();
});

test('a broken mail server does not break the order', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('smtp down'));

    $this->order->update(['status' => 'paid']);

    expect($this->order->fresh()->status)->toBe('paid');
});

test('emails render for every status without letting names inject links', function (OrderStatus $status) {
    $html = (new OrderUpdate($this->order, $status))->render();

    expect($html)->toContain('REVENANT /')->toContain('(XL / Black)')->toContain('MMK 100,000')
        ->toContain(e($this->order->statusMessage($status)))
        ->not->toContain('href="http://evil.test"');
})->with(OrderStatus::cases());

test('the shop alert asks for a refund check when a paid order is cancelled', function () {
    $this->order->update(['payment_method' => 'online_payment']);

    expect((new OrderAlert($this->order, isCancellation: true))->render())->toContain('refund')->toContain("/admin/orders/{$this->order->id}/edit");
    expect((new OrderAlert($this->order))->render())->toContain('Check the payment proof');
});

test('a customer can cancel a pending order once', function () {
    $this->actingAs($this->customer, 'customer');
    expect($this->variant->stock()->value('quantity'))->toBe(3);

    $this->get(route('shop.orders.show', $this->order->id))->assertSee('Cancel order');
    $this->post(route('shop.orders.cancel', $this->order->id))->assertSessionHas('success');

    expect($this->order->fresh()->status)->toBe('cancelled')->and($this->variant->stock()->value('quantity'))->toBe(5);
    Mail::assertSent(OrderUpdate::class, 1);
    Mail::assertSent(OrderAlert::class, fn (OrderAlert $mail): bool => $mail->isCancellation && $mail->hasTo('shop@example.com'));

    $this->post(route('shop.orders.cancel', $this->order->id))->assertSessionHas('error');
    $this->get(route('shop.orders.show', $this->order->id))->assertDontSee('Cancel order');
    expect($this->variant->stock()->value('quantity'))->toBe(5);
});

test('customers cannot cancel orders that moved on', function (string $status) {
    $this->order->update(['status' => $status]);
    $this->actingAs($this->customer, 'customer')->post(route('shop.orders.cancel', $this->order->id))->assertSessionHas('error');
    expect($this->order->fresh()->status)->toBe($status);
})->with(['paid', 'shipped', 'delivered']);

test('customers cannot cancel an order that belongs to someone else', function () {
    $this->actingAs(Customer::factory()->create(['status' => 'active']), 'customer')
        ->post(route('shop.orders.cancel', $this->order->id))->assertNotFound();

    expect($this->order->fresh()->status)->toBe('pending');
});

test('placing an order emails the customer and the shop', function () {
    $placed = app(OrderService::class);
    $region = StateRegion::create(['code' => 'YGN', 'name' => 'Yangon', 'is_active' => true]);
    $township = Township::create(['state_region_id' => $region->id, 'code' => 'LTH', 'name' => 'Latha', 'is_active' => true]);
    $items = collect([['variant_id' => $this->variant->id, 'name' => 'Tee', 'variant' => 'XL / Black', 'price' => 100, 'quantity' => 1]]);

    $placed->place($this->customer, [
        'billing_first_name' => 'Aye', 'billing_last_name' => 'Aye', 'billing_phone' => '0911', 'billing_email' => 'order@example.com',
        'billing_address_line1' => 'Street 1', 'billing_state_region_id' => $region->id, 'billing_township_id' => $township->id,
        'billing_country' => 'Myanmar', 'payment_method' => 'cod',
    ], $items, null);

    Mail::assertSent(OrderUpdate::class, fn (OrderUpdate $mail): bool => $mail->status === OrderStatus::Pending && $mail->hasTo('order@example.com') && str_contains($mail->render(), 'Latha'));
    Mail::assertSent(OrderAlert::class, fn (OrderAlert $mail): bool => ! $mail->isCancellation && $mail->hasTo('shop@example.com'));
});
