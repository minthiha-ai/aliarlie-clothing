@extends('layouts.app')

@section('title', 'My orders | AliarLIE Clothing')

@section('content')
  <x-page-head title="Orders" />
  @include('shop.partials.account-nav')
  <div class="shell">
    @if ($orders->isEmpty())
      <p class="mb-6">You have no orders yet.</p>
      <a href="{{ route('shop.index') }}" class="btn">Shop all</a>
    @else
      <ul class="max-w-3xl divide-y divide-line border-y border-line">
        @foreach ($orders as $order)
          @include('shop.partials.order-row')
        @endforeach
      </ul>
    @endif
  </div>
@endsection
