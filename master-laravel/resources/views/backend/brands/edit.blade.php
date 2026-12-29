<x-backend::layouts.app :title="'Edit '.$brand->brand_name">
    <x-backend::page-head :title="'Edit '.$brand->brand_name">
        Last changed: <x-backend::datetime :value="$brand->brand_updated_at" />
    </x-backend::page-head>

    <section class="card">
        <form class="form" method="post" action="{{ route('portal.brands.update', $brand) }}" enctype="multipart/form-data" novalidate>
            @method('put')
            @include('backend.brands._form')
        </form>
    </section>

    @can('delete', $brand)
        <section class="card" aria-labelledby="delete-title">
            <div>
                <h2 class="card__title" id="delete-title">Delete brand</h2>
                <p class="card__sub">
                    @if ($brand->product_families_count > 0)
                        This brand has {{ $brand->product_families_count }} {{ Str::plural('product family', $brand->product_families_count) }}, so it cannot be deleted. You can make it inactive instead.
                    @else
                        No product families use this brand. Deleting it cannot be undone.
                    @endif
                </p>
            </div>
            @if ($brand->product_families_count === 0)
                <form method="post" action="{{ route('portal.brands.destroy', $brand) }}" data-confirm="Delete {{ $brand->brand_name }}? This cannot be undone.">
                    @csrf
                    @method('delete')
                    <x-backend::button variant="danger">Delete brand</x-backend::button>
                </form>
            @endif
        </section>
    @endcan
</x-backend::layouts.app>
