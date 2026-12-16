<?php

use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Filament\Widgets\OrderStats;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\QueryException;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $this->variant = ProductVariant::factory()->create(['is_active' => true, 'size' => 'XL', 'color' => 'Black', 'sku' => 'TEE-XL']);
    $this->variant->stock->update(['quantity' => 10]);
    $this->product = $this->variant->product;
    $this->product->update(['name' => 'Oni Tee', 'is_active' => true]);
    $this->customer = Customer::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $this->order = Order::factory()->create(['customer_id' => $this->customer->id, 'status' => 'pending', 'payment_method' => 'cod', 'delivery_fees' => 0]);
    $this->item = OrderItem::factory()->create(['order_id' => $this->order->id, 'product_variant_id' => $this->variant->id, 'price' => 500, 'quantity' => 2]);
});

test('models refuse deletion that would erase orders', function () {
    foreach ([$this->product, $this->variant, $this->product->category, $this->customer] as $record) {
        expect($record->delete())->toBeFalse()->and($record->fresh())->not->toBeNull();
    }

    expect(OrderItem::count())->toBe(1);
});

test('the database refuses it too when model events are skipped', function (string $model) {
    expect(fn () => $model::query()->delete())->toThrow(QueryException::class);
    expect(OrderItem::count())->toBe(1)->and(Order::count())->toBe(1);
})->with([[Product::class], [ProductVariant::class], [Category::class], [Customer::class]]);

test('admin delete buttons keep the record and explain why', function () {
    Livewire::test(EditProduct::class, ['record' => $this->product->id])
        ->callAction(DeleteAction::class)
        ->assertNotified($this->product->deletionBlocker());
    Livewire::test(EditCategory::class, ['record' => $this->product->category_id])
        ->callAction(DeleteAction::class)
        ->assertNotified($this->product->category->deletionBlocker());
    Livewire::test(EditCustomer::class, ['record' => $this->customer->id])
        ->callAction(DeleteAction::class)
        ->assertNotified($this->customer->deletionBlocker());
    Livewire::test(VariantsRelationManager::class, ['ownerRecord' => $this->product, 'pageClass' => EditProduct::class])
        ->callAction(TestAction::make('delete')->table($this->variant))
        ->assertNotified($this->variant->deletionBlocker());

    foreach ([[ListProducts::class, $this->product], [ListCategories::class, $this->product->category], [ListCustomers::class, $this->customer]] as [$page, $record]) {
        Livewire::test($page)
            ->selectTableRecords([$record->id])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk())
            ->assertNotified();
        expect($record->fresh())->not->toBeNull();
    }

    expect(OrderItem::count())->toBe(1);
});

test('records nothing depends on can still be deleted', function () {
    $product = ProductVariant::factory()->create()->product;
    $category = $product->category;

    expect($product->delete())->toBeTrue()
        ->and($category->delete())->toBeTrue()
        ->and(Customer::factory()->create()->delete())->toBeTrue();
});

test('products can be hidden in bulk', function () {
    Livewire::test(ListProducts::class)
        ->selectTableRecords([$this->product->id])
        ->callAction(TestAction::make('hide')->table()->bulk());

    expect($this->product->refresh()->is_active)->toBeFalse();
});

test('an order keeps the product details from when it was placed', function () {
    $this->product->update(['name' => 'Renamed']);
    $this->variant->update(['size' => 'S', 'color' => 'Pink', 'sku' => 'NEW']);

    expect($this->item->fresh()->only(['product_name', 'sku', 'size', 'color']))
        ->toBe(['product_name' => 'Oni Tee', 'sku' => 'TEE-XL', 'size' => 'XL', 'color' => 'Black']);

    $this->actingAs($this->customer, 'customer')
        ->get(route('shop.orders.show', $this->order->id))
        ->assertSee('Oni Tee')->assertSee('XL / Black')->assertDontSee('Renamed');
});

test('changing the variant on an order line updates its details and moves stock', function () {
    $other = ProductVariant::factory()->create(['sku' => 'OTHER']);
    $other->stock->update(['quantity' => 5]);

    $item = $this->item->fresh();
    $item->productVariant;
    $item->update(['product_variant_id' => $other->id]);

    expect($item->fresh()->sku)->toBe('OTHER')
        ->and($this->variant->stock()->value('quantity'))->toBe(10)
        ->and($other->stock()->value('quantity'))->toBe(3);
});

test('saving an old order without items keeps its total', function () {
    $order = Order::factory()->create(['customer_id' => $this->customer->id, 'status' => 'pending', 'payment_method' => 'cod', 'total_amount' => 68000]);

    Livewire::test(EditOrder::class, ['record' => $order->id])
        ->fillForm(['status' => 'paid'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect((float) $order->refresh()->total_amount)->toBe(68000.0)->and($order->status)->toBe('paid');
    $this->actingAs($this->customer, 'customer')->get(route('shop.orders.show', $order->id))
        ->assertSee('Item details are not available');
});

test('a new product is out of stock until a variant has stock', function () {
    Livewire::test(CreateProduct::class)
        ->fillForm(['category_id' => $this->product->category_id, 'name' => 'New', 'slug' => 'new', 'price' => 100])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Product::firstWhere('slug', 'new')->instock)->toBeFalse();
});

test('revenue counts only paid and shipped orders', function () {
    Order::query()->update(['total_amount' => 999999]);
    foreach (['paid' => 1000, 'shipped' => 200, 'cancelled' => 5000] as $status => $total) {
        Order::factory()->create(['status' => $status, 'total_amount' => $total]);
    }

    Livewire::test(OrderStats::class)->assertSee('MMK 1,200.00');
});
