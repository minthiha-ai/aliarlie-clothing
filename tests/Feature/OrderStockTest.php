<?php

use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->variant = ProductVariant::factory()->create(['is_active' => true]);
    $this->variant->stock->update(['quantity' => 3]);
    $this->order = Order::factory()->create(['status' => 'pending', 'payment_method' => 'cod']);
    $this->item = OrderItem::factory()->create([
        'order_id' => $this->order->id,
        'product_variant_id' => $this->variant->id,
        'quantity' => 3,
    ]);
    $this->stock = fn (): int => $this->variant->stock()->value('quantity');
});

test('cancelling returns stock once and puts the product back in stock', function () {
    expect(($this->stock)())->toBe(0)->and($this->variant->product->refresh()->instock)->toBeFalse();

    $staleCopy = Order::find($this->order->id);
    $this->order->update(['status' => 'cancelled']);
    $staleCopy->update(['status' => 'cancelled']);

    expect(($this->stock)())->toBe(3)->and($this->variant->product->refresh()->instock)->toBeTrue();
});

test('reopening a cancelled order takes the stock again', function () {
    $this->order->update(['status' => 'cancelled']);
    $this->order->update(['status' => 'paid']);

    expect(($this->stock)())->toBe(0);
});

test('other status changes leave stock alone', function () {
    $this->order->update(['status' => 'paid']);
    $this->order->update(['status' => 'shipped']);

    expect(($this->stock)())->toBe(0);
});

test('editing items of a cancelled order leaves stock alone', function () {
    $this->order->update(['status' => 'cancelled']);
    $item = $this->item->fresh();
    $item->update(['quantity' => 1]);
    $item->delete();

    expect(($this->stock)())->toBe(3);
});

test('deleting an order returns stock it still holds', function (string $status, int $expected) {
    $this->order->update(['status' => $status]);
    $this->order->delete();

    expect(($this->stock)())->toBe($expected);
})->with([['pending', 3], ['paid', 3], ['cancelled', 3], ['shipped', 0]]);

test('deleting a customer returns stock held by their orders', function () {
    $this->order->customer->delete();

    expect(Order::count())->toBe(0)->and(($this->stock)())->toBe(3);
});

test('the admin form cancels orders and blocks reopening without stock', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $save = fn (string $status) => Livewire::test(EditOrder::class, ['record' => $this->order->id])
        ->fillForm(['status' => $status])
        ->call('save');

    $save('cancelled')->assertHasNoFormErrors();
    expect(($this->stock)())->toBe(3);

    $this->variant->stock()->first()->update(['quantity' => 2]);
    $save('pending')->assertHasFormErrors(['status']);
    expect(($this->stock)())->toBe(2)->and($this->order->refresh()->status)->toBe('cancelled');
});
