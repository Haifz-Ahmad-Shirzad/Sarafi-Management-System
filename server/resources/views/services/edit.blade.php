@extends('layouts.app')
@section('title', __('ui.edit_service').' | Atlantic Oil')
@section('content')
<div class="crud-container"><div class="crud-card crud-form-card"><h1>{{ __('ui.edit_service') }}</h1><p>{{ __('ui.update_service_details') }}</p>
    @if($errors->any())<div class="crud-alert crud-alert--error" role="alert"><strong>{{ __('ui.review_fields') }}</strong></div>@endif
    <form class="crud-form" action="{{ route('services.update', $service['id']) }}" method="POST">@csrf @method('PUT')
        <div class="form-field"><label for="title">{{ __('ui.title') }}</label><input id="title" name="title" value="{{ old('title', $service['title']) }}" required maxlength="255" @if($errors->has('title')) aria-invalid="true" @endif>@error('title')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div class="form-field"><label for="description">{{ __('ui.description') }}</label><textarea id="description" name="description" required @if($errors->has('description')) aria-invalid="true" @endif>{{ old('description', $service['description']) }}</textarea>@error('description')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div class="form-actions"><a class="button-secondary" href="{{ route('services.index') }}">{{ __('ui.cancel') }}</a><button class="button" type="submit">{{ __('ui.save_service_changes') }}</button></div>
    </form>
</div></div>
@endsection
