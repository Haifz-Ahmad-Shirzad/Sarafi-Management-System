@extends('layouts.app')
@section('title', $post['title'].' | Atlantic Oil')
@section('content')
<div class="crud-container"><article class="crud-card crud-detail-card"><p class="eyebrow" style="color:var(--blue-700)">{{ __('ui.article_number', ['number' => $post['id']]) }}</p><h1>{{ $post['title'] }}</h1><div class="crud-content">{{ $post['content'] }}</div>
    <div class="form-actions"><a class="button-secondary" href="{{ route('blog.index') }}">{{ __('ui.back_posts') }}</a>@if(auth()->check() && auth()->user()->can('content.manage'))<a class="button" href="{{ route('blog.edit', $post['id']) }}">{{ __('ui.edit_post_action') }}</a>@endif</div>
</article></div>
@endsection
