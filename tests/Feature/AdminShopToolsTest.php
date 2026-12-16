<?php

use App\Enums\OrderStatus;
use App\Exceptions\CheckoutException;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\DeliveryInfos\Pages\ListDeliveryInfos;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Filament\Widgets\LowStock;
use App\Filament\Widgets\OrdersToHandle;
use App\Filament\Widgets\ShopStats;
use App\Models\DeliveryInfo;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StateRegion;
use App\Models\Township;
use App\Models\User;
use App\Services\OrderService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->actingAs(User::factory()->create(['is_admin' => true])->refresh()));

function sizeWithStock(int $quantity, array $product = []): ProductVariant
{
    $variant = ProductVariant::factory()->for(Product::factory()->create(['is_active' => true, ...$product]))->create(['is_active' => true]);
    $variant->stock()->updateOrCreate([], ['quantity' => $quantity]);

    return $variant->refresh();
}

test('an order moves one step at a time', function (string $method, string $status, array $allowed) {
    $order = Order::factory()->create(['payment_method' => $method, 'status' => $status]);

    $moves = array_filter(OrderStatus::cases(), fn (OrderStatus $to): bool => $order->canMoveTo($to));

    expect(array_column($moves, 'value'))->toBe($allowed);
})->with([
    ['cod', 'pending', ['shipped', 'cancelled']],
    ['online_payment', 'pending', ['paid', 'cancelled']],
    ['online_payment', 'paid', ['shipped', 'cancelled']],
    ['cod', 'paid', ['shipped', 'cancelled']],
    ['cod', 'shipped', ['delivered']],
    ['cod', 'delivered', []],
    ['cod', 'cancelled', []],
]);

test('staff handle an order from its page', function () {
    $variant = sizeWithStock(10);
    $order = Order::factory()->create(['payment_method' => 'cod', 'status' => 'pending']);
    OrderItem::factory()->for($order)->create(['product_variant_id' => $variant->id, 'quantity' => 2]);
    $order->addresses()->create(['type' => 'shipping', 'receiver_name' => 'Su Su', 'phone' => '09 123', 'address_line1' => '12 Main Road', 'township' => 'Hlaing', 'city' => 'Yangon', 'country' => 'MM']);

    $page = Livewire::test(ViewOrder::class, ['record' => $order->id])
        ->assertSee(['Su Su', '12 Main Road, Hlaing, Yangon', $variant->product->name])
        ->assertActionHidden('mark_paid')
        ->assertActionHidden('mark_delivered')
        ->callAction('mark_shipped');

    expect($order->refresh()->status)->toBe('shipped');
    $page->assertActionVisible('mark_delivered')->assertActionHidden('mark_cancelled');
});

test('cancelling from the list returns the stock', function () {
    $variant = sizeWithStock(10);
    $order = Order::factory()->create(['payment_method' => 'cod', 'status' => 'pending']);
    OrderItem::factory()->for($order)->create(['product_variant_id' => $variant->id, 'quantity' => 2]);

    Livewire::test(ListOrders::class)->callAction(TestAction::make('mark_cancelled')->table($order));

    expect($order->refresh()->status)->toBe('cancelled')
        ->and($variant->stock->refresh()->quantity)->toBe(10);
});

test('an order someone else already moved is left alone', function () {
    $order = Order::factory()->create(['payment_method' => 'cod', 'status' => 'pending']);
    Order::query()->whereKey($order->id)->update(['status' => 'cancelled']);

    expect(fn () => app(OrderService::class)->moveTo($order, OrderStatus::Shipped))->toThrow(CheckoutException::class)
        ->and($order->refresh()->status)->toBe('cancelled');
});

test('the orders list opens on orders to handle', function () {
    $pending = Order::factory()->create(['status' => 'pending']);
    $shipped = Order::factory()->create(['status' => 'shipped']);

    Livewire::test(ListOrders::class)
        ->assertCanSeeTableRecords([$pending])
        ->assertCanNotSeeTableRecords([$shipped])
        ->set('activeTab', 'all')
        ->assertCanSeeTableRecords([$pending, $shipped]);
});

test('the dashboard shows real work', function () {
    $low = sizeWithStock(2);
    $plenty = sizeWithStock(50);
    sizeWithStock(0);
    $pending = Order::factory()->create(['status' => 'pending', 'total_amount' => 9000]);
    Order::factory()->create(['status' => 'delivered', 'total_amount' => 5000]);
    Order::factory()->create(['status' => 'delivered', 'total_amount' => 700, 'created_at' => now('Asia/Yangon')->startOfMonth()->subDay()->utc()]);

    $this->get(Dashboard::getUrl())->assertOk();
    Livewire::test(ShopStats::class)->assertSee(['MMK 5,000', 'MMK 700 in', "Products customers can't buy"])->assertDontSee('14,000');
    Livewire::test(OrdersToHandle::class)->assertCanSeeTableRecords([$pending])->assertCountTableRecords(1);
    Livewire::test(LowStock::class)
        ->assertCanSeeTableRecords([$low])
        ->assertCanNotSeeTableRecords([$plenty])
        ->call('updateTableColumnState', 'stock.quantity', (string) $low->id, '30');

    expect($low->stock->refresh()->quantity)->toBe(30);
});

test('sizes and stock are added together', function () {
    $product = Product::factory()->create(['is_active' => true, 'price' => 30000, 'discount_price' => null]);

    Livewire::test(EditProduct::class, ['record' => $product->id])->assertSee('no sizes yet');

    $sizes = Livewire::test(VariantsRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class]);
    $rows = [['size' => 'M', 'quantity' => 4], ['size' => 'L', 'quantity' => 0]];
    $sizes->callAction(TestAction::make('add_sizes')->table(), ['color' => 'Black', 'price' => 30000, 'discount_price' => null, 'sizes' => $rows])
        ->assertHasNoFormErrors()
        ->assertDispatched('product-sizes-changed');

    expect($product->refresh()->instock)->toBeTrue()
        ->and($product->saleProblem())->toBeNull()
        ->and($product->variants()->with('stock')->get()->pluck('stock.quantity', 'size')->all())->toBe(['M' => 4, 'L' => 0]);

    $sizes->callAction(TestAction::make('add_sizes')->table(), ['color' => 'Black', 'price' => 30000, 'sizes' => [['size' => 'M', 'quantity' => 1]]])
        ->assertHasFormErrors();
    expect($product->variants()->count())->toBe(2);
});

test('the product list says what cannot be bought', function () {
    $onSale = sizeWithStock(3)->product;
    $empty = Product::factory()->create(['is_active' => true]);
    $empty->recalculateInstock();

    Livewire::test(ListProducts::class)
        ->assertTableColumnStateSet('sale', 'On sale', $onSale)
        ->assertTableColumnStateSet('sale', 'No sizes yet', $empty)
        ->filterTable('cannot_be_bought')
        ->assertCanSeeTableRecords([$empty])
        ->assertCanNotSeeTableRecords([$onSale]);
});

test('a delivery fee can be set for a whole region', function () {
    $yangon = StateRegion::create(['code' => 'YGN', 'name' => 'Yangon', 'is_active' => true]);
    $shan = StateRegion::create(['code' => 'SHN', 'name' => 'Shan', 'is_active' => true]);
    [$hlaing, $bahan, $taunggyi] = collect([[$yangon, 'Hlaing'], [$yangon, 'Bahan'], [$shan, 'Taunggyi']])
        ->map(fn (array $row) => Township::create(['state_region_id' => $row[0]->id, 'district_code' => 'D', 'code' => $row[1], 'name' => $row[1], 'is_active' => true]))->all();
    DeliveryInfo::create(['state_region_id' => $yangon->id, 'township_id' => $bahan->id, 'delivery_fees' => 2000]);

    $set = fn (int $fee, bool $keep) => Livewire::test(ListDeliveryInfos::class)
        ->callAction('set_region_fee', ['state_region_id' => $yangon->id, 'delivery_fees' => $fee, 'keep_existing' => $keep])
        ->assertHasNoFormErrors();
    $fees = fn () => DeliveryInfo::query()->orderBy('township_id')->pluck('delivery_fees', 'township_id')->map(fn ($fee) => (int) $fee)->all();

    $set(3500, true);
    expect($fees())->toBe([$hlaing->id => 3500, $bahan->id => 2000]);

    $set(3000, false);
    expect($fees())->toBe([$hlaing->id => 3000, $bahan->id => 3000])->not->toHaveKey($taunggyi->id);
});
