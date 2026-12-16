@extends('layouts.app')

@section('title', 'My addresses | AliarLIE Clothing')

@section('content')
  <x-page-head title="Addresses" />
  @include('shop.partials.account-nav')

  <div class="shell grid items-start gap-12 lg:grid-cols-2 lg:gap-16">
    <section aria-labelledby="saved-title">
      <h2 id="saved-title" class="mb-4 text-xl font-semibold">Saved addresses</h2>
      @if ($addresses->isEmpty())
        <p>You have no saved addresses. The address you order to is saved here.</p>
      @else
        <ul class="divide-y divide-line border-y border-line">
          @foreach ($addresses as $address)
            <li class="flex justify-between gap-4 py-4">
              <address class="leading-relaxed not-italic">
                <span class="font-medium">{{ $address->receiver_name }}</span><br>{{ $address->phone }}<br>{{ $address->address }}<br>{{ $address->township }}, {{ $address->city }}
              </address>
              <form method="POST" action="{{ route('shop.account.addresses.destroy', $address->id) }}" data-confirm="Remove this address?">
                @csrf
                @method('DELETE')
                <button class="link min-h-11 text-sm" type="submit">Remove<span class="sr-only"> address for {{ $address->receiver_name }}</span></button>
              </form>
            </li>
          @endforeach
        </ul>
      @endif
    </section>

    <section aria-labelledby="new-title">
      <h2 id="new-title" class="mb-4 text-xl font-semibold">Add an address</h2>
      <form method="POST" action="{{ route('shop.account.addresses.store') }}" class="space-y-4">
        @csrf
        <x-field name="receiver_name" label="Receiver’s name" :value="old('receiver_name')" autocomplete="name" required />
        <x-field name="phone" label="Phone" type="tel" :value="old('phone')" autocomplete="tel" required />
        <div class="grid gap-4 sm:grid-cols-2">
          <x-field name="state_region_id" label="State or region" type="select" required
            :data-townships-url="route('shop.account.townships')" data-township-field="township_id" :data-township="old('township_id')">
            <option value="">Choose a state or region</option>
            @foreach ($stateRegions as $region)
              <option value="{{ $region->id }}" @selected((string) old('state_region_id') === (string) $region->id)>{{ $region->name }}</option>
            @endforeach
          </x-field>
          <x-field name="township_id" label="Township" type="select" required disabled>
            <option value="">Choose a state or region first</option>
          </x-field>
        </div>
        <x-field name="address" label="Address" :value="old('address')" autocomplete="street-address" hint="House number, street and ward" required />
        <button type="submit" class="btn">Save address</button>
      </form>
    </section>
  </div>
@endsection
