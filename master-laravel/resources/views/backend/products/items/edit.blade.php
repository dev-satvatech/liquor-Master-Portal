<x-backend::layouts.app :title="'Edit '.$item->title()">
    <x-backend::page-head :title="'Edit '.$item->title()">
        Product family: {{ $family->product_family_name }}. Last changed: <x-backend::datetime :value="$item->product_item_updated_at" />
        <x-slot:actions>
            <x-backend::button variant="secondary" :href="route('portal.products.items.images.index', [$family, $item])">Images ({{ $item->images_count }})</x-backend::button>
            <x-backend::button variant="secondary" :href="route('portal.products.items.barcodes.index', [$family, $item])">Barcodes ({{ $item->barcodes_count }})</x-backend::button>
        </x-slot:actions>
    </x-backend::page-head>

    <section class="card">
        <form class="form" method="post" action="{{ route('portal.products.items.update', [$family, $item]) }}" novalidate>
            @method('put')
            @include('backend.products.items._form')
        </form>
    </section>

    @can('delete', $item)
        <section class="card" aria-labelledby="delete-title">
            <div>
                <h2 class="card__title" id="delete-title">Delete item</h2>
                <p class="card__sub">
                    @if ($also = collect([$item->images_count > 0 ? $item->images_count.' '.Str::plural('image', $item->images_count) : null, $item->barcodes_count > 0 ? $item->barcodes_count.' '.Str::plural('barcode', $item->barcodes_count) : null])->filter()->join(' and '))
                        This also deletes {{ $also }}, and cannot be undone.
                    @else
                        This cannot be undone.
                    @endif
                    To hide it from client websites, make it a draft instead.
                </p>
            </div>
            <form method="post" action="{{ route('portal.products.items.destroy', [$family, $item]) }}" data-confirm="Delete {{ $item->title() }}? This cannot be undone.">
                @csrf
                @method('delete')
                <x-backend::button variant="danger">Delete item</x-backend::button>
            </form>
        </section>
    @endcan
</x-backend::layouts.app>
