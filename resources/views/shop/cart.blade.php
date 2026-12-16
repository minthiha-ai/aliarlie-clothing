@extends('layouts.app')

@section('title', 'Cart | AliarLIE Clothing')

@section('content')
  <x-page-head title="Cart" />
  <div class="shell" data-cart="page" tabindex="-1">
    @include('partials.cart-content')
  </div>
@endsection
