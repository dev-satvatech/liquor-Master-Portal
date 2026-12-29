@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false])

@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = str_replace('.', '-', $key);
    $invalid = $errors->has($key);
    $describedBy = implode(' ', array_filter([$hint ? "{$id}-hint" : null, $invalid ? "{$id}-error" : null]));
@endphp

<x-backend::field :id="$id" :label="$label" :error-key="$key" :hint="$hint" :required="$required">
    <input class="input" id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @unless ($type === 'password') value="{{ old($key, $value) }}" @endunless @required($required) @if ($invalid) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes }}>
</x-backend::field>
