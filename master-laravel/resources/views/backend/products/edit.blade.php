<x-backend::layouts.app :title="'Edit '.$family->product_family_name">
    <x-backend::page-head :title="'Edit '.$family->product_family_name">
        Last changed: <x-backend::datetime :value="$family->product_family_updated_at" />
        <x-slot:actions>
            <x-backend::button variant="secondary" :href="route('portal.products.images.index', $family)">Images ({{ $family->images_count }})</x-backend::button>
            <x-backend::button variant="secondary" :href="route('portal.products.items.index', $family)">Items ({{ $family->items_count }})</x-backend::button>
        </x-slot:actions>
    </x-backend::page-head>

    <section class="card">
        <form class="form" method="post" action="{{ route('portal.products.update', $family) }}" novalidate>
            @method('put')
            @include('backend.products._form')
        </form>
    </section>

    @can('delete', $family)
        <section class="card" aria-labelledby="delete-title">
            <div>
                <h2 class="card__title" id="delete-title">Delete product family</h2>
                <p class="card__sub">
                    @if ($family->items_count > 0)
                        This product family has {{ $family->items_count }} {{ Str::plural('item', $family->items_count) }}, so it cannot be deleted. You can make it a draft instead.
                    @else
                        This product family has no items. Deleting it{{ $family->images_count > 0 ? ' also deletes its images, and' : '' }} cannot be undone.
                    @endif
                </p>
            </div>
            @if ($family->items_count === 0)
                <form method="post" action="{{ route('portal.products.destroy', $family) }}" data-confirm="Delete {{ $family->product_family_name }}? This cannot be undone.">
                    @csrf
                    @method('delete')
                    <x-backend::button variant="danger">Delete product family</x-backend::button>
                </form>
            @endif
        </section>
    @endcan
</x-backend::layouts.app>
