@extends('layouts.app')
@section('title', __('ui.services').' | Atlantic Oil')
@section('content')
<div class="crud-container">
    <header class="crud-page-header"><div><h1>{{ __('ui.services') }}</h1><p>{{ __('ui.services_manage') }}</p></div>@if(auth()->check() && auth()->user()->can('content.manage'))<a class="button" href="{{ route('services.create') }}"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('ui.add_service') }}</a>@endif</header>
    @if(session('success'))<div class="crud-alert crud-alert--success" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="crud-alert crud-alert--error" role="alert">{{ session('error') }}</div>@endif
    <div class="crud-card"><div class="crud-table-wrap"><table class="crud-table"><thead><tr><th>{{ __('ui.title') }}</th><th>{{ __('ui.description') }}</th><th>{{ __('ui.actions') }}</th></tr></thead><tbody>
    @forelse($services as $service)
        <tr><td class="crud-table__primary">{{ $service['title'] }}</td><td class="crud-table__muted">{{ Str::limit($service['description'], 100) }}</td><td><div class="crud-actions"><a class="action-link" href="{{ route('services.show', $service['id']) }}">{{ __('ui.view') }}</a>@if(auth()->check() && auth()->user()->can('content.manage'))<a class="action-link" href="{{ route('services.edit', $service['id']) }}">{{ __('ui.edit') }}</a><form action="{{ route('services.destroy', $service['id']) }}" method="POST" onsubmit="return confirm(@js(__('ui.service_deleted')))">@csrf @method('DELETE')<button class="action-button action-button--danger" type="submit">{{ __('ui.delete') }}</button></form>@endif</div></td></tr>
    @empty
        <tr><td colspan="3"><div class="crud-empty"><h2>{{ __('ui.no_services') }}</h2><p>{{ __('ui.add_first_service') }}</p>@if(auth()->check() && auth()->user()->can('content.manage'))<a class="button" href="{{ route('services.create') }}">{{ __('ui.add_service') }}</a>@endif</div></td></tr>
    @endforelse
    </tbody></table></div></div>
</div>
@endsection
