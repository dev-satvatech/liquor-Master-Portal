{{-- Label, hint and error around a control. Used by input, select and textarea. --}}
@props(['id', 'label', 'errorKey', 'hint' => null, 'required' => false, 'aside' => null])

<div class="field">
    <div class="field__row">
        <label class="label" for="{{ $id }}">{{ $label }}@if ($required) <span class="label__required" aria-hidden="true">*</span>@endif</label>
        {{ $aside }}
    </div>
    {{ $slot }}
    @if ($hint)
        <span class="field__hint" id="{{ $id }}-hint">{{ $hint }}</span>
    @endif
    @error($errorKey)
        <span class="field__error" id="{{ $id }}-error">{{ $message }}</span>
    @enderror
</div>
