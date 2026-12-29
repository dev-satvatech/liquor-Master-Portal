@php($isMain = $barcode->product_barcode_gtin14 !== null && $barcode->product_barcode_gtin14 === $item->product_item_gtin)

<x-backend::layouts.app :title="'Edit barcode '.$barcode->product_barcode_code_raw">
    <x-backend::page-head :title="'Edit barcode '.$barcode->product_barcode_code_raw">
        Item: {{ $item->title() }}. Last changed: <x-backend::datetime :value="$barcode->product_barcode_updated_at" />
    </x-backend::page-head>

    <section class="card">
        <form class="form" method="post" action="{{ route('portal.products.items.barcodes.update', [$family, $item, $barcode]) }}" novalidate>
            @method('put')
            @include('backend.products.barcodes._fields')
            <div class="form__actions">
                <x-backend::button variant="secondary" :href="route('portal.products.items.barcodes.index', [$family, $item])">Cancel</x-backend::button>
                <x-backend::button>Save changes</x-backend::button>
            </div>
        </form>
    </section>

    @can('delete', $barcode)
        <section class="card" aria-labelledby="delete-title">
            <div>
                <h2 class="card__title" id="delete-title">Delete barcode</h2>
                <p class="card__sub">
                    The item can no longer be found by this code.
                    @if ($isMain)
                        The oldest other UPC or GTIN of the item itself becomes the main barcode, if there is one.
                    @endif
                    This cannot be undone.
                </p>
            </div>
            <form method="post" action="{{ route('portal.products.items.barcodes.destroy', [$family, $item, $barcode]) }}" data-confirm="Delete barcode {{ $barcode->product_barcode_code_raw }}? This cannot be undone.">
                @csrf
                @method('delete')
                <x-backend::button variant="danger">Delete barcode</x-backend::button>
            </form>
        </section>
    @endcan
</x-backend::layouts.app>
