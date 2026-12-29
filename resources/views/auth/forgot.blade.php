@extends('layouts.auth')

@section('title', __('auth.forgot'))

@section('content')
    <h1>{{ __('auth.forgot') }}</h1>
    <p class="auth-lead">{{ __('auth.forgot_lead') }}</p>

    <form class="auth-form" method="post" action="{{ route('password.email') }}" data-auth-form>
        @csrf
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
        <button class="auth-submit" type="submit" data-auth-submit data-label="{{ __('auth.send_reset') }}" data-loading="{{ __('auth.sending_reset') }}">
            <span class="auth-spinner" aria-hidden="true"></span>
            <span data-submit-label>{{ __('auth.send_reset') }}</span>
        </button>
    </form>

    <p class="auth-switch">
        <a href="{{ route('login') }}">{{ __('auth.back_sign_in') }}</a>
    </p>
@endsection
