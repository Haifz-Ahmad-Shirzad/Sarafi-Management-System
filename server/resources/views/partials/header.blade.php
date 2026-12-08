<header class="site-header">
    <div class="site-header__inner">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ __('ui.home') }}"><img src="{{ asset('images/logo.webp') }}" alt="{{ __('ui.logo_alt') }}"></a>
        <input class="menu-toggle" type="checkbox" id="menu-toggle" aria-label="{{ __('ui.toggle_navigation') }}">
        <label class="menu-icon" for="menu-toggle" aria-hidden="true"><span></span><span></span><span></span></label>
        <nav class="header-menu" aria-label="{{ __('ui.public_navigation') }}">
            <ul class="nav-links">
                <li><a class="{{ request()->routeIs('home*') ? 'is-active' : '' }}" href="{{ route('home') }}"><i class="fas fa-house" aria-hidden="true"></i>{{ __('ui.home') }}</a></li>
                <li><a class="{{ request()->routeIs('about') ? 'is-active' : '' }}" href="{{ route('about') }}"><i class="fas fa-circle-info" aria-hidden="true"></i>{{ __('ui.about') }}</a></li>
                <li><a class="{{ request()->routeIs('services.*') ? 'is-active' : '' }}" href="{{ route('services.index') }}"><i class="fas fa-gears" aria-hidden="true"></i>{{ __('ui.services') }}</a></li>
                <li><a class="{{ request()->routeIs('products.*') ? 'is-active' : '' }}" href="{{ route('products.index') }}"><i class="fas fa-box" aria-hidden="true"></i>{{ __('ui.products') }}</a></li>
                <li><a class="{{ request()->routeIs('blog.*') ? 'is-active' : '' }}" href="{{ route('blog.index') }}"><i class="fas fa-newspaper" aria-hidden="true"></i>{{ __('ui.insights') }}</a></li>
                <li><a class="{{ request()->routeIs('contact') ? 'is-active' : '' }}" href="{{ route('contact') }}"><i class="fas fa-envelope" aria-hidden="true"></i>{{ __('ui.contact') }}</a></li>
                <li class="nav-auth"><a href="{{ route('login') }}">{{ __('ui.staff_sign_in') }}</a></li>
            </ul>
        </nav>
    </div>
</header>
