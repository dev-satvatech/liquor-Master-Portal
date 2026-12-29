@props(['name', 'label', 'options'])

<label class="select">
    <span class="sr-only">{{ $label }}</span>
    <select name="{{ $name }}">
        <x-backend::options :options="$options" :selected="request()->string($name)->toString()" />
    </select>
</label>
