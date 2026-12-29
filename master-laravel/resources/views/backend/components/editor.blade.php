{{--
    Text editor with formatting. Sends the field "{name}_html". Without JavaScript it is a text box that sends plain text as "{name}".
    html must be clean HTML, see App\Support\RichText. The script is public/js/editor.js.
--}}
@use('App\Support\RichText')
@props(['name', 'label', 'value' => null, 'html' => '', 'maxlength' => null, 'optional' => false, 'scope' => null])

@php
    $id = ($scope ? "{$scope}-" : '').$name;
    $htmlName = "{$name}_html";
    $shown = $scope ? $html : (is_string(old($htmlName)) ? RichText::clean(old($htmlName)) : $html);
    $message = $scope ? null : ($errors->first($htmlName) ?: $errors->first($name));
    $tools = [
        [['h2', 'Heading'], ['h3', 'Small heading']],
        [['bold', 'Bold'], ['italic', 'Italic'], ['underline', 'Underline'], ['strikethrough', 'Strikethrough']],
        [['bullets', 'Bulleted list'], ['numbers', 'Numbered list']],
        [['quote', 'Quote'], ['link', 'Link']],
        [['clear', 'Remove formatting']],
    ];
@endphp

@once
    @push('scripts')
        <script src="{{ asset('js/editor.js') }}?v={{ filemtime(public_path('js/editor.js')) }}" defer></script>
    @endpush
@endonce

<div class="field">
    <div class="field__row">
        <label class="label" id="{{ $id }}-label" for="{{ $id }}">{{ $label }}@if ($optional) <span class="label__optional">(optional)</span>@endif</label>
    </div>
    <textarea class="input" id="{{ $id }}" name="{{ $name }}" rows="8" @if ($maxlength) maxlength="{{ $maxlength }}" @endif @if ($message) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>{{ $scope ? $value : old($name, $value) }}</textarea>
    <div class="editor" data-editor="{{ $id }}" hidden>
        <div class="editor__bar" role="toolbar" aria-label="Formatting">
            @foreach ($tools as $group)
                <span class="editor__group">
                    @foreach ($group as [$tool, $title])
                        <button class="editor__tool" type="button" data-tool="{{ $tool }}" title="{{ $title }}" aria-label="{{ $title }}" @unless (in_array($tool, ['link', 'clear'])) aria-pressed="false" @endunless>
                            @if ($tool === 'h2' || $tool === 'h3')
                                <span aria-hidden="true">H<small>{{ $tool[1] }}</small></span>
                            @else
                                <x-backend::icon :name="'text-'.$tool" />
                            @endif
                        </button>
                    @endforeach
                </span>
            @endforeach
        </div>
        <div class="editor__link" data-link hidden>
            <input class="input" type="url" placeholder="https://" aria-label="Link address" data-link-address>
            <button class="btn btn--secondary btn--sm" type="button" data-link-apply>Add link</button>
            <button class="btn btn--link btn--sm" type="button" data-link-remove>Remove link</button>
        </div>
        <div class="editor__text" id="{{ $id }}_html-text" role="textbox" aria-multiline="true" aria-labelledby="{{ $id }}-label" data-text @if ($message) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>{!! $shown !!}</div>
        <textarea name="{{ $htmlName }}" data-shown-by="{{ $id }}_html-text" hidden disabled></textarea>
    </div>
    @if ($message)
        <span class="field__error" id="{{ $id }}-error">{{ $message }}</span>
    @endif
</div>
