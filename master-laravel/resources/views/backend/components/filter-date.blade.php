@props(['name', 'label'])

<label class="filter-date">
    <span>{{ $label }}</span>
    <input name="{{ $name }}" type="date" value="{{ request()->string($name) }}">
</label>
