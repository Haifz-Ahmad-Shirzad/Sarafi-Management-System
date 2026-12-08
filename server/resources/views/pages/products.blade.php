@extends('layouts.app')

@section('title', __('public.products_title'))
@section('content')
<section class="site-hero site-hero--image" style="background-image:linear-gradient(110deg,rgba(10,29,50,.91),rgba(16,42,67,.66)),url('{{ asset('images/products-all.webp') }}')">
    <p class="eyebrow">{{ __('public.atlantic_products') }}</p><h1>{{ __('public.products_heading') }}</h1><p>{{ __('public.products_intro') }}</p>
</section>
<section class="page-content">
    <div class="section-heading"><p class="eyebrow">{{ __('public.product_families') }}</p><h2>{{ __('public.protection_performance') }}</h2></div>
    <div class="card-grid">
        <article class="content-card product-family"><img src="{{ asset('images/white5.png') }}" alt="{{ __('public.engine_oil') }}" loading="lazy"><div class="product-family__body"><h3>{{ __('public.engine_oil') }}</h3><p>{{ __('public.engine_oil_copy') }}</p></div></article>
        <article class="content-card product-family"><img src="{{ asset('images/x5.png') }}" alt="{{ __('public.motorcycle_oil') }}" loading="lazy"><div class="product-family__body"><h3>{{ __('public.motorcycle_oil') }}</h3><p>{{ __('public.motorcycle_oil_copy') }}</p></div></article>
        <article class="content-card product-family"><img src="{{ asset('images/grease.webp') }}" alt="{{ __('public.grease_industrial') }}" loading="lazy"><div class="product-family__body"><h3>{{ __('public.grease_industrial') }}</h3><p>{{ __('public.grease_copy') }}</p></div></article>
        <article class="content-card product-family"><img src="{{ asset('images/brakeoil250ml.webp') }}" alt="{{ __('public.brake_fluid') }}" loading="lazy"><div class="product-family__body"><h3>{{ __('public.brake_fluid') }}</h3><p>{{ __('public.brake_copy') }}</p></div></article>
    </div>
    <div class="form-actions" style="justify-content:center;margin-top:2rem"><a class="button" href="{{ route('products.index') }}">{{ __('public.view_products_list') }}</a></div>
</section>
@endsection
