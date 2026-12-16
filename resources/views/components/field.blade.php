@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'id' => null, 'optional' => false])
@php
    $id ??= $name;
    $describedBy = trim(($hint ? "{$id}-hint " : '').($errors->has($name) ? "{$id}-error" : ''));
    $control = $attributes->merge([
        'id' => $id,
        'name' => $name,
        'class' => 'input',
        'required' => (bool) $required,
        'aria-invalid' => $errors->has($name) ? 'true' : null,
        'aria-describedby' => $describedBy ?: null,
    ]);
@endphp
<div>
  <label for="{{ $id }}" class="mb-2 block text-sm font-medium">{{ $label }}@if ($optional) <span class="text-mute">(optional)</span>@endif</label>
  @if ($type === 'select')
    <select {{ $control }}>{{ $slot }}</select>
  @elseif ($type === 'textarea')
    <textarea {{ $control->merge(['rows' => 3]) }}>{{ $value }}</textarea>
  @else
    <input type="{{ $type }}" {{ $control }} @if ($value !== null) value="{{ $value }}" @endif>
  @endif
  @if ($hint)
    <p id="{{ $id }}-hint" class="mt-2 text-sm text-mute">{{ $hint }}</p>
  @endif
  @error($name)
    <p id="{{ $id }}-error" class="mt-2 text-sm font-medium text-red-text">{{ $message }}</p>
  @enderror
</div>
