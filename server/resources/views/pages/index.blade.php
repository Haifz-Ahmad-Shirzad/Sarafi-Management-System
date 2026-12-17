@extends('layouts.app')

@section('title', __('public.home_title'))
@section('meta-description', __('public.home_description'))
@section('body-class', 'home-page')

@section('content')
<section class="hero"><div class="hero__inner">
    <div class="hero__copy"><p class="eyebrow">Atlantic Oil & Lubricants</p>
        <h1>{{ __('public.home_heading') }}</h1>
        <p>{{ __('public.home_intro') }}</p>
        <div class="hero__actions"><a class="hero-btn" href="{{ route('products.index') }}">{{ __('public.view_products') }} <span aria-hidden="true">→</span></a><a class="button-secondary" href="{{ route('contact') }}">{{ __('public.contact_action') }}</a></div>
    </div>
    <div class="hero__media"><img src="{{ asset('images/products-all.webp') }}" alt="{{ __('public.home_image_alt') }}"></div>
</div></section>

<section class="section section--soft"><div class="container">
    <div class="section-heading"><p class="eyebrow">{{ __('public.why_atlantic') }}</p><h2>{{ __('public.quality_heading') }}</h2><p>{{ __('public.quality_intro') }}</p></div>
    <div class="features-grid">
        @foreach (__('public.home_features') as $feature)
            <article class="feature-card">
                <span class="home-feature-mark" aria-hidden="true"><x-atlantic-icon :name="['shield', 'adjust', 'leaf', 'check'][$loop->index] ?? 'check'"/></span>
                <h3>{{ $feature['title'] }}</h3>
                <p>{{ $feature['copy'] }}</p>
            </article>
        @endforeach
    </div>
</div></section>

<section class="demo"><div class="demo-info"><p class="eyebrow">{{ __('public.in_action') }}</p><h2>{{ __('public.video_heading') }}</h2><p>{{ __('public.video_intro') }}</p><a class="button-secondary" href="{{ route('services.index') }}">{{ __('public.our_services') }}</a></div>
    <div class="video-wrapper"><iframe src="https://www.youtube.com/embed/9xmuqQjRMEg" title="{{ __('public.video_heading') }}" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div>
</section>

<section class="section section--soft"><div class="container"><div class="section-heading"><p class="eyebrow">{{ __('public.testimonials') }}</p><h2>{{ __('public.trust_service') }}</h2></div>
    <div class="testimonials-container">
        @foreach (__('public.home_testimonials') as $testimonial)
            <article class="testimonial-card">
                <img class="avatar" src="{{ asset('images/' . $testimonial['image']) }}" alt="{{ $testimonial['name'] }}" loading="lazy">
                <p>“{{ $testimonial['quote'] }}”</p>
                <h4>{{ $testimonial['name'] }}</h4>
                <span>{{ $testimonial['role'] }}</span>
                <div class="feedback" aria-hidden="true">★★★★★</div>
            </article>
        @endforeach
    </div>
</div></section>

<section class="faq"><h2 class="faq-title">{{ __('public.faq') }}</h2><div class="container faq-list">
    @foreach (__('public.home_faqs') as $faq)
            <details class="faq-item">
                <summary>{{ $faq['question'] }}</summary>
                <div class="faq-item__answer"><p>{{ $faq['answer'] }}</p></div>
            </details>
    @endforeach
</div></section>
@endsection
