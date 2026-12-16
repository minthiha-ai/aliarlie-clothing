@extends('layouts.app')

@section('title', 'Set a new password | AliarLIE Clothing')

@section('content')
  <div class="mx-auto max-w-md px-4 pt-10 md:pt-16">
    <h1 class="display mb-6 text-5xl">Set a new password</h1>
    <form method="POST" action="{{ route('shop.password.update') }}" class="space-y-4">
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">
      <x-field name="email" label="Email" type="email" :value="old('email', $email)" autocomplete="username" required />
      <x-field name="password" label="New password" type="password" autocomplete="new-password" hint="At least 8 characters" minlength="8" required />
      <x-field name="password_confirmation" label="New password again" type="password" autocomplete="new-password" minlength="8" required />
      <button class="btn w-full" type="submit">Save password</button>
    </form>
  </div>
@endsection
