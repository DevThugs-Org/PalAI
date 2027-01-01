@extends('layouts.auth')

@section('title', __('auth.forgot'))

@section('content')
    <h1 class="auth-title" tabindex="-1">{{ __('auth.forgot') }}</h1>
    <p class="auth-lead">{{ __('auth.forgot_lead') }}</p>

    <form class="auth-form" method="post" action="{{ route('password.email') }}" data-auth-form novalidate>
        @csrf
        <x-auth.field name="email" :label="__('auth.email')" type="email" inputmode="email" :value="old('email')" autocomplete="email" />
        <button class="auth-submit" type="submit" data-auth-submit data-label="{{ __('auth.send_reset') }}" data-loading="{{ __('auth.sending_reset') }}">
            <span data-submit-label>{{ __('auth.send_reset') }}</span>
        </button>
    </form>

    <p class="auth-switch">
        <a href="{{ route('login') }}">{{ __('auth.back_sign_in') }}</a>
    </p>
@endsection
