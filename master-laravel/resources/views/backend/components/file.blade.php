@use('App\Support\ImageUpload')

{{-- Chooses images. The form needs enctype="multipart/form-data". --}}
@props(['name', 'label', 'hint' => null, 'multiple' => false, 'required' => false, 'maxFiles' => 1])

@php($messages = [...$errors->get($name), ...Arr::flatten($errors->get("{$name}.*"))])

<div class="field">
    <label class="label" for="{{ $name }}">{{ $label }}@if ($required) <span class="label__required" aria-hidden="true">*</span>@endif</label>
    <input class="input input--file" id="{{ $name }}" name="{{ $multiple ? "{$name}[]" : $name }}" type="file" accept="{{ ImageUpload::ACCEPT }}" data-max-files="{{ $maxFiles }}" data-max-total="{{ ImageUpload::maxTotalBytes() }}" @if ($multiple) multiple @endif @required($required) @if ($messages) aria-invalid="true" @endif aria-describedby="{{ $name }}-hint {{ $name }}-error" {{ $attributes }}>
    <span class="field__hint" id="{{ $name }}-hint">{{ $hint ?? ImageUpload::hint() }}</span>
    <span class="field__error field__errors" id="{{ $name }}-error" role="alert">
        @foreach ($messages as $message)
            <span>{{ $message }}</span>
        @endforeach
    </span>
</div>
