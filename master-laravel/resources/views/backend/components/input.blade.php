@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'optional' => false, 'scope' => null])

{{-- scope: prefix of the id in a form with data-ajax. Its errors are shown by public/js/product-page.js. --}}

@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = ($scope ? "{$scope}-" : '').str_replace('.', '-', $key);
    $invalid = $scope === null && $errors->has($key);
    $describedBy = implode(' ', array_filter([$hint ? "{$id}-hint" : null, $invalid ? "{$id}-error" : null]));
@endphp

<x-backend::field :id="$id" :label="$label" :error-key="$scope ? null : $key" :hint="$hint" :required="$required && ! $scope" :optional="$optional">
    <input class="input" id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @unless ($type === 'password') value="{{ $scope ? $value : old($key, $value) }}" @endunless @required($required) @if ($invalid) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes }}>
</x-backend::field>
