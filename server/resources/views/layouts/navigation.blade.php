@if(auth()->check() && auth()->user()->roles()->exists())
    <aside class="workspace-sidebar">
        <a href="{{ route('dashboard') }}" class="workspace-brand">
            <span class="workspace-brand__mark">A</span>
            <span><strong>ATLANTIC</strong><small>{{ __('ui.management_brand_descriptor') }}</small></span>
        </a>

        <div class="workspace-sidebar__label">{{ __('ui.workspace') }}</div>
        <nav class="workspace-nav" aria-label="{{ __('ui.workspace') }}">
            <a href="{{ route('dashboard') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('dashboard')])>
                <span class="workspace-nav__icon"><x-atlantic-icon name="grid"/></span><span>{{ __('ui.overview') }}</span>
            </a>
            @if (Auth::user()->can('imports.view'))
                <a href="{{ route('business.imports.index') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('business.imports.*')])><span class="workspace-nav__icon"><x-atlantic-icon name="arrow-in"/></span><span>Imports</span></a>
                <a href="{{ route('business.shipments.index') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('business.shipments.*')])><span class="workspace-nav__icon"><x-atlantic-icon name="truck"/></span><span>Shipments</span></a>
                <a href="{{ route('business.receipts.index') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('business.receipts.*')])><span class="workspace-nav__icon"><x-atlantic-icon name="arrow-in"/></span><span>Goods receipts</span></a>
                <a href="{{ route('business.landed-costs.index') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('business.landed-costs.*')])><span class="workspace-nav__icon"><x-atlantic-icon name="money"/></span><span>Landed costs</span></a>
                <a href="{{ route('business.suppliers.index') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('business.suppliers.*')])><span class="workspace-nav__icon"><x-atlantic-icon name="users"/></span><span>Suppliers</span></a>
            @endif
            @if (Auth::user()->can('sales.view'))
                <a href="{{ route('business.sales.index') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('business.sales.*', 'business.stripe.*')])><span class="workspace-nav__icon"><x-atlantic-icon name="receipt"/></span><span>Sales</span></a>
            @endif
            @if (Auth::user()->can('sales.manage'))
                <a href="{{ route('business.returns.sales.index') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('business.returns.sales.*')])><span class="workspace-nav__icon"><x-atlantic-icon name="return"/></span><span>Sales returns</span></a>
            @endif
            @if (Auth::user()->can('purchasing.manage'))
                <a href="{{ route('business.returns.purchases.index') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('business.returns.purchases.*')])><span class="workspace-nav__icon"><x-atlantic-icon name="return"/></span><span>Purchase returns</span></a>
            @endif
            @if (Auth::user()->can('catalog.manage'))
                <a href="{{ route('business.catalog.index', ['entity' => 'categories']) }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('business.catalog.*')])><span class="workspace-nav__icon"><x-atlantic-icon name="box"/></span><span>Catalog setup</span></a>
            @endif
            @if (Auth::user()->can('inventory.view'))
                <a href="{{ route('business.inventory.index') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('business.inventory.*')])><span class="workspace-nav__icon"><x-atlantic-icon name="box"/></span><span>Inventory</span></a>
            @endif
            @if (Auth::user()->can('inventory.manage'))
                <a href="{{ route('business.adjustments.index') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('business.adjustments.*')])><span class="workspace-nav__icon"><x-atlantic-icon name="adjust"/></span><span>Stock adjustments</span></a>
            @endif
            @if (Auth::user()->can('finance.view'))
                <a href="{{ route('business.payments.index') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('business.payments.*')])><span class="workspace-nav__icon"><x-atlantic-icon name="money"/></span><span>Payments</span></a>
                <a href="{{ route('business.expenses.index') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('business.expenses.*')])><span class="workspace-nav__icon"><x-atlantic-icon name="money"/></span><span>Expenses</span></a>
            @endif
            @if (Auth::user()->can('customers.view'))
                <a href="{{ route('customers.index') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('customers.*')])>
                    <span class="workspace-nav__icon"><x-atlantic-icon name="users"/></span><span>{{ __('ui.customers') }}</span>
                </a>
            @endif
            @if (Auth::user()->can('reports.view'))
                <a href="{{ route('reports.index') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('reports.*')])>
                    <span class="workspace-nav__icon"><x-atlantic-icon name="receipt"/></span><span>{{ __('ui.reports') }}</span>
                </a>
                <a href="{{ route('business.reports.index', ['type' => 'sales']) }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('business.reports.*')])><span class="workspace-nav__icon"><x-atlantic-icon name="receipt"/></span><span>Atlantic reports</span></a>
            @endif

            @if (Auth::user()->can('users.manage') || Auth::user()->can('content.manage') || Auth::user()->can('catalog.view'))
                <div class="workspace-sidebar__label workspace-sidebar__label--spaced">{{ __('ui.administration') }}</div>
            @endif
            @if (Auth::user()->can('users.manage'))
                <a href="{{ route('users.index') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('users.*')])>
                <span class="workspace-nav__icon"><x-atlantic-icon name="users"/></span><span>{{ __('ui.team_access') }}</span>
                </a>
            @endif
            @if (Auth::user()->can('content.manage') || Auth::user()->can('catalog.view'))
                <a href="{{ route('products.index') }}" @class(['workspace-nav__link', 'is-active' => request()->routeIs('products.*', 'services.*', 'blog.*')])>
                <span class="workspace-nav__icon"><x-atlantic-icon name="web"/></span><span>{{ __('ui.website_content') }}</span>
                </a>
            @endif
        </nav>

        <div class="workspace-sidebar__bottom">
            <a class="workspace-nav__link" href="{{ route('home') }}"><span class="workspace-nav__icon"><x-atlantic-icon name="external"/></span><span>{{ __('ui.visit_public_site') }}</span></a>
            <div class="workspace-user">
                <span class="workspace-user__avatar">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                <span class="workspace-user__details"><strong>{{ Auth::user()->name }}</strong><small>{{ Auth::user()->roles->isEmpty() ? __('ui.team_member') : __('ui.role_' . Auth::user()->roles->first()->slug) }}</small></span>
                <a class="workspace-user__profile" href="{{ route('profile.edit') }}" aria-label="{{ __('ui.edit_profile') }}">•••</a>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="workspace-signout" type="submit">↪ <span>{{ __('ui.sign_out') }}</span></button>
            </form>
        </div>
    </aside>

    <div class="workspace-mobilebar">
        <a href="{{ route('dashboard') }}" class="workspace-brand">
            <span class="workspace-brand__mark">A</span><span><strong>ATLANTIC</strong><small>{{ __('ui.management_brand_descriptor') }}</small></span>
        </a>
        <button class="workspace-menu-toggle" type="button" aria-label="{{ __('ui.toggle_navigation') }}" aria-expanded="false" aria-controls="workspace-mobile-nav">
            <span></span><span></span><span></span>
        </button>
    </div>
    <div class="workspace-mobile-menu" id="workspace-mobile-nav">
        <a href="{{ route('dashboard') }}">{{ __('ui.overview') }}</a>
        @if (Auth::user()->can('imports.view'))<a href="{{ route('business.imports.index') }}">Imports</a><a href="{{ route('business.shipments.index') }}">Shipments</a><a href="{{ route('business.receipts.index') }}">Goods receipts</a><a href="{{ route('business.landed-costs.index') }}">Landed costs</a>@endif
        @if (Auth::user()->can('imports.manage'))<a href="{{ route('business.suppliers.index') }}">Suppliers</a>@endif
        @if (Auth::user()->can('sales.view'))<a href="{{ route('business.sales.index') }}">Sales</a>@endif
        @if (Auth::user()->can('sales.manage'))<a href="{{ route('business.returns.sales.index') }}">Sales returns</a>@endif
        @if (Auth::user()->can('purchasing.manage'))<a href="{{ route('business.returns.purchases.index') }}">Purchase returns</a>@endif
        @if (Auth::user()->can('catalog.manage'))<a href="{{ route('business.catalog.index', ['entity' => 'categories']) }}">Catalog setup</a>@endif
        @if (Auth::user()->can('inventory.view'))<a href="{{ route('business.inventory.index') }}">Inventory</a>@endif
        @if (Auth::user()->can('inventory.manage'))<a href="{{ route('business.adjustments.index') }}">Stock adjustments</a>@endif
        @if (Auth::user()->can('finance.view'))<a href="{{ route('business.payments.index') }}">Payments</a><a href="{{ route('business.expenses.index') }}">Expenses</a>@endif
        @if (Auth::user()->can('customers.view'))<a href="{{ route('customers.index') }}">{{ __('ui.customers') }}</a>@endif
        @if (Auth::user()->can('reports.view'))<a href="{{ route('reports.index') }}">{{ __('ui.reports') }}</a>@endif
        @if (Auth::user()->can('reports.view'))<a href="{{ route('business.reports.index', ['type' => 'sales']) }}">Atlantic reports</a>@endif
        @if (Auth::user()->can('users.manage'))<a href="{{ route('users.index') }}">{{ __('ui.team_access') }}</a>@endif
        @if (Auth::user()->can('content.manage') || Auth::user()->can('catalog.view'))<a href="{{ route('products.index') }}">{{ __('ui.website_content') }}</a>@endif
        <a href="{{ route('profile.edit') }}">{{ __('ui.my_profile') }}</a>
        @include('partials.language-switcher')
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">{{ __('ui.sign_out') }}</button></form>
    </div>
@else
    <header class="site-header">
        <div class="site-header__inner">
            <a href="{{ route('home') }}" class="public-brand" aria-label="Atlantic Oil & Lubricants">
                <img class="public-brand__logo" src="{{ asset('images/logo.webp') }}" alt="Atlantic Oil & Lubricants">
            </a>
            <button class="public-menu-toggle" type="button" aria-label="{{ __('ui.toggle_navigation') }}" aria-expanded="false"><span></span><span></span><span></span></button>
            <nav class="public-nav" aria-label="{{ __('ui.public_navigation') }}">
                <a href="{{ route('home') }}" @class(['is-active' => request()->routeIs('home')])>{{ __('ui.home') }}</a>
                <a href="{{ route('about') }}" @class(['is-active' => request()->routeIs('about')])>{{ __('ui.about') }}</a>
                <a href="{{ route('services.index') }}">{{ __('ui.services') }}</a>
                <a href="{{ route('products.index') }}">{{ __('ui.products') }}</a>
                <a href="{{ route('blog.index') }}">{{ __('ui.insights') }}</a>
                <a href="{{ route('contact') }}">{{ __('ui.contact') }}</a>
                @include('partials.language-switcher')
                @guest<a class="public-nav__login" href="{{ route('login') }}">{{ __('ui.staff_sign_in') }} <span aria-hidden="true">→</span></a>@else<form method="POST" action="{{ route('logout') }}">@csrf<button class="public-nav__login" type="submit">{{ __('ui.sign_out') }}</button></form>@endguest
            </nav>
        </div>
    </header>
@endif
