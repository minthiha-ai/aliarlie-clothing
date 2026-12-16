@extends('layouts.app')

@section('title', 'Reset password | AliarLIE Clothing')

@section('content')
  <div class="mx-auto max-w-md px-4 pt-10 md:pt-16">
    <h1 class="display mb-4 text-5xl">Reset password</h1>
    <p class="mb-6">Enter your account email and we’ll send you a link to set a new password. This also works if you signed up with Google.</p>
    <form method="POST" action="{{ route('shop.password.email') }}" class="space-y-4">
      @csrf
      <x-field name="email" label="Email" type="email" :value="old('email', auth('customer')->user()?->email)" autocomplete="email" required />
      <button class="btn w-full" type="submit">Send link</button>
    </form>
    <a href="{{ route('shop.account') }}" class="btn btn-ghost mt-2 w-full">Back to account</a>
  </div>
@endsection
