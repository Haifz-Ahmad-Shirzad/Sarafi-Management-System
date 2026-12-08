@extends('layouts.app')

@section('title', __('public.about_title'))
@section('meta-description', __('public.about_meta'))
@section('content')
<section class="site-hero site-hero--image" style="background-image:linear-gradient(110deg,rgba(10,29,50,.92),rgba(16,42,67,.72)),url('{{ asset('images/Atlantic-bg.webp') }}')">
    <p class="eyebrow">Atlantic Oil & Lubricants</p><h1>{{ __('public.about_heading') }}</h1><p>{{ __('public.about_intro') }}</p>
</section>
<div class="about-content">
    <section class="about-panel"><h2>{{ __('public.company') }}</h2>
        <p>{{ __('public.company_paragraph_one') }}</p>
        <p>{{ __('public.company_paragraph_two') }}</p>
    </section>
    <div class="about-grid">
        <article class="info-card"><i class="fas fa-industry" aria-hidden="true"></i><h3>{{ __('public.production_supply') }}</h3><p>{{ __('public.production_copy') }}</p></article>
        <article class="info-card"><i class="fas fa-flask" aria-hidden="true"></i><h3>{{ __('public.quality_assurance') }}</h3><p>{{ __('public.quality_assurance_copy') }}</p></article>
        <article class="info-card"><i class="fas fa-globe" aria-hidden="true"></i><h3>{{ __('public.wide_reach') }}</h3><p>{{ __('public.wide_reach_copy') }}</p></article>
    </div>
    <section class="about-panel about-panel--dark"><h2>{{ __('public.our_mission') }}</h2><p>{{ __('public.mission_copy') }}</p></section>
    <section class="about-panel"><h2>{{ __('public.our_vision') }}</h2><p>{{ __('public.our_vision_long') }}</p></section>
    <section class="about-panel"><h2>{{ __('public.our_values') }}</h2><div class="values-grid">
        <article class="value-card"><h3>{{ __('public.innovation') }}</h3><p>{{ __('public.innovation_copy') }}</p></article>
        <article class="value-card"><h3>{{ __('public.quality') }}</h3><p>{{ __('public.quality_copy') }}</p></article>
        <article class="value-card"><h3>{{ __('public.sustainability') }}</h3><p>{{ __('public.sustainability_copy') }}</p></article>
    </div></section>
    <section class="about-panel"><h2>{{ __('public.founder') }}</h2><p>{{ __('public.founder_copy_one') }}</p><p>{{ __('public.founder_copy_two') }}</p></section>
</div>
@endsection
