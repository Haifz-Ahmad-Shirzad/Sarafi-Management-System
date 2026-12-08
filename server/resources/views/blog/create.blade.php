@extends('layouts.app')
@section('title', __('ui.write_post').' | Atlantic Oil')
@section('content')
<div class="crud-container"><div class="crud-card crud-form-card"><h1>{{ __('ui.write_post') }}</h1><p>{{ __('ui.share_article') }}</p>
    @if($errors->any())<div class="crud-alert crud-alert--error" role="alert"><strong>{{ __('ui.review_fields') }}</strong></div>@endif
    <form class="crud-form" action="{{ route('blog.store') }}" method="POST">@csrf
        <div class="form-field"><label for="title">{{ __('ui.title') }}</label><input id="title" name="title" value="{{ old('title') }}" required maxlength="255" @if($errors->has('title')) aria-invalid="true" @endif>@error('title')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div class="form-field"><label for="content">{{ __('ui.content') }}</label><textarea id="content" name="content" required @if($errors->has('content')) aria-invalid="true" @endif>{{ old('content') }}</textarea>@error('content')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div class="form-actions"><a class="button-secondary" href="{{ route('blog.index') }}">{{ __('ui.cancel') }}</a><button class="button" type="submit">{{ __('ui.publish_post') }}</button></div>
    </form>
</div></div>
@endsection
