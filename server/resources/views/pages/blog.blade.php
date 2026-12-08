@extends('layouts.app')

@section('title', __('public.blog_title'))
@section('content')
    <section class="site-hero site-hero--image"
        style="background-image:linear-gradient(110deg,rgba(10,29,50,.92),rgba(16,42,67,.72)),url('{{ asset('images/Blog-bg.webp') }}')"
        >
        <p class="eyebrow">{{ __('public.blog_eyebrow') }}</p>
        <h1>{{ __('public.blog_heading') }}</h1>
        <p>{{ __('public.blog_intro') }}</p>
    </section>
    <section class="page-content">
        <div class="section-heading">
            <p class="eyebrow">{{ __('public.learn_with_us') }}</p>
            <h2>{{ __('public.latest_articles') }}</h2>
        </div>
        <div class="card-grid">
            <article class="content-card article-card"><img src="{{ asset('images/blog1.webp') }}"
                    alt="{{ __('public.article_alt_one') }}" loading="lazy">
                <div class="content-card__body">
                    <h3>{{ __('public.article_one_title') }}</h3>
                    <p>{{ __('public.article_one_copy') }}</p><a
                        href="{{ route('blog.index') }}">{{ __('public.read_more') }} <i class="fas fa-arrow-left"
                            aria-hidden="true"></i></a>
                </div>
            </article>
            <article class="content-card article-card"><img src="{{ asset('images/blog2.webp') }}"
                    alt="{{ __('public.article_alt_two') }}" loading="lazy">
                <div class="content-card__body">
                    <h3>{{ __('public.article_two_title') }}</h3>
                    <p>{{ __('public.article_two_copy') }}</p><a href="{{ route('blog.index') }}">{{ __('public.read_more') }} <i class="fas fa-arrow-left" aria-hidden="true"></i></a>
                </div>
            </article>
            <article class="content-card article-card"><img src="{{ asset('images/blog3.webp') }}" alt="{{ __('public.article_alt_three') }}"
                    loading="lazy">
                <div class="content-card__body">
                    <h3>{{ __('public.article_three_title') }}</h3>
                    <p>{{ __('public.article_three_copy') }}</p><a
                        href="{{ route('blog.index') }}">{{ __('public.read_more') }} <i class="fas fa-arrow-left"
                            aria-hidden="true"></i></a>
                </div>
            </article>
        </div>
    </section>
@endsection
