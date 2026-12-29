@props(['name', 'label', 'options' => [], 'placeholder' => null, 'value' => null, 'hint' => null, 'required' => false])

@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = str_replace('.', '-', $key);
    $invalid = $errors->has($key);
    $describedBy = implode(' ', array_filter([$hint ? "{$id}-hint" : null, $invalid ? "{$id}-error" : null]));
@endphp

<x-backend::field :id="$id" :label="$label" :error-key="$key" :hint="$hint" :required="$required">
    <select class="input" id="{{ $id }}" name="{{ $name }}" @required($required) @if ($invalid) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes }}>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) old($key, $value) === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
</x-backend::field>
