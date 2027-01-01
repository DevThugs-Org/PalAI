@extends('layouts.auth')

@section('title', __('auth.reset'))

@section('content')
    <h1 class="auth-title" tabindex="-1">{{ __('auth.reset') }}</h1>
    <p class="auth-lead">{{ __('auth.reset_lead') }}</p>

    <form class="auth-form" method="post" action="{{ route('password.update') }}" data-auth-form novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-auth.field name="email" :label="__('auth.email')" type="email" inputmode="email" :value="old('email', is_string(request()->query('email')) ? request()->query('email') : null)" autocomplete="email" />
        <x-auth.password name="password" :label="__('auth.password')" autocomplete="new-password" minlength="10" />
        <x-auth.password name="password_confirmation" :label="__('auth.password_confirmation')" autocomplete="new-password" minlength="10" />

        <button class="auth-submit" type="submit" data-auth-submit data-label="{{ __('auth.reset') }}" data-loading="{{ __('auth.resetting') }}">
            <span data-submit-label>{{ __('auth.reset') }}</span>
        </button>
    </form>

    <p class="auth-switch">
        <a href="{{ route('login') }}">{{ __('auth.back_sign_in') }}</a>
    </p>
@endsection
