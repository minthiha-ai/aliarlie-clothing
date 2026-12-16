@php
    $notices = collect(['success' => session('success'), 'info' => session('warning'), 'error' => session('error') ?? $errors->first()])->filter();
    $styles = 'pointer-events-auto flex items-start gap-3 bg-ink p-1 pl-4 text-white data-[type=error]:bg-red-text';
@endphp
<div data-toasts role="status" class="pointer-events-none fixed inset-x-4 top-20 z-50 ml-auto flex max-w-sm flex-col gap-2">
  @foreach ($notices as $type => $message)
    <div data-toast data-type="{{ $type }}" class="{{ $styles }}">
      <p data-toast-text class="grow py-2">{{ $message }}</p>
      <button type="button" data-toast-close class="inline-flex size-11 items-center justify-center" aria-label="Dismiss"><x-shop-icon name="close" /></button>
    </div>
  @endforeach
</div>
<template id="toast-template">
  <div data-toast class="{{ $styles }}">
    <p data-toast-text class="grow py-2"></p>
    <button type="button" data-toast-close class="inline-flex size-11 items-center justify-center" aria-label="Dismiss"><x-shop-icon name="close" /></button>
  </div>
</template>
