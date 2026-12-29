@use('App\Models\Brand')

<x-backend::layouts.app title="Brands">
    <x-backend::page-head title="Brands">
        Listed by name. A brand belongs to a department only through its product families.
        @can('create', Brand::class)
            <x-slot:actions>
                <x-backend::button :href="route('portal.brands.create')"><x-backend::icon name="plus" /> Add brand</x-backend::button>
            </x-slot:actions>
        @endcan
    </x-backend::page-head>

    <section class="card card--table" aria-label="Brands">
        <x-backend::filters :action="route('portal.brands.index')" placeholder="Search name or slug">
            <x-backend::filter-select name="status" label="Status" :options="['' => 'All statuses', 'active' => 'Active', 'inactive' => 'Inactive']" />
        </x-backend::filters>

        @if ($brands->isEmpty())
            <x-backend::empty title="No brands found">
                {{ request()->anyFilled(['q', 'status']) ? 'Change the search or filters.' : 'Brands appear here after they are added.' }}
            </x-backend::empty>
        @else
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th scope="col" class="col-thumb">Logo</th>
                            <th scope="col">Name</th>
                            <th scope="col">Slug</th>
                            <th scope="col">Year founded</th>
                            <th scope="col">Website</th>
                            <th scope="col">Product families</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($brands as $brand)
                            <tr>
                                <td data-label="Logo" class="col-thumb"><x-backend::thumb :media="$brand->logo" :alt="$brand->logo ? 'Logo of '.$brand->brand_name : 'No logo'" /></td>
                                <td data-label="Name">
                                    <span class="cell-stack">
                                        <span class="cell-strong">{{ $brand->brand_name }}</span>
                                        <small>{{ $brand->brand_short_description }}</small>
                                    </span>
                                </td>
                                <td data-label="Slug">{{ $brand->brand_slug }}</td>
                                <td data-label="Year founded">{{ $brand->brand_since ?? '—' }}</td>
                                <td data-label="Website">
                                    @if ($brand->brand_website)
                                        <a class="cell-link" href="{{ $brand->brand_website }}" target="_blank" rel="noopener noreferrer">{{ parse_url($brand->brand_website, PHP_URL_HOST) ?: $brand->brand_website }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td data-label="Product families">{{ $brand->product_families_count }}</td>
                                <td data-label="Status"><x-backend::status :tone="$brand->brand_is_active ? 'success' : 'neutral'">{{ $brand->brand_is_active ? 'Active' : 'Inactive' }}</x-backend::status></td>
                                <td class="col-action">
                                    @can('update', $brand)
                                        <div class="actions"><x-backend::button variant="secondary" size="sm" :href="route('portal.brands.edit', $brand)" :aria-label="'Edit '.$brand->brand_name">Edit</x-backend::button></div>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-backend::pagination :paginator="$brands" per-page />
        @endif
    </section>
</x-backend::layouts.app>
