<footer class="site-footer">
    <div class="footer-container">
        <section class="footer-section">
            <a href="{{ route('home') }}" class="public-brand" aria-label="Atlantic Oil & Lubricants">
                <img class="public-brand__logo" src="{{ asset('images/logo.webp') }}" alt="Atlantic Oil & Lubricants">
            </a>
            <p>{{ __('ui.footer_description') }}</p>
        </section>
        <nav class="footer-section" aria-label="{{ __('ui.quick_links') }}">
            <h3>{{ __('ui.quick_links') }}</h3>
            <ul>
                <li><a href="{{ route('home') }}">{{ __('ui.home') }}</a></li>
                <li><a href="{{ route('about') }}">{{ __('ui.about_us') }}</a></li>
                <li><a href="{{ route('services.index') }}">{{ __('ui.services') }}</a></li>
                <li><a href="{{ route('products.index') }}">{{ __('ui.products') }}</a></li>
                <li><a href="{{ route('blog.index') }}">{{ __('ui.insights') }}</a></li>
                <li><a href="{{ route('contact') }}">{{ __('ui.contact') }}</a></li>
            </ul>
        </nav>
        <section class="footer-section">
            <h3>{{ __('ui.get_in_touch') }}</h3>
            <p dir="ltr">+93 706 429 910</p>
            <p dir="ltr"><a href="mailto:hafizahmadshirzad@gmail.com">hafizahmadshirzad@gmail.com</a></p>
            <p>{{ __('public.kandahar_afghanistan') }}</p>
        </section>
    </div>
    <div class="footer-bottom">© {{ now()->year }} ATLANTIC OIL &amp; LUBRICANTS · {{ __('ui.all_rights_reserved') }}</div>
</footer>
