@extends('layouts.app')
@section('title', __('ui.blog_posts').' | Atlantic Oil')
@section('content')
<div class="crud-container">
    <header class="crud-page-header"><div><h1>{{ __('ui.blog_posts') }}</h1><p>{{ __('ui.blog_manage') }}</p></div>@if(auth()->check() && auth()->user()->can('content.manage'))<a class="button" href="{{ route('blog.create') }}"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('ui.write_post') }}</a>@endif</header>
    @if(session('success'))<div class="crud-alert crud-alert--success" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="crud-alert crud-alert--error" role="alert">{{ session('error') }}</div>@endif
    <div class="crud-card"><div class="crud-table-wrap"><table class="crud-table"><thead><tr><th>{{ __('ui.title') }}</th><th>{{ __('ui.content_preview') }}</th><th>{{ __('ui.actions') }}</th></tr></thead><tbody>
    @forelse($posts as $post)
        <tr><td class="crud-table__primary">{{ $post['title'] }}</td><td class="crud-table__muted">{{ Str::limit($post['content'], 100) }}</td><td><div class="crud-actions"><a class="action-link" href="{{ route('blog.show', $post['id']) }}">{{ __('ui.view') }}</a>@if(auth()->check() && auth()->user()->can('content.manage'))<a class="action-link" href="{{ route('blog.edit', $post['id']) }}">{{ __('ui.edit') }}</a><form action="{{ route('blog.destroy', $post['id']) }}" method="POST" onsubmit="return confirm(@js(__('ui.post_deleted')))">@csrf @method('DELETE')<button class="action-button action-button--danger" type="submit">{{ __('ui.delete') }}</button></form>@endif</div></td></tr>
    @empty
        <tr><td colspan="3"><div class="crud-empty"><h2>{{ __('ui.no_posts') }}</h2><p>{{ __('ui.publish_first_article') }}</p>@if(auth()->check() && auth()->user()->can('content.manage'))<a class="button" href="{{ route('blog.create') }}">{{ __('ui.write_first_post') }}</a>@endif</div></td></tr>
    @endforelse
    </tbody></table></div></div>
</div>
@endsection
