<?php

use App\Filament\Forms\ImageUpload;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Stories\Pages\CreateStory;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('staff cannot open owner screens', function () {
    $this->actingAs(User::factory()->staff()->create());

    foreach (['users', 'users/create', 'payments', 'payments/create', 'activity-logs'] as $path) {
        $this->get("/admin/{$path}")->assertForbidden();
    }
    foreach (['orders', 'products', 'customers', 'pages'] as $path) {
        $this->get("/admin/{$path}")->assertOk();
    }

    $this->actingAs(User::factory()->owner()->create());
    foreach (['users', 'payments', 'activity-logs', 'profile'] as $path) {
        $this->get("/admin/{$path}")->assertOk();
    }
});

test('only owners can delete records', function () {
    $order = Order::factory()->create(['status' => 'pending', 'payment_method' => 'cod']);

    $this->actingAs(User::factory()->staff()->create());
    Livewire::test(EditOrder::class, ['record' => $order->id])->assertActionHidden(DeleteAction::class);
    Livewire::test(ListOrders::class)->assertActionHidden(TestAction::make(DeleteBulkAction::class)->table()->bulk());

    $this->actingAs(User::factory()->owner()->create());
    Livewire::test(EditOrder::class, ['record' => $order->id])->callAction(DeleteAction::class);
    expect(Order::count())->toBe(0);
});

test('staff cannot take over a customer account', function () {
    $customer = Customer::factory()->create(['status' => 'active', 'email' => 'real@example.com', 'phone' => '0911']);
    $this->actingAs(User::factory()->staff()->create());

    Livewire::test(EditCustomer::class, ['record' => $customer->id])
        ->assertFormFieldDisabled('email')
        ->assertFormFieldHidden('password')
        ->set('data.email', 'evil@example.com')
        ->set('data.password', 'hacked-password')
        ->set('data.phone', '0922')
        ->call('save')
        ->assertHasNoFormErrors();

    $updated = $customer->fresh();
    expect($updated->email)->toBe('real@example.com')
        ->and($updated->password)->toBe($customer->password)
        ->and($updated->phone)->toBe('0922');
});

test('an owner cannot demote or delete themselves', function () {
    $owner = User::factory()->owner()->create();
    $this->actingAs($owner);

    Livewire::test(EditUser::class, ['record' => $owner->id])
        ->set('data.is_owner', false)
        ->set('data.is_admin', false)
        ->call('save')
        ->callAction(DeleteAction::class)
        ->assertNotified("You can't delete your own account.");

    expect($owner->fresh()->only(['is_owner', 'is_admin']))->toBe(['is_owner' => true, 'is_admin' => true]);
});

test('the last owner cannot be deleted outside the panel either', function () {
    $owner = User::factory()->owner()->create();
    expect($owner->delete())->toBeFalse();

    User::factory()->owner()->create();
    expect($owner->delete())->toBeTrue();
});

test('admin passwords must be strong', function (string $password) {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'B', 'email' => 'b@example.com', 'password' => $password])
        ->call('create')
        ->assertHasFormErrors(['password']);
})->with(['short1', 'onlylettershere', '123456789012']);

test('login asks for a code once two-factor is on', function () {
    $user = User::factory()->owner()->create();
    $provider = Filament::getPanel('admin')->getMultiFactorAuthenticationProviders()['app'];
    $user->saveAppAuthenticationSecret($provider->generateSecret());

    expect($user->fresh()->getRawOriginal('app_authentication_secret'))->not->toBe($user->getAppAuthenticationSecret());

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertNotSet('userUndertakingMultiFactorAuthentication', null);
    $this->assertGuest();
});

test('two-factor can be reset by another owner or from the command line', function () {
    $user = User::factory()->staff()->create();
    $this->actingAs(User::factory()->owner()->create());

    $user->saveAppAuthenticationSecret('ABCDEFGH');
    Livewire::test(ListUsers::class)->callAction(TestAction::make('resetTwoFactor')->table($user));
    expect($user->fresh()->getAppAuthenticationSecret())->toBeNull();

    $user->refresh()->saveAppAuthenticationSecret('ABCDEFGH');
    $this->artisan('admin:reset-two-factor', ['email' => $user->email])->assertSuccessful();
    expect($user->fresh()->getAppAuthenticationSecret())->toBeNull();
});

test('admin changes are logged without secrets', function () {
    $variant = ProductVariant::factory()->create(['sku' => 'TEE', 'is_active' => true]);
    $variant->stock->update(['quantity' => 5]);
    $order = Order::factory()->create(['status' => 'pending', 'payment_method' => 'cod']);
    $owner = User::factory()->owner()->create(['name' => 'Aye']);
    expect(ActivityLog::count())->toBe(0);

    $this->actingAs($owner);
    $variant->product->update(['price' => 12345]);
    $log = ActivityLog::sole();
    expect($log->user_name)->toBe('Aye')
        ->and($log->action)->toBe('updated')
        ->and($log->subject_type)->toBe('Product')
        ->and($log->detailLines()[0])->toContain('→ 12345');

    OrderItem::factory()->create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 2, 'price' => 10]);
    expect(ActivityLog::where('subject_type', 'Stock')->latest('id')->first()->details['quantity'])->toBe(['old' => 5, 'new' => 3]);

    $order->fresh()->delete();
    expect(ActivityLog::where('subject_type', 'Order')->where('action', 'deleted')->sole()->details['items']['value'])->toContain('2 ×');

    $customer = Customer::factory()->create();
    $customer->update(['password' => 'new-secret-password']);
    $owner->saveAppAuthenticationSecret('SECRETCODE');
    $everything = ActivityLog::all()->toJson();
    expect($everything)->not->toContain('new-secret-password')->not->toContain($customer->password)->not->toContain('SECRETCODE')
        ->and(ActivityLog::where('subject_type', 'Customer')->latest('id')->first()->details)->toBe(['password' => ['value' => 'changed']]);

    Livewire::test(ListActivityLogs::class)->assertCanSeeTableRecords(ActivityLog::latest('id')->limit(5)->get());
});

test('uploads accept photos but not svg files', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->owner()->create());
    $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

    Livewire::test(CreateStory::class)->fillForm(['image' => $svg])->call('create')->assertHasFormErrors(['image']);
    expect(ImageUpload::make('x')->getAcceptedFileTypes())->not->toContain('image/svg+xml');
});

test('customers need their current password to change email or password', function () {
    $customer = Customer::factory()->create(['status' => 'active', 'email' => 'a@example.com', 'password' => 'old-password', 'phone' => '0911']);
    $this->actingAs($customer, 'customer');
    $send = fn (array $data) => $this->post(route('shop.account.profile.update'), ['name' => 'A', 'phone' => '0911', 'email' => 'a@example.com', ...$data]);

    $send(['email' => 'b@example.com'])->assertSessionHasErrors('current_password');
    $send(['password' => 'new-password', 'password_confirmation' => 'new-password', 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
    $send(['password' => 'new-password', 'password_confirmation' => 'new-password', 'current_password' => 'old-password'])->assertSessionHasNoErrors();

    expect(Hash::check('new-password', $customer->fresh()->password))->toBeTrue()->and($customer->fresh()->email)->toBe('a@example.com');
});

test('deactivated customers are logged out', function () {
    $customer = Customer::factory()->create(['status' => 'active']);
    $this->actingAs($customer, 'customer')->get(route('shop.orders.index'))->assertOk();

    $customer->update(['status' => 'blocked']);
    $this->get(route('shop.orders.index'))->assertRedirect(route('shop.account'));
    $this->assertGuest('customer');
});

test('checkout attempts are limited', function () {
    $this->actingAs(Customer::factory()->create(['status' => 'active', 'email_verified_at' => now()]), 'customer');

    foreach (range(1, 5) as $attempt) {
        $this->post(route('shop.checkout.store'))->assertSessionMissing('error');
    }
    $this->post(route('shop.checkout.store'))->assertSessionHas('error');
});

test('every page sends security headers', function (string $path) {
    $response = $this->get($path);

    $response->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    expect($response->headers->get('Content-Security-Policy'))->toContain("object-src 'none'")->toContain("frame-ancestors 'self'");
})->with(['/', '/shop', '/admin/login', '/missing-page']);

test('production hides debug pages and uses https', function () {
    $this->app['env'] = 'production';
    config(['app.debug' => true]);
    $provider = new AppServiceProvider($this->app);
    $provider->register();
    $provider->boot();

    expect(config('app.debug'))->toBeFalse()->and(url('/shop'))->toStartWith('https://');
    $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');
});
