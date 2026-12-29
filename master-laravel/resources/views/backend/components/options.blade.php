{{-- Options of a select. An entry of ['label' => ..., 'options' => [...]] becomes a group. --}}
@props(['options', 'selected' => null])

@foreach ($options as $value => $text)
    @if (is_array($text))
        <optgroup label="{{ $text['label'] }}" data-group="{{ $value }}">
            <x-backend::options :options="$text['options']" :selected="$selected" />
        </optgroup>
    @else
        <option value="{{ $value }}" @selected((string) $selected === (string) $value)>{{ $text }}</option>
    @endif
@endforeach
