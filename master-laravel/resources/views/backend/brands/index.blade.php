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
        <x-backend::filters :action="route('portal.brands.index')" :suggestions="route('portal.brands.suggestions')" placeholder="Search name or slug">
            <x-backend::filter-select name="status" label="Status" :options="['' => 'All statuses', 'active' => 'Active', 'inactive' => 'Inactive']" />
            <x-backend::filter-select name="products" label="Product families" :options="['' => 'With or without products', 'yes' => 'With products', 'no' => 'Without products']" />
            <x-backend::filter-select name="logo" label="Logo" :options="['' => 'With or without logo', 'yes' => 'With logo', 'no' => 'Without logo']" />
        </x-backend::filters>

        <x-backend::list-results>
            @include('backend.brands._results')
        </x-backend::list-results>
    </section>
</x-backend::layouts.app>
