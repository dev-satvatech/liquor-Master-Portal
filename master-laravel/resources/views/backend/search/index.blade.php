@use('App\Services\Catalog\PortalSearch')

<x-backend::layouts.app title="Search">
    <x-backend::page-head :title="$search === '' ? 'Search' : 'Results for “'.$search.'”'">
        Finds products and brands by name, and items by barcode. Shows up to {{ PortalSearch::LIMIT }} results of each type.
    </x-backend::page-head>

    @if ($items->isEmpty() && $families->isEmpty() && $brands->isEmpty())
        <section class="card">
            <x-backend::empty :title="$search === '' ? 'Enter a name or barcode' : 'Nothing found'">
                {{ $search === '' ? 'Use the search field at the top of the page.' : 'Check the spelling, or enter at least 4 digits of a barcode.' }}
            </x-backend::empty>
        </section>
    @endif

    @if ($items->isNotEmpty())
        <section class="card card--table" aria-labelledby="items-title">
            <div class="card__head"><h2 class="card__title" id="items-title">Items</h2></div>
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr><th scope="col">Item</th><th scope="col">Product family</th><th scope="col">Barcodes</th><th scope="col">Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td data-label="Item"><a class="cell-link" href="{{ route('portal.products.items.barcodes.index', [$item->family, $item]) }}">{{ $item->title() }}</a></td>
                                <td data-label="Product family">{{ $item->family->product_family_name }}</td>
                                <td data-label="Barcodes">{{ $item->barcodes->pluck('product_barcode_code_raw')->join(', ') ?: ($item->product_item_gtin ?? '—') }}</td>
                                <td data-label="Status"><x-backend::status :tone="$item->product_item_status->value === 'published' ? 'success' : 'neutral'">{{ $item->product_item_status->name }}</x-backend::status></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($families->isNotEmpty())
        <section class="card card--table" aria-labelledby="families-title">
            <div class="card__head"><h2 class="card__title" id="families-title">Product families</h2></div>
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr><th scope="col">Name</th><th scope="col">Brand</th><th scope="col">Items</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($families as $family)
                            <tr>
                                <td data-label="Name"><a class="cell-link" href="{{ route('portal.products.items.index', $family) }}">{{ $family->product_family_name }}</a></td>
                                <td data-label="Brand">{{ $family->brand?->brand_name ?? '—' }}</td>
                                <td data-label="Items">{{ $family->items_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($brands->isNotEmpty())
        <section class="card card--table" aria-labelledby="brands-title">
            <div class="card__head"><h2 class="card__title" id="brands-title">Brands</h2></div>
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr><th scope="col">Name</th><th scope="col">Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($brands as $brand)
                            <tr>
                                <td data-label="Name"><a class="cell-link" href="{{ route('portal.brands.index', ['q' => $brand->brand_name]) }}">{{ $brand->brand_name }}</a></td>
                                <td data-label="Status"><x-backend::status :tone="$brand->brand_is_active ? 'success' : 'neutral'">{{ $brand->brand_is_active ? 'Active' : 'Inactive' }}</x-backend::status></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-backend::layouts.app>
