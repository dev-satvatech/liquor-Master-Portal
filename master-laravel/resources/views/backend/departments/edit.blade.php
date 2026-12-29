@php($inUse = $department->categories_count + $department->product_families_count > 0)

<x-backend::layouts.app :title="'Edit '.$department->department_name">
    <x-backend::page-head :title="'Edit '.$department->department_name">
        Last changed: <x-backend::datetime :value="$department->department_updated_at" />
    </x-backend::page-head>

    <section class="card">
        <form class="form" method="post" action="{{ route('portal.departments.update', $department) }}" novalidate>
            @method('put')
            @include('backend.departments._form')
        </form>
    </section>

    @can('delete', $department)
        <section class="card" aria-labelledby="delete-title">
            <div>
                <h2 class="card__title" id="delete-title">Delete department</h2>
                <p class="card__sub">
                    @if ($inUse)
                        This department has {{ $department->categories_count }} {{ Str::plural('category', $department->categories_count) }} and {{ $department->product_families_count }} {{ Str::plural('product family', $department->product_families_count) }}, so it cannot be deleted. You can make it inactive instead.
                    @else
                        No categories or product families use this department. Deleting it cannot be undone.
                    @endif
                </p>
            </div>
            @unless ($inUse)
                <form method="post" action="{{ route('portal.departments.destroy', $department) }}" data-confirm="Delete {{ $department->department_name }}? This cannot be undone.">
                    @csrf
                    @method('delete')
                    <x-backend::button variant="danger">Delete department</x-backend::button>
                </form>
            @endunless
        </section>
    @endcan
</x-backend::layouts.app>
