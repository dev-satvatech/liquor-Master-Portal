@csrf
<div class="form__grid">
    <x-backend::input name="brand_name" label="Name" :value="$brand?->brand_name" maxlength="255" autocomplete="off" required />
    <x-backend::input name="brand_slug" label="Slug" :value="$brand?->brand_slug" maxlength="255" autocomplete="off" :hint="$brand ? 'Used in web addresses. Changing it can break existing links.' : 'Used in web addresses. Leave empty to make it from the name.'" />
    <x-backend::input name="brand_website" label="Website" type="url" :value="$brand?->brand_website" maxlength="255" autocomplete="off" placeholder="https://www.example.com" />
    <x-backend::input name="brand_since" label="Year founded" type="number" min="1000" :max="now()->year" :value="$brand?->brand_since" />
</div>
<div class="logo-field">
    @if ($brand?->logo)
        <x-backend::thumb :media="$brand->logo" :alt="'Current logo of '.$brand->brand_name" large />
    @endif
    <div class="logo-field__inputs">
        <x-backend::file name="logo" label="Logo" :hint="App\Support\ImageUpload::hint().($brand?->logo ? ' A new logo replaces the current one.' : '')" />
        @if ($brand?->logo)
            <x-backend::checkbox name="remove_logo" label="Remove the current logo" />
        @endif
    </div>
</div>
<x-backend::input name="brand_short_description" label="Short description" :value="$brand?->brand_short_description" maxlength="500" hint="Up to 500 characters." />
<x-backend::textarea name="brand_description" label="Description" :value="$brand?->brand_description" maxlength="10000" />
<x-backend::textarea name="brand_license" label="License" :value="$brand?->brand_license" maxlength="10000" />
<input type="hidden" name="brand_is_active" value="0">
<x-backend::checkbox name="brand_is_active" label="Active. Inactive brands are not sent to client websites." :checked="$brand?->brand_is_active ?? true" />
<div class="form__actions">
    <x-backend::button variant="secondary" :href="route('portal.brands.index')">Cancel</x-backend::button>
    <x-backend::button>{{ $brand ? 'Save changes' : 'Add brand' }}</x-backend::button>
</div>
