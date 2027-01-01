@extends('layouts.auth')

@section('title', __('auth.create_account'))

@section('content')
    <h1 class="auth-title" tabindex="-1">{{ __('auth.create_account') }}</h1>
    <p class="auth-lead">{{ __('auth.create_lead') }}</p>

    <form class="auth-form auth-form-register" method="post" action="{{ route('register.store') }}" data-auth-form novalidate>
        @csrf

        <x-auth.field name="name" :label="__('auth.full_name')" :value="old('name')" autocomplete="name" maxlength="150" />
        <x-auth.field name="email" :label="__('auth.email')" type="email" inputmode="email" :value="old('email')" autocomplete="email" />
        <x-auth.field name="phone" :label="__('auth.phone')" type="tel" inputmode="tel" :value="old('phone')" autocomplete="tel" :required="false" maxlength="32" />
        <x-auth.password name="password" :label="__('auth.password')" autocomplete="new-password" minlength="10" />
        <x-auth.password name="password_confirmation" :label="__('auth.password_confirmation')" autocomplete="new-password" minlength="10" />

        <button class="auth-submit auth-submit-register" type="submit" data-auth-submit data-label="{{ __('auth.create_account_button') }}" data-loading="{{ __('auth.creating_account') }}">
            <span data-submit-label>{{ __('auth.create_account_button') }}</span>
        </button>
        <p class="auth-farmers">{{ __('auth.farmers_only') }}</p>
    </form>

    <p class="auth-switch">
        {{ __('auth.have_account') }}
        <a href="{{ route('login') }}">{{ __('auth.sign_in') }}</a>
    </p>
@endsection
