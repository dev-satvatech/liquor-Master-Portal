@use('App\Models\Department')

<x-backend::layouts.app title="Departments">
    <x-backend::page-head title="Departments">
        The top level of the catalog.
        @can('create', Department::class)
            Drag a row by its handle to change the order.
        @endcan
        @can('create', Department::class)
            <x-slot:actions>
                <x-backend::button :href="route('portal.departments.create')"><x-backend::icon name="plus" /> Add department</x-backend::button>
            </x-slot:actions>
        @endcan
    </x-backend::page-head>

    <section class="card card--table" aria-label="Departments">
        <x-backend::filters :action="route('portal.departments.index')" :suggestions="route('portal.departments.suggestions')" placeholder="Search name or slug">
            <x-backend::filter-select name="status" label="Status" :options="['' => 'All statuses', 'active' => 'Active', 'inactive' => 'Inactive']" />
            <x-backend::filter-select name="products" label="Product families" :options="['' => 'With or without products', 'yes' => 'With products', 'no' => 'Without products']" />
        </x-backend::filters>

        <x-backend::list-results>
            @include('backend.departments._results')
        </x-backend::list-results>
    </section>
</x-backend::layouts.app>
