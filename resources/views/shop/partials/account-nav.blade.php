<nav class="shell mb-8 flex items-center gap-2 overflow-x-auto pb-1 [scrollbar-width:none]" aria-label="Account">
  @foreach (['shop.account' => 'Profile', 'shop.orders.index' => 'Orders', 'shop.account.addresses' => 'Addresses'] as $name => $label)
    <a href="{{ route($name) }}" class="chip" @if (request()->routeIs($name)) aria-current="true" @endif>{{ $label }}</a>
  @endforeach
  <form method="POST" action="{{ route('shop.account.logout') }}" class="ml-auto">
    @csrf
    <button type="submit" class="link min-h-11 px-2 text-sm whitespace-nowrap">Log out</button>
  </form>
</nav>
