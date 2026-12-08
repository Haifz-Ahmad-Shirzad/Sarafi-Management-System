@extends('layouts.app')

@section('title', __('public.services_title'))
@section('content')
<section class="site-hero site-hero--image" style="background-image:linear-gradient(110deg,rgba(10,29,50,.92),rgba(16,42,67,.76)),url('{{ asset('images/Atlantic-bg.webp') }}')">
    <p class="eyebrow">{{ __('public.services_eyebrow') }}</p><h1>{{ __('public.services_heading') }}</h1><p>{{ __('public.services_intro') }}</p>
</section>
<section class="page-content">
    <div class="section-heading"><p class="eyebrow">{{ __('public.services_range') }}</p><h2>{{ __('public.services_heading_two') }}</h2></div>
    <div class="card-grid">
        <article class="info-card"><i class="fas fa-industry" aria-hidden="true"></i><h3>{{ __('public.industrial_lubricants') }}</h3><p>{{ __('public.industrial_copy') }}</p></article>
        <article class="info-card"><i class="fas fa-car" aria-hidden="true"></i><h3>{{ __('public.automotive_lubricants') }}</h3><p>{{ __('public.automotive_copy') }}</p></article>
        <article class="info-card"><i class="fas fa-screwdriver-wrench" aria-hidden="true"></i><h3>{{ __('public.technical_support') }}</h3><p>{{ __('public.technical_copy') }}</p></article>
        <article class="info-card"><i class="fas fa-truck" aria-hidden="true"></i><h3>{{ __('public.production_supply') }}</h3><p>{{ __('public.production_supply_copy') }}</p></article>
    </div>
    <div class="form-actions" style="justify-content:center;margin-top:2rem"><a class="button" href="{{ route('services.index') }}">{{ __('public.view_services') }}</a></div>
</section>
@endsection
