@use('App\Enums\ProductStatus')
@use('App\Models\ProductFamily')

<x-backend::layouts.app title="Product families">
    <x-backend::page-head title="Product families">
        Listed by name. A product family groups every size and pack of one product.
        @can('create', ProductFamily::class)
            <x-slot:actions>
                <x-backend::button :href="route('portal.products.create', array_filter(['department' => request()->integer('department')]))" data-list-carry="department"><x-backend::icon name="plus" /> Add product family</x-backend::button>
            </x-slot:actions>
        @endcan
    </x-backend::page-head>

    <section class="card card--table" aria-label="Product families">
        <x-backend::filters :action="route('portal.products.index')" :suggestions="route('portal.products.suggestions')" placeholder="Search name or slug">
            <x-backend::filter-select name="department" label="Department" :options="['' => 'All departments'] + $tree->departmentOptions()" />
            <x-backend::filter-select name="category" label="Category" :options="['' => 'All categories', 'none' => 'No category'] + $tree->categoryOptions()" />
            <x-backend::filter-select name="brand" label="Brand" :options="['' => 'All brands', 'none' => 'No brand'] + $brands" />
            <x-backend::filter-select name="status" label="Status" :options="['' => 'All statuses'] + ProductStatus::options()" />
            <x-backend::filter-select name="missing" label="Missing" :options="['' => 'Complete and incomplete', 'image' => 'No images', 'barcode' => 'Item without barcode']" />
        </x-backend::filters>

        <x-backend::list-results>
            @include('backend.products._results')
        </x-backend::list-results>
    </section>
</x-backend::layouts.app>
