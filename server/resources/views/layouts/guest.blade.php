<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'fa' ? 'fa-AF' : (app()->getLocale() === 'ps' ? 'ps-AF' : 'en') }}" dir="{{ in_array(app()->getLocale(), ['ps', 'fa'], true) ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ __('ui.management_title') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="auth-page">
        <main class="auth-shell">
            <section class="auth-story">
                <a href="{{ route('home') }}" class="public-brand auth-story__brand">
                    <span class="workspace-brand__mark">A</span><span><strong>ATLANTIC</strong><small>{{ __('ui.public_brand_descriptor') }}</small></span>
                </a>
                <div class="auth-story__content">
                    <span class="auth-story__eyebrow">{{ __('ui.auth_eyebrow') }}</span>
                    <h1>{{ __('ui.auth_title_first') }}<br><span>{{ __('ui.auth_title_second') }}</span></h1>
                    <p>{{ __('ui.auth_description') }}</p>
                    <div class="auth-story__trust"><span class="auth-story__trust-icon">✓</span> {{ __('ui.auth_trust') }}</div>
                </div>
                <div class="auth-story__footer">ATLANTIC · {{ __('ui.management_brand_descriptor') }} <span>·</span> {{ __('ui.brand_tagline') }}</div>
            </section>
            <section class="auth-form-side">
                @include('partials.language-switcher')
                <div class="auth-form-card">
                    <a href="{{ route('home') }}" class="auth-form-card__mobile-brand"><span class="workspace-brand__mark">A</span><strong>ATLANTIC</strong><small>{{ __('ui.public_brand_descriptor') }}</small></a>
                    {{ $slot }}
                </div>
                <p class="auth-form-side__footer">{{ __('ui.protected_workspace') }}</p>
            </section>
        </main>
    </body>
</html>
