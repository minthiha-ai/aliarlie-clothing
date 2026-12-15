<?php

use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Livewire\Livewire;

test('only admins can open the panel', function () {
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    $this->actingAs(User::factory()->create(['is_admin' => true]))->get('/admin')->assertOk();
});

test('admin order and product screens work', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $order = Order::factory()->create(['payment_method' => 'online_payment', 'payment_proof_photo' => 'payments/proofs/x.jpg']);
    $variant = ProductVariant::factory()->create();

    Livewire::test(ListOrders::class)->assertCanSeeTableRecords([$order]);
    Livewire::test(EditOrder::class, ['record' => $order->id])->assertOk();
    Livewire::test(VariantsRelationManager::class, ['ownerRecord' => $variant->product, 'pageClass' => EditProduct::class])
        ->assertCanSeeTableRecords([$variant]);
});

test('an admin can create another admin', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'B', 'email' => 'b@example.com', 'password' => 'password', 'is_admin' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(User::firstWhere('email', 'b@example.com')->is_admin)->toBeTrue();
});

test('an admin can deactivate a variant that still has stock', function () {
    $variant = ProductVariant::factory()->create(['is_active' => true]);
    $variant->update(['is_active' => false]);
    $variant->stock->update(['quantity' => 50]);

    expect($variant->refresh()->is_active)->toBeFalse();
});
