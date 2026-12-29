@use('App\Models\Category')

<x-backend::layouts.app title="Categories">
    <x-backend::page-head title="Categories">
        Groups of products inside a department.
        @can('create', Category::class)
            Drag a row by its handle to reorder it under the same parent.
        @endcan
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
            <p class="list-message" data-list-message role="status" hidden></p>
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            @can('create', Category::class)
                                <th scope="col" class="col-drag"><span class="sr-only">Move</span></th>
                            @endcan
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
                    <tbody data-sortable>
                        @foreach ($categories as $category)
                            <tr data-id="{{ $category->category_id }}" data-group="{{ $category->department_id }}/{{ $category->parent_category_id }}" data-branch="{{ $category->department_id }}/{{ $category->category_path }}/">
                                @can('update', $category)
                                    <x-backend::drag-handle :label="$category->category_name" :data-url="route('portal.categories.move', $category)" />
                                @endcan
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
                                <td data-label="Sort order" data-sort-order>{{ $category->category_sort_order }}</td>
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
            <x-backend::pagination :paginator="$categories" per-page />
        @endif
    </section>
</x-backend::layouts.app>
