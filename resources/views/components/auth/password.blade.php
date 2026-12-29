@props(['name', 'label', 'autocomplete' => 'current-password', 'hint' => null, 'minlength' => null])
@php
    $id = $name;
    $invalid = $errors->has($name);
    $describedBy = collect([
        $hint ? $id.'-hint' : null,
        $invalid ? $id.'-error' : null,
    ])->filter()->implode(' ');
@endphp
<div class="auth-field">
    <div class="auth-label-row">
        <label for="{{ $id }}">{{ $label }}</label>
        {{ $slot }}
    </div>
    <div class="auth-control">
        <x-auth.icon name="lock" />
        <input id="{{ $id }}" name="{{ $name }}" type="password" autocomplete="{{ $autocomplete }}" required
               @if ($minlength) minlength="{{ $minlength }}" @endif
               @if ($invalid) aria-invalid="true" @endif
               @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>
        <button type="button" class="auth-toggle" data-password-toggle aria-controls="{{ $id }}" aria-pressed="false"
                aria-label="{{ __('auth.show_password') }}" data-show-label="{{ __('auth.show_password') }}" data-hide-label="{{ __('auth.hide_password') }}">
            <svg data-eye="show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/>
            </svg>
            <svg data-eye="hide" class="hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.5 13.5 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><path d="m2 2 20 20"/><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
            </svg>
        </button>
    </div>
    @if ($hint)
        <p class="auth-hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="auth-error" id="{{ $id }}-error" role="alert">{{ $message }}</p>
    @enderror
</div>
