<?php

use App\Models\Customer;
use App\Notifications\CustomerResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

beforeEach(function () {
    $this->withoutDefer();
    Notification::fake();
    $this->customer = Customer::factory()->create(['email' => 'a@example.com', 'status' => 'active', 'password' => 'old-password', 'email_verified_at' => null]);
    $this->reset = fn (string $token, string $password = 'new-password') => $this->post(route('shop.password.update'), [
        'token' => $token, 'email' => 'a@example.com', 'password' => $password, 'password_confirmation' => $password,
    ]);
});

test('a customer can reset a forgotten password with the emailed link', function () {
    $this->get(route('shop.password.request'))->assertOk();
    $this->post(route('shop.password.email'), ['email' => 'a@example.com'])->assertSessionHas('success');

    $token = null;
    Notification::assertSentTo($this->customer, CustomerResetPassword::class, function (CustomerResetPassword $mail) use (&$token): bool {
        $token = $mail->token;
        $url = $mail->toMail($this->customer)->actionUrl;
        $this->get($url)->assertOk()->assertSee('a@example.com');

        return true;
    });

    ($this->reset)($token)->assertRedirect(route('shop.account'))->assertSessionHas('success');
    expect(Hash::check('new-password', $this->customer->fresh()->password))->toBeTrue()
        ->and($this->customer->fresh()->hasVerifiedEmail())->toBeTrue();

    ($this->reset)($token, 'another-password')->assertSessionHas('error');
    expect(Hash::check('new-password', $this->customer->fresh()->password))->toBeTrue();
});

test('the reply does not reveal which emails have accounts', function () {
    $known = $this->post(route('shop.password.email'), ['email' => 'a@example.com'])->getSession()->get('success');
    $unknown = $this->post(route('shop.password.email'), ['email' => 'nobody@example.com'])->getSession()->get('success');

    expect($unknown)->toBe($known);
    Notification::assertCount(1);
});

test('deactivated customers cannot reset', function () {
    $token = Password::broker('customers')->createToken($this->customer);
    $this->customer->update(['status' => 'blocked']);

    $this->post(route('shop.password.email'), ['email' => 'a@example.com']);
    Notification::assertNothingSent();
    ($this->reset)($token)->assertSessionHas('error');
});

test('wrong or expired links are refused', function () {
    ($this->reset)('wrong')->assertSessionHas('error');

    $token = Password::broker('customers')->createToken($this->customer);
    $this->travel(61)->minutes();
    ($this->reset)($token)->assertSessionHas('error');
    expect(Hash::check('old-password', $this->customer->fresh()->password))->toBeTrue();
});

test('resetting logs out other sessions', function () {
    $this->actingAs($this->customer, 'customer')->get(route('shop.orders.index'))->assertOk();
    $this->customer->forceFill(['password' => 'changed-elsewhere'])->save();

    $this->get(route('shop.orders.index'))->assertRedirect(route('shop.account'));
});

test('google customers need a password before changing their email', function () {
    $this->customer->update(['google_id' => '123']);
    $this->actingAs($this->customer, 'customer')
        ->post(route('shop.account.profile.update'), ['name' => 'A', 'phone' => '0911', 'email' => 'evil@example.com'])
        ->assertSessionHasErrors('current_password');
});

test('removed placeholder pages redirect', function (string $path, string $target) {
    $this->get($path)->assertRedirect($target);
})->with([['/shop/account/payments', '/shop/account'], ['/shop/account/returns', '/shop/orders']]);
