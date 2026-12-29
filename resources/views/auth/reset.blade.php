@extends('layouts.auth')

@section('title', __('auth.reset'))

@section('content')
    <h1>{{ __('auth.reset') }}</h1>
    <p class="auth-lead">{{ __('auth.reset_lead') }}</p>

    <form class="auth-form" method="post" action="{{ route('password.update') }}" data-auth-form>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="auth-field">
            <label for="email">{{ __('auth.email') }}</label>
            <div class="auth-control">
                <x-auth.icon name="mail" />
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required
                       @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            </div>
            @error('email')
                <p class="auth-error" id="email-error">{{ $message }}</p>
            @enderror
        </div>

        <x-auth.password name="password" :label="__('auth.password')" autocomplete="new-password" minlength="10" :hint="__('auth.password_hint')" />
        <x-auth.password name="password_confirmation" :label="__('auth.password_confirmation')" autocomplete="new-password" minlength="10" />

        <button class="auth-submit" type="submit" data-auth-submit data-label="{{ __('auth.reset') }}" data-loading="{{ __('auth.resetting') }}">
            <span class="auth-spinner" aria-hidden="true"></span>
            <span data-submit-label>{{ __('auth.reset') }}</span>
        </button>
    </form>
@endsection
