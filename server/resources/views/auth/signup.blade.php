@extends('layouts.app')
@section('title', __('ui.signup_title').' | Atlantic Oil')
@section('body-class', 'auth-page-wrap')
@section('content')
<section class="auth-page" aria-labelledby="sign-up-title">
    <div class="auth-card">
        <span class="auth-card__mark"><i class="fas fa-user-plus" aria-hidden="true"></i></span>
        <p class="eyebrow" style="color:var(--blue-700)">ATLANTIC OIL</p>
        <h1 id="sign-up-title">{{ __('ui.signup_title') }}</h1>
        <p>{{ __('ui.signup_intro') }}</p>

        <div class="auth-form" role="group" aria-label="{{ __('ui.signup_fields_unavailable') }}" aria-describedby="auth-notice">
            <div class="form-field">
                <label for="signup-name">{{ __('ui.name') }}</label>
                <input id="signup-name" type="text" autocomplete="name" placeholder="{{ __('ui.your_name') }}" disabled aria-describedby="auth-notice">
            </div>
            <div class="form-field">
                <label for="signup-email">{{ __('ui.email_address') }}</label>
                <input id="signup-email" type="email" autocomplete="email" placeholder="{{ __('ui.email_example') }}" disabled aria-describedby="auth-notice">
            </div>
            <div class="form-field">
                <label for="signup-password">{{ __('ui.password') }}</label>
                <input id="signup-password" type="password" autocomplete="new-password" placeholder="{{ __('ui.create_password') }}" disabled aria-describedby="auth-notice">
            </div>
            <button class="button" type="button" disabled aria-disabled="true">{{ __('ui.sign_up') }}</button>
        </div>

        <p class="auth-placeholder" id="auth-notice" role="note">{{ __('ui.signup_unavailable') }}</p>
        <nav class="auth-links" aria-label="{{ __('ui.account') }}">
            <a class="button-secondary" href="{{ route('home') }}">{{ __('ui.back_to_home') }}</a>
            <a class="button-secondary" href="{{ route('login') }}">{{ __('ui.sign_in') }}</a>
        </nav>
    </div>
</section>
@endsection
