@props(['name' => 'password', 'label' => 'Password', 'hint' => null, 'required' => false, 'autocomplete' => 'new-password', 'aside' => null])

@php
    $invalid = $errors->has($name);
    $describedBy = implode(' ', array_filter([$hint ? "{$name}-hint" : null, $invalid ? "{$name}-error" : null]));
@endphp

<x-backend::field :id="$name" :label="$label" :error-key="$name" :hint="$hint" :required="$required">
    @if ($aside)
        <x-slot:aside>{{ $aside }}</x-slot:aside>
    @endif
    <div class="password">
        <input class="input" id="{{ $name }}" name="{{ $name }}" type="password" autocomplete="{{ $autocomplete }}" @required($required) @if ($invalid) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes }}>
        <button class="password__toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="{{ $name }}" data-password-toggle>
            <x-backend::icon name="eye" class="icon-show" />
            <x-backend::icon name="eye-off" class="icon-hide" />
        </button>
    </div>
</x-backend::field>
