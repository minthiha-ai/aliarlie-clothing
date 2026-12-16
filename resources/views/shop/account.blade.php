@extends('layouts.app')

@section('title', (auth('customer')->check() ? 'My account' : 'Log in').' | AliarLIE Clothing')

@section('content')
  @auth('customer')
    @php($hasRealPhone = ! str_starts_with((string) $customer->phone, 'google-'))
    <x-page-head title="Account" />
    @include('shop.partials.account-nav')

    <div class="shell">
      @unless ($customer->hasVerifiedEmail())
        <div class="mb-8 flex flex-col items-start justify-between gap-4 bg-smoke p-4 md:flex-row md:items-center">
          <p><strong class="font-semibold">Confirm your email before you order.</strong> Open the link we sent you, or ask for a new one.</p>
          <form method="POST" action="{{ route('shop.verification.send') }}" class="shrink-0">
            @csrf
            <button class="btn btn-small" type="submit">Send a new link</button>
          </form>
        </div>
      @endunless

      <div class="grid items-start gap-12 lg:grid-cols-2 lg:gap-16">
        <section aria-labelledby="profile-title">
          <h2 id="profile-title" class="mb-4 text-xl font-semibold">Your details</h2>
          <form method="POST" action="{{ route('shop.account.profile.update') }}" class="space-y-4">
            @csrf
            <x-field name="name" label="Name" :value="old('name', $customer->name)" autocomplete="name" required />
            <x-field name="phone" label="Phone" type="tel" :value="old('phone', $hasRealPhone ? $customer->phone : '')" autocomplete="tel" :hint="$hasRealPhone ? null : 'Please add your phone number so we can deliver to you'" required />
            <x-field name="email" label="Email" type="email" :value="old('email', $customer->email)" autocomplete="email" />
            <details class="border-y border-line" @if ($errors->hasAny(['current_password', 'password'])) open @endif>
              <summary class="flex min-h-12 items-center font-medium">Change email or password</summary>
              <div class="space-y-4 pb-6">
                <x-field name="current_password" label="Current password" type="password" autocomplete="current-password" hint="Needed to change your email or password" />
                <p class="text-sm"><a class="link" href="{{ route('shop.password.request') }}">No password yet, or forgot it?</a></p>
                <x-field name="password" label="New password" type="password" autocomplete="new-password" hint="At least 8 characters. Leave empty to keep your password." />
                <x-field name="password_confirmation" label="New password again" type="password" autocomplete="new-password" />
              </div>
            </details>
            <button type="submit" class="btn">Save details</button>
          </form>
        </section>

        <section aria-labelledby="recent-title">
          <div class="mb-4 flex items-center justify-between">
            <h2 id="recent-title" class="text-xl font-semibold">Recent orders</h2>
            @if ($orders->isNotEmpty())
              <a href="{{ route('shop.orders.index') }}" class="link text-sm">See all</a>
            @endif
          </div>
          @if ($orders->isEmpty())
            <p class="mb-6">You have no orders yet.</p>
            <a href="{{ route('shop.index') }}" class="btn btn-ghost">Shop all</a>
          @else
            <ul class="divide-y divide-line border-y border-line">
              @foreach ($orders as $order)
                @include('shop.partials.order-row')
              @endforeach
            </ul>
          @endif
        </section>
      </div>
    </div>
  @else
    @php($isRegistering = request()->has('register') || old('register_email') || old('register_phone') || old('register_name'))
    <div class="mx-auto max-w-md px-4 pt-10 md:pt-16">
      <h1 class="display mb-6 text-5xl">{{ $isRegistering ? 'Create account' : 'Log in' }}</h1>

      @if ($isRegistering)
        <form method="POST" action="{{ route('shop.account.register') }}" class="space-y-4">
          @csrf
          <x-field name="register_name" label="Name" :value="old('register_name')" autocomplete="name" required />
          <x-field name="register_phone" label="Phone" type="tel" :value="old('register_phone')" autocomplete="tel" required />
          <x-field name="register_email" label="Email" type="email" :value="old('register_email')" autocomplete="email" required />
          <x-field name="register_password" label="Password" type="password" autocomplete="new-password" hint="At least 8 characters" required />
          <x-field name="register_password_confirmation" label="Password again" type="password" autocomplete="new-password" required />
          <button class="btn w-full" type="submit">Create account</button>
        </form>
      @else
        <form method="POST" action="{{ route('shop.account.login') }}" class="space-y-4">
          @csrf
          <x-field name="login" label="Email or phone" :value="old('login')" autocomplete="username" required />
          <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
          <div class="flex items-center justify-between gap-4">
            <label class="flex min-h-11 cursor-pointer items-center gap-3"><input type="checkbox" name="remember" value="1" class="size-5 accent-ink" @checked(old('remember'))>Remember me</label>
            <a class="link text-sm" href="{{ route('shop.password.request') }}">Forgot password?</a>
          </div>
          <button class="btn w-full" type="submit">Log in</button>
        </form>
      @endif

      <a href="{{ route('shop.auth.google.redirect') }}" class="btn btn-ghost mt-2 w-full">Continue with Google</a>
      <p class="mt-8 border-t border-line pt-6">
        @if ($isRegistering)
          Already have an account? <a class="link font-medium" href="{{ route('shop.account') }}">Log in</a>
        @else
          New here? <a class="link font-medium" href="{{ route('shop.account', ['register' => 1]) }}">Create an account</a>
        @endif
      </p>
    </div>
  @endauth
@endsection

@guest('customer')
  @if (config('services.google.client_id'))
    @push('scripts')
      <script>
        window.handleGoogleOneTap = async ({ credential } = {}) => {
          if (!credential) {
            return;
          }
          const response = await fetch(@json(route('shop.auth.google.one-tap')), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify({ credential }),
          });
          const data = await response.json().catch(() => ({}));
          if (data.redirect) {
            window.location.href = data.redirect;
          }
        };
      </script>
      <script src="https://accounts.google.com/gsi/client" async defer></script>
      <div id="g_id_onload" data-client_id="{{ config('services.google.client_id') }}" data-auto_select="true" data-callback="handleGoogleOneTap" data-cancel_on_tap_outside="false"></div>
    @endpush
  @endif
@endguest
