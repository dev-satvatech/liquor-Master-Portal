@use('App\Models\Category')

<x-backend::layouts.app title="Categories">
    <x-backend::page-head title="Categories">
        Groups of products inside a department. A category can have subcategories.
        @can('create', Category::class)
            <x-slot:actions>
                <x-backend::button :href="route('portal.categories.create', array_filter(['department' => request()->integer('department')]))"><x-backend::icon name="plus" /> Add category</x-backend::button>
            </x-slot:actions>
        @endcan
    </x-backend::page-head>

    <section class="card card--table" aria-label="Categories">
        <x-backend::filters :action="route('portal.categories.index')" placeholder="Search name or slug">
            <x-backend::filter-select name="department" label="Department" :options="['' => 'All departments'] + $tree->departmentOptions()" />
            <x-backend::filter-select name="parent" label="Parent category" :options="['' => 'All levels', 'none' => 'Top level only'] + $tree->usedParentOptions()" />
            <x-backend::filter-select name="status" label="Status" :options="['' => 'All statuses', 'active' => 'Active', 'inactive' => 'Inactive']" />
        </x-backend::filters>

        @if ($categories->isEmpty())
            <x-backend::empty title="No categories found">
                {{ request()->anyFilled(['q', 'department', 'parent', 'status']) ? 'Change the search or filters.' : 'Categories appear here after they are added.' }}
            </x-backend::empty>
        @else
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Slug</th>
                            <th scope="col">Department</th>
                            <th scope="col">Parent</th>
                            <th scope="col">Subcategories</th>
                            <th scope="col">Product families</th>
                            <th scope="col">Sort order</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td data-label="Name">
                                    <span class="cell-stack">
                                        <span class="cell-strong">{{ $category->category_name }}</span>
                                        <small>{{ $category->category_short_description }}</small>
                                    </span>
                                </td>
                                <td data-label="Slug">{{ $category->category_slug }}</td>
                                <td data-label="Department">{{ $category->department->department_name }}</td>
                                <td data-label="Parent">{{ $tree->label($category->parent_category_id) ?? 'None' }}</td>
                                <td data-label="Subcategories">{{ $category->children_count }}</td>
                                <td data-label="Product families">{{ $category->product_families_count }}</td>
                                <td data-label="Sort order">{{ $category->category_sort_order }}</td>
                                <td data-label="Status"><x-backend::status :tone="$category->category_is_active ? 'success' : 'neutral'">{{ $category->category_is_active ? 'Active' : 'Inactive' }}</x-backend::status></td>
                                <td class="col-action">
                                    @can('update', $category)
                                        <div class="actions"><x-backend::button variant="secondary" size="sm" :href="route('portal.categories.edit', $category)" :aria-label="'Edit '.$category->category_name">Edit</x-backend::button></div>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-backend::pagination :paginator="$categories" />
        @endif
    </section>
</x-backend::layouts.app>
