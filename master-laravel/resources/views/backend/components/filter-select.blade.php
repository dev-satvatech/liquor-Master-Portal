@props(['name', 'label', 'options'])

<label class="select">
    <span class="sr-only">{{ $label }}</span>
    <select name="{{ $name }}">
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected(request()->string($name)->toString() === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
</label>
