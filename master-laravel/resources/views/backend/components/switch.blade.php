{{-- On/off choice between two values. Sends "off" or "on" as the value of the field. --}}
@props(['name', 'label', 'scope', 'on', 'off', 'onLabel', 'offLabel', 'checked' => false, 'hint' => null])

@php($id = "{$scope}-{$name}")

<div class="field">
    <label class="label" for="{{ $id }}">{{ $label }}</label>
    <input type="hidden" name="{{ $name }}" value="{{ $off }}">
    <label class="switch">
        <input class="switch__input" id="{{ $id }}" type="checkbox" role="switch" name="{{ $name }}" value="{{ $on }}" @checked($checked) @if ($hint) aria-describedby="{{ $id }}-hint" @endif {{ $attributes }}>
        <span class="switch__on" aria-hidden="true">{{ $onLabel }}</span>
        <span class="switch__off" aria-hidden="true">{{ $offLabel }}</span>
        <span class="switch__track" aria-hidden="true"></span>
    </label>
    @if ($hint)
        <span class="field__hint" id="{{ $id }}-hint">{{ $hint }}</span>
    @endif
</div>
