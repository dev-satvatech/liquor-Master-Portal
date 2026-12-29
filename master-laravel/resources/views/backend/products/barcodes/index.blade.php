@use('App\Models\ProductBarcode')

<x-backend::layouts.app :title="'Barcodes of '.$item->title()">
    <x-backend::page-head :title="'Barcodes of '.$item->title()">
        Product family: {{ $family->product_family_name }}. A UPC or GTIN can be used for one item only.
        <x-slot:actions>
            <x-backend::button variant="secondary" :href="route('portal.products.items.index', $family)">All items</x-backend::button>
            @can('update', $item)
                <x-backend::button variant="secondary" :href="route('portal.products.items.edit', [$family, $item])">Edit item</x-backend::button>
            @endcan
        </x-slot:actions>
    </x-backend::page-head>

    @unless ($mainIsListed)
        <x-backend::alert type="warning">The main barcode of this item, {{ $item->product_item_gtin }}, is not in the list below. Add it, or make another barcode the main one.</x-backend::alert>
    @endunless

    @can('create', ProductBarcode::class)
        <section class="card" aria-labelledby="add-title">
            <h2 class="card__title" id="add-title">Add barcode</h2>
            <form class="form" method="post" action="{{ route('portal.products.items.barcodes.store', [$family, $item]) }}" novalidate>
                @include('backend.products.barcodes._fields', ['barcode' => null, 'isMain' => false])
                <div class="form__actions">
                    <x-backend::button>Add barcode</x-backend::button>
                </div>
            </form>
        </section>
    @endcan

    <section class="card card--table" aria-label="Barcodes">
        @if ($barcodes->isEmpty())
            <x-backend::empty title="No barcodes yet">Barcodes appear here after they are added.</x-backend::empty>
        @else
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th scope="col">Code</th>
                            <th scope="col">GTIN-14</th>
                            <th scope="col">Printed on</th>
                            <th scope="col">Source</th>
                            <th scope="col">Added</th>
                            <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($barcodes as $barcode)
                            <tr>
                                <td data-label="Code">
                                    <span class="cell-num">{{ $barcode->product_barcode_code_raw }}</span>
                                    @if ($barcode->product_barcode_gtin14 !== null && $barcode->product_barcode_gtin14 === $item->product_item_gtin)
                                        <x-backend::status tone="info">Main</x-backend::status>
                                    @endif
                                </td>
                                <td data-label="GTIN-14">{{ $barcode->product_barcode_gtin14 ?? 'Store code' }}</td>
                                <td data-label="Printed on">{{ $barcode->kindLabel() }}</td>
                                <td data-label="Source">{{ $barcode->product_barcode_source }}</td>
                                <td data-label="Added"><x-backend::datetime :value="$barcode->product_barcode_created_at" /></td>
                                <td class="col-action">
                                    @can('update', $barcode)
                                        <div class="actions"><x-backend::button variant="secondary" size="sm" :href="route('portal.products.items.barcodes.edit', [$family, $item, $barcode])" :aria-label="'Edit '.$barcode->product_barcode_code_raw">Edit</x-backend::button></div>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-backend::pagination :paginator="$barcodes" per-page />
        @endif
    </section>
</x-backend::layouts.app>
