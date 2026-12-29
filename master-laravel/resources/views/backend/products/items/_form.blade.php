@use('App\Enums\ProductStatus')
@use('App\Http\Requests\Backend\ProductItemRequest')

@php($nextRow = $metaRows === [] ? 0 : max(array_keys($metaRows)) + 1)

@csrf
<fieldset class="form__section">
    <legend>Item</legend>
    <div class="form__grid">
        <x-backend::input name="product_item_web_title" label="Web title" :value="$item?->product_item_web_title" maxlength="255" autocomplete="off" hint="Leave empty to use the family name and size." />
        <x-backend::select name="product_item_status" label="Status" :value="($item?->product_item_status ?? ProductStatus::Draft)->value" :options="ProductStatus::options()" hint="Drafts are not sent to client websites." required />
        <x-backend::input name="product_item_sort_order" label="Sort order" type="number" min="0" max="65535" :value="$item?->product_item_sort_order ?? $nextSortOrder" hint="Lower numbers come first." required />
    </div>
</fieldset>
<fieldset class="form__section">
    <legend>Size and pack</legend>
    <div class="form__grid">
        <x-backend::input name="product_item_pack_count" label="Units in the pack" type="number" min="1" max="65535" :value="$item?->product_item_pack_count ?? 1" hint="1 for a single bottle or can." required />
        <x-backend::input name="product_item_container" label="Container" :value="$item?->product_item_container" maxlength="30" list="containers" autocomplete="off" hint="Such as bottle, can or keg." />
        <x-backend::input name="product_item_pack_note" label="Pack note" :value="$item?->product_item_pack_note" maxlength="100" autocomplete="off" hint="Such as 6-pack, or 10 lb bag." />
    </div>
    <datalist id="containers">
        @foreach (['bottle', 'can', 'keg', 'bag', 'box', 'pack'] as $container)
            <option value="{{ $container }}"></option>
        @endforeach
    </datalist>
    <div class="form__grid form__grid--pairs">
        <x-backend::input name="product_item_single_volume" label="Volume of one unit" inputmode="decimal" :value="$item?->product_item_single_volume" autocomplete="off" hint="For packs, such as 12 for a 12 oz can." />
        <x-backend::select name="product_item_single_volume_unit" label="Unit" :value="$item?->product_item_single_volume_unit" :options="ProductItemRequest::UNITS" placeholder="No unit" />
        <x-backend::input name="product_item_volume" label="Total volume" inputmode="decimal" :value="$item?->product_item_volume" autocomplete="off" hint="For packs, leave empty to calculate it." />
        <x-backend::select name="product_item_volume_unit" label="Total unit" :value="$item?->product_item_volume_unit" :options="ProductItemRequest::UNITS" placeholder="No unit" />
    </div>
</fieldset>
<fieldset class="form__section">
    <legend>Strength and age</legend>
    <div class="form__grid">
        <x-backend::input name="product_item_abv" label="ABV (%)" inputmode="decimal" :value="$item?->product_item_abv" autocomplete="off" />
        <x-backend::input name="product_item_ibu" label="IBU" inputmode="decimal" :value="$item?->product_item_ibu" autocomplete="off" hint="Bitterness of a beer." />
        <x-backend::input name="product_item_thc_mg" label="THC (mg)" inputmode="decimal" :value="$item?->product_item_thc_mg" autocomplete="off" />
        <x-backend::input name="product_item_age_years" label="Age (years)" type="number" min="0" max="65535" :value="$item?->product_item_age_years" />
    </div>
</fieldset>
<fieldset class="form__section">
    <legend>Origin and type</legend>
    <div class="form__grid">
        @foreach (['country' => 'Country', 'state' => 'State', 'region' => 'Region', 'origin' => 'Origin', 'brewery' => 'Brewery', 'subtype' => 'Type', 'style' => 'Style', 'varietal' => 'Varietal'] as $field => $label)
            <x-backend::input :name="'product_item_'.$field" :label="$label" :value="$item?->{'product_item_'.$field}" maxlength="100" autocomplete="off"
                :hint="['country' => 'Two-letter code, such as US.', 'origin' => 'Such as Craft or Imported.', 'subtype' => 'Such as Red or White.', 'varietal' => 'Grape, such as Shiraz.'][$field] ?? null" />
        @endforeach
    </div>
</fieldset>
<fieldset class="form__section" data-rows="{{ $nextRow }}">
    <legend>Extra details</legend>
    <p class="card__sub">Facts without a field of their own, such as ingredients or a serving suggestion. A name can be used more than once.</p>
    @error('meta')
        <span class="field__error">{{ $message }}</span>
    @enderror
    <div class="form__rows" data-rows-list>
        @foreach ($metaRows as $index => $row)
            @include('backend.products.items._meta-row')
        @endforeach
    </div>
    <template>@include('backend.products.items._meta-row', ['index' => '__INDEX__', 'row' => []])</template>
    <div><x-backend::button type="button" variant="secondary" size="sm" data-row-add hidden><x-backend::icon name="plus" /> Add detail</x-backend::button></div>
</fieldset>
<div class="form__actions">
    <x-backend::button variant="secondary" :href="route('portal.products.items.index', $family)">Cancel</x-backend::button>
    <x-backend::button>{{ $item ? 'Save changes' : 'Add item' }}</x-backend::button>
</div>
