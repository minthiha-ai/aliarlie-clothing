@extends('layouts.app')

@section('title', 'Confirm your email | AliarLIE Clothing')

@section('content')
  <div class="mx-auto max-w-md px-4 pt-10 md:pt-16">
    <h1 class="display mb-4 text-5xl">Check your email</h1>
    <p class="mb-6">We sent a link to <strong class="font-semibold">{{ auth('customer')->user()->email }}</strong>. Open it to confirm your address, then you can order.</p>
    <form method="POST" action="{{ route('shop.verification.send') }}">
      @csrf
      <button class="btn w-full" type="submit">Send a new link</button>
    </form>
    <a href="{{ route('shop.account') }}" class="btn btn-ghost mt-2 w-full">Back to account</a>
  </div>
@endsection
