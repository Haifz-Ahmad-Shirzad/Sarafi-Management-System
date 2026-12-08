@extends('layouts.app')
@section('title', __('ui.edit_post').' | Atlantic Oil')
@section('content')
<div class="crud-container"><div class="crud-card crud-form-card"><h1>{{ __('ui.edit_post') }}</h1><p>{{ __('ui.update_post') }}</p>
    @if($errors->any())<div class="crud-alert crud-alert--error" role="alert"><strong>{{ __('ui.review_fields') }}</strong></div>@endif
    <form class="crud-form" action="{{ route('blog.update', $post['id']) }}" method="POST">@csrf @method('PUT')
        <div class="form-field"><label for="title">{{ __('ui.title') }}</label><input id="title" name="title" value="{{ old('title', $post['title']) }}" required maxlength="255" @if($errors->has('title')) aria-invalid="true" @endif>@error('title')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div class="form-field"><label for="content">{{ __('ui.content') }}</label><textarea id="content" name="content" required @if($errors->has('content')) aria-invalid="true" @endif>{{ old('content', $post['content']) }}</textarea>@error('content')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div class="form-actions"><a class="button-secondary" href="{{ route('blog.index') }}">{{ __('ui.cancel') }}</a><button class="button" type="submit">{{ __('ui.save_post_changes') }}</button></div>
    </form>
</div></div>
@endsection
