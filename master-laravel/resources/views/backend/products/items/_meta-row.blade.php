@use('App\Enums\MetaValueType')

@php($lines = min(8, substr_count($row['value'] ?? '', "\n") + 1))

<div class="form__row" data-row>
    <x-backend::input :name="'meta['.$index.'][key]'" label="Name" :value="$row['key'] ?? null" maxlength="100" autocomplete="off" />
    <x-backend::select :name="'meta['.$index.'][type]'" label="Type" :value="$row['type'] ?? null" :options="MetaValueType::options()" />
    <x-backend::textarea :name="'meta['.$index.'][value]'" label="Value" :value="$row['value'] ?? null" maxlength="10000" :rows="$lines" />
    <x-backend::button class="form__row-remove" type="button" variant="secondary" data-row-remove>Remove</x-backend::button>
</div>
