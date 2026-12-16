{{-- What Google and link previews show. Pages set the sections "title", "description", "share-image" and "canonical". --}}
@php
    $env = $__env;
    $title = trim($env->yieldContent('title', 'AliarLIE Clothing'));
    $description = trim($env->yieldContent('description')) ?: e('Streetwear from Yangon, made in small drops. Cash on delivery or online payment across Myanmar.');
    $canonical = trim($env->yieldContent('canonical')) ?: e(url()->current());
    $image = trim($env->yieldContent('share-image')) ?: e(asset('assets/img/share.jpg'));
    $isPrivate = request()->routeIs('shop.cart', 'shop.checkout', 'shop.account', 'shop.account.*', 'shop.orders.*', 'shop.password.*', 'shop.verification.*');
@endphp
  <title>{!! $title !!}</title>
  <meta name="description" content="{!! $description !!}">
@if ($isPrivate)
  <meta name="robots" content="noindex">
@else
  <link rel="canonical" href="{!! $canonical !!}">
  <meta property="og:site_name" content="A Liar Lie">
  <meta property="og:type" content="@yield('share-type', 'website')">
  <meta property="og:title" content="{!! $title !!}">
  <meta property="og:description" content="{!! $description !!}">
  <meta property="og:url" content="{!! $canonical !!}">
  <meta property="og:image" content="{!! $image !!}">
  <meta name="twitter:card" content="summary_large_image">
@endif
