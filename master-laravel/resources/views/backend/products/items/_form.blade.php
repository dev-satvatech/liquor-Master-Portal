@use('App\Enums\ProductStatus')
@use('App\Http\Requests\Backend\ProductItemRequest')

@csrf
<fieldset class="form__section">
    <legend>Item</legend>
    <div class="form__grid">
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
<p class="card__sub">ABV, country, style and the other details are the same for every size. Change them on the <a href="{{ route('portal.products.show', $family) }}">product page</a>.</p>
<div class="form__actions">
    <x-backend::button variant="secondary" :href="route('portal.products.items.index', $family)">Cancel</x-backend::button>
    <x-backend::button>{{ $item ? 'Save changes' : 'Add item' }}</x-backend::button>
</div>
