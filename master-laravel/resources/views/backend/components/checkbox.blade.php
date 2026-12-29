@props(['name', 'label', 'checked' => false, 'value' => '1'])

{{-- For an editable yes/no value, add a hidden input with value 0 before this component. --}}
<label class="checkbox">
    <input type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked(old($name, $checked)) {{ $attributes }}>
    {{ $label }}
</label>
