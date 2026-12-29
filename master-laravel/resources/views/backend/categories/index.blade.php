@use('App\Models\Category')

<x-backend::layouts.app title="Categories">
    <x-backend::page-head title="Categories">
        Groups of products inside a department.
        @can('create', Category::class)
            Drag a row by its handle to reorder it under the same parent.
        @endcan
        @can('create', Category::class)
            <x-slot:actions>
                <x-backend::button :href="route('portal.categories.create', array_filter(['department' => request()->integer('department')]))" data-list-carry="department"><x-backend::icon name="plus" /> Add category</x-backend::button>
            </x-slot:actions>
        @endcan
    </x-backend::page-head>

    <section class="card card--table" aria-label="Categories">
        <x-backend::filters :action="route('portal.categories.index')" :suggestions="route('portal.categories.suggestions')" placeholder="Search name or slug">
            <x-backend::filter-select name="department" label="Department" :options="['' => 'All departments'] + $tree->departmentOptions()" />
            <x-backend::filter-select name="parent" label="Parent category" :options="['' => 'All levels', 'none' => 'Top level only'] + $tree->usedParentOptions()" />
            <x-backend::filter-select name="status" label="Status" :options="['' => 'All statuses', 'active' => 'Active', 'inactive' => 'Inactive']" />
            <x-backend::filter-select name="products" label="Product families" :options="['' => 'With or without products', 'yes' => 'With products', 'no' => 'Without products']" />
        </x-backend::filters>

        <x-backend::list-results>
            @include('backend.categories._results')
        </x-backend::list-results>
    </section>
</x-backend::layouts.app>
