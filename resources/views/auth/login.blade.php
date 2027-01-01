@extends('layouts.auth')

@section('title', __('auth.welcome_back'))

@section('content')
    <h1 class="auth-title" tabindex="-1">{{ __('auth.welcome_back') }}</h1>
    <p class="auth-lead">{{ __('auth.welcome_lead') }}</p>

    <form class="auth-form" method="post" action="{{ route('login.store') }}" data-auth-form novalidate>
        @csrf

        <x-auth.field name="email" :label="__('auth.email')" type="email" inputmode="email" :value="old('email')" autocomplete="username" />

        <div>
            <x-auth.password name="password" :label="__('auth.password')" autocomplete="current-password" />
            <a class="auth-forgot" href="{{ route('password.request') }}">{{ __('auth.forgot') }}</a>
        </div>

        <button class="auth-submit" type="submit" data-auth-submit data-label="{{ __('auth.sign_in') }}" data-loading="{{ __('auth.signing_in') }}">
            <span data-submit-label>{{ __('auth.sign_in') }}</span>
        </button>
    </form>

    <p class="auth-switch">
        {{ __('auth.no_account') }}
        <a href="{{ route('register') }}">{{ __('auth.create_farmer') }}</a>
    </p>
@endsection
