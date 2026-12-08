@extends('layouts.app')
@section('title', __('ui.add_service').' | Atlantic Oil')
@section('content')
<div class="crud-container"><div class="crud-card crud-form-card"><h1>{{ __('ui.add_service') }}</h1><p>{{ __('ui.add_service_description') }}</p>
    @if($errors->any())<div class="crud-alert crud-alert--error" role="alert"><strong>{{ __('ui.review_fields') }}</strong></div>@endif
    <form class="crud-form" action="{{ route('services.store') }}" method="POST">@csrf
        <div class="form-field"><label for="title">{{ __('ui.title') }}</label><input id="title" name="title" value="{{ old('title') }}" required maxlength="255" @if($errors->has('title')) aria-invalid="true" @endif>@error('title')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div class="form-field"><label for="description">{{ __('ui.description') }}</label><textarea id="description" name="description" required @if($errors->has('description')) aria-invalid="true" @endif>{{ old('description') }}</textarea>@error('description')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div class="form-actions"><a class="button-secondary" href="{{ route('services.index') }}">{{ __('ui.cancel') }}</a><button class="button" type="submit">{{ __('ui.save_service') }}</button></div>
    </form>
</div></div>
@endsection
