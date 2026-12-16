<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="#0b0b0b">
  <title>@yield('title', 'AliarLIE Clothing')</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('assets/img/favicon.svg') }}">
  <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600&family=Bebas+Neue&family=Noto+Sans+Myanmar:wght@400;600&display=swap">
  <script>
    // Before the first paint: turn motion on, unless the visitor asked for less or is saving data.
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches && !navigator.connection?.saveData && window.WebGL2RenderingContext) {
      document.documentElement.classList.add('motion');
      setTimeout(() => window.sceneSettled || document.querySelector('[data-scene]')?.classList.add('is-static'), 8000);
    }
  </script>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh flex-col">
  @php
    $links = ['Shop' => ['shop.index', 'shop.product', 'shop.collection'], 'Stories' => ['shop.stories', 'shop.stories.show'], 'Contact' => ['contact']];
    $cartCount = (int) session('cart_count', 0);
    $isLoggedIn = auth('customer')->check();
  @endphp
  <a href="#main" class="btn sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50">Skip to content</a>

  <header class="site-header sticky top-0 z-40">
    <div class="shell grid h-16 grid-cols-[1fr_auto_1fr] items-center">
      <div class="flex items-center">
        <button type="button" class="icon-btn -ml-3 lg:hidden" data-open="menu" aria-label="Menu"><x-shop-icon name="menu" class="size-6" /></button>
        <nav class="hidden gap-8 lg:flex" aria-label="Main">
          @foreach ($links as $label => $routes)
            <a href="{{ route($routes[0]) }}" @if (request()->routeIs(...$routes)) aria-current="page" @endif class="py-3 font-medium decoration-lie decoration-2 underline-offset-8 hover:underline aria-[current=page]:underline">{{ $label }}</a>
          @endforeach
        </nav>
      </div>
      <a href="{{ route('home') }}" class="relative">
        <img src="{{ asset('assets/img/logo-main.png') }}" alt="A Liar Lie, home" width="1134" height="239" class="logo-dark h-8 w-auto md:h-10">
        <img src="{{ asset('assets/img/logo-light.png') }}" alt="" width="1134" height="239" class="logo-light absolute inset-0 h-8 w-auto md:h-10">
      </a>
      <div class="flex items-center justify-end">
        <button type="button" class="icon-btn" data-open="search" aria-label="Search"><x-shop-icon name="search" /></button>
        <a href="{{ route('shop.account') }}" class="icon-btn hidden! sm:inline-flex!" aria-label="{{ $isLoggedIn ? 'My account' : 'Log in' }}"><x-shop-icon name="user" /></a>
        <a href="{{ route('shop.cart') }}" class="icon-btn relative -mr-3" data-open="cart-drawer" aria-label="Cart">
          <x-shop-icon name="bag" />
          <span data-cart-count class="absolute top-1 right-0 min-w-5 rounded-full bg-red-text px-1 text-center text-xs leading-5 font-semibold text-white tabular-nums" @if ($cartCount === 0) hidden @endif>{{ $cartCount }}</span>
        </a>
      </div>
    </div>
  </header>

  @include('partials.toasts')

  <main id="main" class="grow">
    @yield('content')
  </main>

  <footer class="mt-16 border-t border-coal bg-ink text-white md:mt-24">
    <div class="shell grid gap-10 py-12 md:grid-cols-[2fr_1fr_1fr] md:py-16">
      <div>
        <img src="{{ asset('assets/img/logo-light.png') }}" alt="A Liar Lie" width="1134" height="239" class="-ml-3 h-10 w-auto" loading="lazy">
        <form class="mt-8 max-w-md" action="{{ route('newsletter.store') }}" method="post">
          @csrf
          <div class="hidden" aria-hidden="true">
            <label for="newsletter_website">Leave this blank</label>
            <input type="text" id="newsletter_website" name="newsletter_website" tabindex="-1" autocomplete="off">
          </div>
          <label for="newsletter_email" class="mb-2 block font-medium">Hear about new drops by email</label>
          <div class="flex">
            <input class="input min-w-0 border-white" type="email" id="newsletter_email" name="newsletter_email" value="{{ old('newsletter_email') }}" maxlength="255" autocomplete="email" required>
            <button class="btn btn-invert shrink-0 border-l-ink" type="submit">Sign up</button>
          </div>
          @error('newsletter_email')
            <p class="mt-2 text-sm">{{ $message }}</p>
          @enderror
        </form>
      </div>
      <nav aria-label="Footer">
        <ul>
          <li><a class="inline-flex min-h-11 items-center hover:underline" href="{{ route('shop.index') }}">Shop</a></li>
          <li><a class="inline-flex min-h-11 items-center hover:underline" href="{{ route('contact') }}">Contact</a></li>
          @foreach ($footerPages as $page)
            <li><a class="inline-flex min-h-11 items-center hover:underline" href="{{ route('pages.show', $page->slug) }}">{{ $page->title }}</a></li>
          @endforeach
        </ul>
      </nav>
      <ul aria-label="Social media">
        @foreach (['facebook' => 'https://www.facebook.com/aliarlieclothing', ...($footerContact?->socialLinks() ?? [])] as $network => $url)
          <li><a class="inline-flex min-h-11 items-center hover:underline" href="{{ $url }}" target="_blank" rel="noopener">{{ ucfirst($network) }}</a></li>
        @endforeach
      </ul>
    </div>
  </footer>

  <dialog id="menu" class="drawer drawer-left bg-ink text-white" aria-label="Menu">
    <div class="flex h-full flex-col p-4">
      <button type="button" class="icon-btn -ml-3" data-close aria-label="Close menu"><x-shop-icon name="close" class="size-6" /></button>
      <nav class="mt-6" aria-label="Mobile">
        @foreach ($links as $label => $routes)
          <a href="{{ route($routes[0]) }}" class="menu-line display block py-3 text-6xl {{ request()->routeIs(...$routes) ? 'text-lie' : '' }}">{{ $label }}</a>
        @endforeach
      </nav>
      <a href="{{ route('shop.account') }}" class="btn btn-invert mt-auto w-full">{{ $isLoggedIn ? 'My account' : 'Log in or register' }}</a>
    </div>
  </dialog>

  <dialog id="search" class="m-0 w-full max-w-none bg-white p-0" aria-label="Search">
    <form action="{{ route('shop.index') }}" method="get" role="search" class="shell flex items-center gap-2 py-4">
      <label for="site-search" class="sr-only">Search products</label>
      <input class="input" type="search" id="site-search" name="search" placeholder="Search products" value="{{ request('search') }}" autofocus>
      <button class="btn" type="submit">Search</button>
      <button type="button" class="icon-btn" data-close aria-label="Close search"><x-shop-icon name="close" /></button>
    </form>
  </dialog>

  <dialog id="cart-drawer" class="drawer drawer-right" aria-labelledby="cart-drawer-title">
    <div class="flex h-full flex-col">
      <div class="flex items-center justify-between border-b border-line p-4 md:px-6">
        <h2 id="cart-drawer-title" class="display text-3xl">Cart</h2>
        <button type="button" class="icon-btn -mr-3" data-close aria-label="Close cart"><x-shop-icon name="close" /></button>
      </div>
      <div data-cart="drawer" tabindex="-1" class="flex min-h-0 grow flex-col">
        @include('partials.sidebar-cart')
      </div>
    </div>
  </dialog>

  @stack('scripts')
</body>
</html>
