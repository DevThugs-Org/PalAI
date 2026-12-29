@extends('layouts.auth')

@section('title', __('auth.create_account'))

@section('content')
    <h1>{{ __('auth.create_account') }}</h1>
    <p class="auth-lead">{{ __('auth.create_lead') }}</p>

    <form class="auth-form" method="post" action="{{ route('register.store') }}" data-auth-form>
        @csrf

        <div class="auth-field">
            <label for="name">{{ __('auth.full_name') }}</label>
            <div class="auth-control">
                <x-auth.icon name="user" />
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required maxlength="150"
                       @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif>
            </div>
            @error('name')
                <p class="auth-error" id="name-error">{{ $message }}</p>
            @enderror
        </div>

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

        <div class="auth-field">
            <label for="phone">{{ __('auth.phone_optional') }}</label>
            <div class="auth-control">
                <x-auth.icon name="phone" />
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" maxlength="32"
                       @if ($errors->has('phone')) aria-invalid="true" aria-describedby="phone-error" @endif>
            </div>
            @error('phone')
                <p class="auth-error" id="phone-error">{{ $message }}</p>
            @enderror
        </div>

        <x-auth.password name="password" :label="__('auth.password')" autocomplete="new-password" minlength="10" :hint="__('auth.password_hint')" />
        <x-auth.password name="password_confirmation" :label="__('auth.password_confirmation')" autocomplete="new-password" minlength="10" />

        <button class="auth-submit" type="submit" data-auth-submit data-label="{{ __('auth.create_account_button') }}" data-loading="{{ __('auth.creating_account') }}">
            <span class="auth-spinner" aria-hidden="true"></span>
            <span data-submit-label>{{ __('auth.create_account_button') }}</span>
        </button>
    </form>

    <p class="auth-switch">
        {{ __('auth.have_account') }}
        <a href="{{ route('login') }}">{{ __('auth.sign_in') }}</a>
    </p>
@endsection
