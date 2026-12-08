@extends('layouts.app')
@section('title', $service['title'].' | Atlantic Oil')
@section('content')
<div class="crud-container"><article class="crud-card crud-detail-card"><p class="eyebrow" style="color:var(--blue-700)">{{ __('ui.service_number', ['number' => $service['id']]) }}</p><h1>{{ $service['title'] }}</h1><p class="crud-content">{{ $service['description'] }}</p>
    <div class="form-actions"><a class="button-secondary" href="{{ route('services.index') }}">{{ __('ui.back_services') }}</a>@if(auth()->check() && auth()->user()->can('content.manage'))<a class="button" href="{{ route('services.edit', $service['id']) }}">{{ __('ui.edit_service_action') }}</a>@endif</div>
</article></div>
@endsection
