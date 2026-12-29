@use('App\Enums\BarcodeKind')
@use('App\Http\Requests\Backend\ProductBarcodeRequest')

@csrf
<div class="form__grid">
    <x-backend::input name="product_barcode_code_raw" label="Code" :value="$barcode?->product_barcode_code_raw" maxlength="32" autocomplete="off" :autofocus="$barcode === null" hint="Scan it, or type every digit under the barcode." required />
    <x-backend::select name="code_type" label="Type of code" :value="$barcode && $barcode->product_barcode_gtin14 === null ? ProductBarcodeRequest::STORE_CODE : ProductBarcodeRequest::GTIN" :options="ProductBarcodeRequest::CODE_TYPES" hint="A store code is not looked up as a UPC." required />
    <x-backend::select name="product_barcode_kind" label="Printed on" :value="$barcode?->product_barcode_kind" :options="BarcodeKind::options()" required />
</div>
@if ($isMain)
    <p class="card__sub">This is the main barcode. To change that, edit another barcode of this item and make it the main one.</p>
@else
    <div class="field">
        <x-backend::checkbox name="is_main" label="Use as the main barcode of this item" />
        @error('is_main')
            <span class="field__error">{{ $message }}</span>
        @enderror
    </div>
@endif
