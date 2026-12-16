<?php

use App\Models\Customer;
use App\Notifications\CustomerVerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

function fakeGoogleUser(string $email, bool $verified): void
{
    $user = (new GoogleUser)
        ->setRaw(['email_verified' => $verified])
        ->map(['id' => 'g-1', 'name' => 'Owner', 'email' => $email, 'avatar' => null]);

    Socialite::shouldReceive('driver->user')->andReturn($user);
}

test('google login refuses an existing account when google has not verified the email', function () {
    Customer::factory()->create(['email' => 'owner@example.com', 'status' => 'active']);
    fakeGoogleUser('owner@example.com', false);

    $this->get(route('shop.auth.google.callback'))->assertSessionHasErrors('login');

    $this->assertGuest('customer');
});

test('google login takes an unverified account back from whoever registered it', function () {
    $customer = Customer::factory()->create([
        'email' => 'owner@example.com',
        'email_verified_at' => null,
        'password' => 'attacker-password',
        'status' => 'active',
    ]);
    fakeGoogleUser('owner@example.com', true);

    $this->get(route('shop.auth.google.callback'));

    $this->assertAuthenticatedAs($customer, 'customer');
    expect(Hash::check('attacker-password', $customer->refresh()->password))->toBeFalse()
        ->and($customer->hasVerifiedEmail())->toBeTrue();
});

test('google login keeps the password of a verified account', function () {
    $customer = Customer::factory()->create([
        'email' => 'owner@example.com',
        'email_verified_at' => now(),
        'password' => 'my-password',
        'status' => 'active',
    ]);
    fakeGoogleUser('owner@example.com', true);

    $this->get(route('shop.auth.google.callback'));

    expect(Hash::check('my-password', $customer->refresh()->password))->toBeTrue()
        ->and($customer->google_id)->toBe('g-1');
});

test('google redirect carries a state parameter', function () {
    config(['services.google' => ['client_id' => 'id', 'client_secret' => 's', 'redirect' => 'http://localhost/cb']]);

    expect($this->get(route('shop.auth.google.redirect'))->headers->get('Location'))->toContain('state=');
});

test('a password change logs out other sessions', function () {
    $customer = Customer::factory()->create(['password' => 'password', 'status' => 'active']);
    $this->post(route('shop.account.login'), ['login' => $customer->email, 'password' => 'password']);
    $this->get(route('shop.orders.index'))->assertOk();

    Customer::query()->find($customer->id)->update(['password' => 'changed-elsewhere']);
    $this->app['auth']->forgetGuards();

    $this->get(route('shop.orders.index'))->assertRedirect(route('shop.account'));
    $this->assertGuest('customer');
});

test('login is rate limited', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post(route('shop.account.login'), ['login' => 'a@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors('login');
    }

    $this->post(route('shop.account.login'), ['login' => 'a@example.com', 'password' => 'wrong'])
        ->assertRedirect(route('shop.account'))
        ->assertSessionHas('error');
});

test('a customer can register, but not with a disposable email', function () {
    Notification::fake();
    $data = [
        'register_name' => 'Aye',
        'register_phone' => '0912345',
        'register_password' => 'password',
        'register_password_confirmation' => 'password',
    ];

    $this->post(route('shop.account.register'), [...$data, 'register_email' => 'a@mailinator.com'])
        ->assertSessionHasErrors('register_email');
    $this->post(route('shop.account.register'), [...$data, 'register_email' => 'a@example.com'])
        ->assertRedirect(route('shop.verification.notice'));

    Notification::assertSentTo(Customer::first(), CustomerVerifyEmail::class);
});

test('a customer can update their profile, with or without an email field', function () {
    $customer = Customer::factory()->create(['email' => 'a@example.com', 'email_verified_at' => now(), 'status' => 'active', 'password' => 'password']);
    $this->actingAs($customer, 'customer');

    $this->post(route('shop.account.profile.update'), ['name' => 'New', 'phone' => '0999', 'email' => 'a@example.com'])
        ->assertSessionHas('success');
    expect($customer->refresh()->name)->toBe('New')->and($customer->hasVerifiedEmail())->toBeTrue();

    $this->post(route('shop.account.profile.update'), ['name' => 'Newer', 'phone' => '0999', 'current_password' => 'password'])
        ->assertSessionHas('success');
});
