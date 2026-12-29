@use('App\Enums\ProductStatus')
@use('App\Models\ProductItem')

<x-backend::layouts.app :title="'Items of '.$family->product_family_name">
    <x-backend::page-head :title="'Items of '.$family->product_family_name">
        The sizes and packs of this product family.
        @can('create', ProductItem::class)
            Drag a row by its handle to change the order.
        @endcan
        <x-slot:actions>
            <x-backend::button variant="secondary" :href="route('portal.products.index')">All product families</x-backend::button>
            <x-backend::button variant="secondary" :href="route('portal.products.show', $family)">Product page</x-backend::button>
            @can('create', ProductItem::class)
                <x-backend::button :href="route('portal.products.items.create', $family)"><x-backend::icon name="plus" /> Add item</x-backend::button>
            @endcan
        </x-slot:actions>
    </x-backend::page-head>

    @if ($family->product_family_status === ProductStatus::Draft)
        <x-backend::alert>This product family is a draft, so its items are not sent to client websites, even when they are published.</x-backend::alert>
    @endif

    <section class="card card--table" aria-label="Items">
        @if ($items->isEmpty())
            <x-backend::empty title="No items yet">Items appear here after they are added.</x-backend::empty>
        @else
            <p class="list-message" data-list-message role="status" hidden></p>
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            @can('create', ProductItem::class)
                                <th scope="col" class="col-drag"><span class="sr-only">Move</span></th>
                            @endcan
                            <th scope="col" class="col-thumb">Images</th>
                            <th scope="col">Item</th>
                            <th scope="col">Size</th>
                            <th scope="col">Container</th>
                            <th scope="col">Barcodes</th>
                            <th scope="col">ABV</th>
                            <th scope="col">Country</th>
                            <th scope="col">Sort order</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody data-sortable>
                        @foreach ($items as $item)
                            <tr data-id="{{ $item->product_item_id }}" data-group="items" data-branch="{{ $item->product_item_id }}/">
                                @can('update', $item)
                                    <x-backend::drag-handle :label="$item->title()" :data-url="route('portal.products.items.move', [$family, $item])" />
                                @endcan
                                <td data-label="Images" class="col-thumb"><a class="thumb-link" href="{{ route('portal.products.items.images.index', [$family, $item]) }}" aria-label="Images of {{ $item->title() }} ({{ $item->images_count }})"><x-backend::thumb :media="$item->mainImage" /><span>{{ $item->images_count }}</span></a></td>
                                <td data-label="Item"><span class="cell-strong">{{ $item->title() }}</span></td>
                                <td data-label="Size">{{ $item->sizeLabel() ?? '—' }}</td>
                                <td data-label="Container">{{ $item->product_item_container ?? '—' }}</td>
                                <td data-label="Barcodes"><a class="cell-link" href="{{ route('portal.products.items.barcodes.index', [$family, $item]) }}" aria-label="Barcodes of {{ $item->title() }}">{{ $item->barcodes_count }} {{ Str::plural('barcode', $item->barcodes_count) }}</a></td>
                                <td data-label="ABV">{{ $item->product_item_abv === null ? '—' : (float) $item->product_item_abv.'%' }}</td>
                                <td data-label="Country">{{ $item->product_item_country ?? '—' }}</td>
                                <td data-label="Sort order" data-sort-order>{{ $item->product_item_sort_order }}</td>
                                <td data-label="Status"><x-backend::status :tone="$item->product_item_status === ProductStatus::Published ? 'success' : 'neutral'">{{ $item->product_item_status->name }}</x-backend::status></td>
                                <td class="col-action">
                                    @can('update', $item)
                                        <div class="actions"><x-backend::button variant="secondary" size="sm" :href="route('portal.products.items.edit', [$family, $item])" :aria-label="'Edit '.$item->title()">Edit</x-backend::button></div>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-backend::pagination :paginator="$items" per-page />
        @endif
    </section>
</x-backend::layouts.app>
