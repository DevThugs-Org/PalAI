@props([
    'name',
    'label',
    'type' => 'text',
    'autocomplete' => null,
    'inputmode' => null,
    'value' => null,
    'required' => true,
    'maxlength' => null,
    'minlength' => null,
])
@php
    $invalid = $errors->has($name);
@endphp
<div class="auth-field">
    <label for="{{ $name }}">{{ $label }}</label>
    <div class="auth-control">
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
               @if (! is_null($value)) value="{{ $value }}" @endif
               @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
               @if ($inputmode) inputmode="{{ $inputmode }}" @endif
               @if ($required) required @endif
               @if ($maxlength) maxlength="{{ $maxlength }}" @endif
               @if ($minlength) minlength="{{ $minlength }}" @endif
               @if ($name === 'name') autocapitalize="words" @else autocapitalize="none" @endif
               @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
               {{ $attributes }}>
        {{ $slot }}
    </div>
    <div aria-live="polite">
        @error($name)
            <p class="auth-error" id="{{ $name }}-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
</div>
