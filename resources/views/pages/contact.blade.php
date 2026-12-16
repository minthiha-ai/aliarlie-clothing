@extends('layouts.app')

@section('title', 'Contact | AliarLIE Clothing')
@section('description', 'Contact A Liar Lie about orders, sizes and delivery.')

@section('content')
  <x-page-head title="Contact" :banner="$banner?->page === 'contact' ? $banner : null" />

  <div class="shell grid items-start gap-12 pt-4 lg:grid-cols-2 lg:gap-16">
    <div class="space-y-8 lg:order-last">
      @foreach ([1, 2] as $number)
        @php([$name, $address] = [$contactInfo?->{"address_{$number}_title"}, $contactInfo?->{"address_{$number}_text"}])
        @if ($name || $address)
          <section>
            <h2 class="mb-1 font-semibold">{{ $name ?? 'Address' }}</h2>
            @if ($address)
              <p class="whitespace-pre-line">{{ $address }}</p>
              <a class="link inline-flex min-h-11 items-center" href="https://www.google.com/maps/search/?{{ http_build_query(['api' => 1, 'query' => "{$address}, Yangon, Myanmar"]) }}" target="_blank" rel="noopener">Open in Google Maps</a>
            @endif
          </section>
        @endif
      @endforeach
      @if ($contactInfo?->phone)
        <section><h2 class="mb-1 font-semibold">Phone</h2><a class="link inline-flex min-h-11 items-center" href="tel:{{ preg_replace('/\s+/', '', $contactInfo->phone) }}">{{ $contactInfo->phone }}</a></section>
      @endif
      @if ($contactInfo?->email)
        <section><h2 class="mb-1 font-semibold">Email</h2><a class="link inline-flex min-h-11 items-center" href="mailto:{{ $contactInfo->email }}">{{ $contactInfo->email }}</a></section>
      @endif
    </div>

    <form action="{{ route('contact.store') }}" method="post" class="space-y-4" data-once>
      @csrf
      <div class="hidden" aria-hidden="true">
        <label for="website">Leave this blank</label>
        <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
      </div>
      <x-field name="name" label="Name" :value="old('name')" autocomplete="name" required />
      <div class="grid gap-4 sm:grid-cols-2">
        <x-field name="email" label="Email" type="email" :value="old('email')" autocomplete="email" required />
        <x-field name="phone" label="Phone" type="tel" :value="old('phone')" autocomplete="tel" optional />
      </div>
      <x-field name="message" label="Message" type="textarea" :value="old('message')" rows="6" minlength="20" hint="If it is about an order, include the order number" required />
      <button class="btn" type="submit" data-busy="Sending">Send message</button>
    </form>
  </div>
@endsection
