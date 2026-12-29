@use('App\Enums\ProductStatus')
@use('App\Http\Requests\Backend\ProductItemRequest')
@use('App\Support\ProductPage')

@php
    $scope = ProductPage::key($item);
    $canEdit = auth()->user()->can('update', $item);
@endphp

<details class="size" data-size="{{ $item->product_item_id }}" @if ($open) open @endif>
    <summary class="size__summary">
        <x-backend::icon name="chevron-down" class="size__chevron" />
        <span class="size__heading" data-fragment="{{ $scope }}-summary">@include('backend.products.show._size-summary')</span>
    </summary>
    <div class="size__body">
        <p class="size__barcodes">
            <strong>Barcodes:</strong>
            {{ $item->barcodes->map(fn ($barcode) => ($barcode->product_barcode_gtin14 ?? $barcode->product_barcode_code_raw).($barcode->product_barcode_kind === 'unit' ? '' : " ({$barcode->kindLabel()})"))->join(', ') ?: 'None yet' }}
            <a href="{{ route('portal.products.items.barcodes.index', [$family, $item]) }}" aria-label="{{ $canEdit ? 'Change' : 'View' }} barcodes of {{ $item->title() }}">{{ $canEdit ? 'Change' : 'View' }}</a>
        </p>

        <section class="size__section" aria-labelledby="{{ $scope }}-images-title">
            <h3 class="size__title" id="{{ $scope }}-images-title">Size images</h3>
            <div class="gallery-box" data-fragment="{{ $scope }}-images">@include('backend.products.show._size-images')</div>
        </section>

        <form class="size__section" method="post" action="{{ route('portal.products.items.update', [$family, $item]) }}" data-ajax data-track data-pack aria-labelledby="{{ $scope }}-details-title" novalidate>
            @csrf
            @method('put')
            <input type="hidden" name="keep_meta" value="1">
            <h3 class="size__title" id="{{ $scope }}-details-title">Website details</h3>
            <fieldset class="fields fields--size" @disabled(! $canEdit)>
                <x-backend::switch :scope="$scope" name="product_item_status" label="Status" :on="ProductStatus::Published->value" :off="ProductStatus::Draft->value" on-label="Published" off-label="Draft" :checked="$item->product_item_status === ProductStatus::Published" />
                <x-backend::input :scope="$scope" name="product_item_sort_order" label="Sort order" type="number" min="0" max="65535" :value="$item->product_item_sort_order" required />
                <x-backend::input :scope="$scope" name="product_item_web_title" label="Website title" :value="$item->product_item_web_title" maxlength="255" autocomplete="off" optional />
                <x-backend::input :scope="$scope" name="product_item_container" label="Container" :value="$item->product_item_container" maxlength="30" list="containers" autocomplete="off" optional />
                <x-backend::input :scope="$scope" name="product_item_volume" label="Volume" inputmode="decimal" :value="$item->product_item_volume" autocomplete="off" optional />
                <x-backend::select :scope="$scope" name="product_item_volume_unit" label="Volume unit" :value="$item->product_item_volume_unit" :options="ProductItemRequest::UNITS" placeholder="No unit" />
                <x-backend::input :scope="$scope" name="product_item_single_volume" label="Volume of one in a pack" inputmode="decimal" :value="$item->product_item_single_volume" autocomplete="off" optional />
                <x-backend::select :scope="$scope" name="product_item_single_volume_unit" label="Unit of one" :value="$item->product_item_single_volume_unit" :options="ProductItemRequest::UNITS" placeholder="No unit" />
                <x-backend::input :scope="$scope" name="product_item_pack_count" label="Pack count" type="number" min="1" max="65535" :value="$item->product_item_pack_count" required />
                <x-backend::input :scope="$scope" name="product_item_pack_note" label="Pack note" :value="$item->product_item_pack_note" maxlength="100" autocomplete="off" optional />
                <x-backend::input :scope="$scope" name="product_item_abv" label="ABV %" inputmode="decimal" :value="$item->product_item_abv" autocomplete="off" optional />
                <x-backend::input :scope="$scope" name="product_item_ibu" label="IBU" inputmode="decimal" :value="$item->product_item_ibu" autocomplete="off" optional />
                <x-backend::input :scope="$scope" name="product_item_thc_mg" label="THC mg" inputmode="decimal" :value="$item->product_item_thc_mg" autocomplete="off" optional />
                <x-backend::input :scope="$scope" name="product_item_age_years" label="Age in years" type="number" min="0" max="65535" :value="$item->product_item_age_years" optional />
                @foreach (['country' => 'Country', 'state' => 'State', 'region' => 'Region', 'varietal' => 'Varietal', 'style' => 'Style', 'origin' => 'Origin', 'brewery' => 'Brewery', 'subtype' => 'Subtype'] as $field => $label)
                    <x-backend::input :scope="$scope" :name="'product_item_'.$field" :label="$label" :value="$item->{'product_item_'.$field}" maxlength="100" autocomplete="off" optional />
                @endforeach
            </fieldset>
            @if ($canEdit)
                <p class="alert alert--error" data-form-message role="alert" hidden></p>
                <div class="form__actions size__actions">
                    <a class="size__more" href="{{ route('portal.products.items.edit', [$family, $item]) }}">Extra details and delete</a>
                    <x-backend::button data-busy-label>Save this size</x-backend::button>
                </div>
            @endif
        </form>
    </div>
</details>
