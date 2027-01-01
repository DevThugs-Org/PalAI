@props(['name', 'label', 'autocomplete' => 'current-password', 'minlength' => null])
@php
    $invalid = $errors->has($name);
@endphp
<div class="auth-field">
    <label for="{{ $name }}">{{ $label }}</label>
    <div class="auth-control auth-control-password">
        <input id="{{ $name }}" name="{{ $name }}" type="password" autocomplete="{{ $autocomplete }}" required
               @if ($minlength) minlength="{{ $minlength }}" @endif
               autocapitalize="none"
               @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>
        <button type="button" class="auth-toggle" data-password-toggle aria-controls="{{ $name }}" aria-pressed="false"
                aria-label="{{ __('auth.show') }}: {{ $label }}"
                data-show-label="{{ __('auth.show') }}"
                data-hide-label="{{ __('auth.hide') }}"
                data-field-label="{{ $label }}">{{ __('auth.show') }}</button>
    </div>
    <div aria-live="polite">
        @error($name)
            <p class="auth-error" id="{{ $name }}-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
</div>
