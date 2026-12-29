@extends('layouts.auth')

@section('title', __('auth.welcome_back'))

@section('content')
    <h1>{{ __('auth.welcome_back') }}</h1>
    <p class="auth-lead">{{ __('auth.welcome_lead') }}</p>

    <form class="auth-form" method="post" action="{{ route('login.store') }}" data-auth-form>
        @csrf

        <div class="auth-field">
            <label for="email">{{ __('auth.email') }}</label>
            <div class="auth-control">
                <x-auth.icon name="mail" />
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required
                       @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            </div>
            @error('email')
                <p class="auth-error" id="email-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <x-auth.password name="password" :label="__('auth.password')" autocomplete="current-password">
            <a href="{{ route('password.request') }}">{{ __('auth.forgot') }}</a>
        </x-auth.password>

        <button class="auth-submit" type="submit" data-auth-submit data-label="{{ __('auth.sign_in') }}" data-loading="{{ __('auth.signing_in') }}">
            <span class="auth-spinner" aria-hidden="true"></span>
            <span data-submit-label>{{ __('auth.sign_in') }}</span>
        </button>
    </form>

    <p class="auth-switch">
        {{ __('auth.no_account') }}
        <a href="{{ route('register') }}">{{ __('auth.create_farmer') }}</a>
    </p>
@endsection
