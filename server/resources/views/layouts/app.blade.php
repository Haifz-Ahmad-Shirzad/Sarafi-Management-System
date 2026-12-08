<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'fa' ? 'fa-AF' : (app()->getLocale() === 'ps' ? 'ps-AF' : 'en') }}" dir="{{ in_array(app()->getLocale(), ['ps', 'fa'], true) ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', __('ui.management_title'))</title>
        <meta name="description" content="@yield('meta-description', __('ui.management_meta_description'))">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="@yield('body-class', 'font-sans antialiased')">
        @if(auth()->check() && auth()->user()->roles()->exists())
        <div class="workspace-shell">
            @include('layouts.navigation')
            <div class="workspace-frame">
                <header class="workspace-page-head">
                    <div class="workspace-page-head__title">
                        @isset($header){{ $header }}@endisset
                    </div>
                    <div class="workspace-page-head__meta">
                        @include('partials.language-switcher')
                        <span class="workspace-live-dot"></span>
                        <span>{{ __('ui.workspace') }}</span>
                        <span class="workspace-page-head__divider"></span>
                        <time datetime="{{ now()->toDateString() }}">{{ now()->locale(app()->getLocale())->translatedFormat('D, M j, Y') }}</time>
                    </div>
                </header>
                <main class="workspace-main" dir="{{ in_array(app()->getLocale(), ['ps', 'fa'], true) ? 'rtl' : 'ltr' }}">
                    {{ $slot ?? '' }}
                    @yield('content')
                </main>
                <footer class="workspace-footer"><span>ATLANTIC · {{ __('ui.management_brand_descriptor') }}</span><span>{{ __('ui.secure_business_operations') }}</span></footer>
            </div>
        </div>
        @else
            @include('layouts.navigation')
            <main class="site-main" dir="{{ in_array(app()->getLocale(), ['ps', 'fa'], true) ? 'rtl' : 'ltr' }}">
                {{ $slot ?? '' }}
                @yield('content')
            </main>
            @include('partials.footer')
        @endif
    </body>
</html>
