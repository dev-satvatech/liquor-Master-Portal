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
        <x-backend::filters :action="route('portal.departments.index')" placeholder="Search name or slug">
            <x-backend::filter-select name="status" label="Status" :options="['' => 'All statuses', 'active' => 'Active', 'inactive' => 'Inactive']" />
        </x-backend::filters>

        @if ($departments->isEmpty())
            <x-backend::empty title="No departments found">
                {{ request()->anyFilled(['q', 'status']) ? 'Change the search or filters.' : 'Departments appear here after they are added.' }}
            </x-backend::empty>
        @else
            <p class="list-message" data-list-message role="status" hidden></p>
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            @can('create', Department::class)
                                <th scope="col" class="col-drag"><span class="sr-only">Move</span></th>
                            @endcan
                            <th scope="col">Name</th>
                            <th scope="col">Slug</th>
                            <th scope="col">Categories</th>
                            <th scope="col">Product families</th>
                            <th scope="col">Sort order</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody data-sortable>
                        @foreach ($departments as $department)
                            <tr data-id="{{ $department->department_id }}" data-group="departments" data-branch="{{ $department->department_id }}/">
                                @can('update', $department)
                                    <x-backend::drag-handle :label="$department->department_name" :data-url="route('portal.departments.move', $department)" />
                                @endcan
                                <td data-label="Name">
                                    <span class="cell-stack">
                                        <span class="cell-strong">{{ $department->department_name }}</span>
                                        <small>{{ $department->department_short_description }}</small>
                                    </span>
                                </td>
                                <td data-label="Slug">{{ $department->department_slug }}</td>
                                <td data-label="Categories">{{ $department->categories_count }}</td>
                                <td data-label="Product families">{{ $department->product_families_count }}</td>
                                <td data-label="Sort order" data-sort-order>{{ $department->department_sort_order }}</td>
                                <td data-label="Status"><x-backend::status :tone="$department->department_is_active ? 'success' : 'neutral'">{{ $department->department_is_active ? 'Active' : 'Inactive' }}</x-backend::status></td>
                                <td class="col-action">
                                    @can('update', $department)
                                        <div class="actions"><x-backend::button variant="secondary" size="sm" :href="route('portal.departments.edit', $department)" :aria-label="'Edit '.$department->department_name">Edit</x-backend::button></div>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-backend::pagination :paginator="$departments" per-page />
        @endif
    </section>
</x-backend::layouts.app>
