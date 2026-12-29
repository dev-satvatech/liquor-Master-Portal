@php($inUse = $category->children_count + $category->product_families_count > 0)

<x-backend::layouts.app :title="'Edit '.$category->category_name">
    <x-backend::page-head :title="'Edit '.$category->category_name">
        Last changed: <x-backend::datetime :value="$category->category_updated_at" />
    </x-backend::page-head>

    <section class="card">
        <form class="form" method="post" action="{{ route('portal.categories.update', $category) }}" novalidate>
            @method('put')
            @include('backend.categories._form')
        </form>
    </section>

    @can('delete', $category)
        <section class="card" aria-labelledby="delete-title">
            <div>
                <h2 class="card__title" id="delete-title">Delete category</h2>
                <p class="card__sub">
                    @if ($inUse)
                        This category has {{ $category->children_count }} {{ Str::plural('subcategory', $category->children_count) }} and {{ $category->product_families_count }} {{ Str::plural('product family', $category->product_families_count) }}, so it cannot be deleted. You can make it inactive instead.
                    @else
                        No subcategories or product families use this category. Deleting it cannot be undone.
                    @endif
                </p>
            </div>
            @unless ($inUse)
                <form method="post" action="{{ route('portal.categories.destroy', $category) }}" data-confirm="Delete {{ $category->category_name }}? This cannot be undone.">
                    @csrf
                    @method('delete')
                    <x-backend::button variant="danger">Delete category</x-backend::button>
                </form>
            @endunless
        </section>
    @endcan
</x-backend::layouts.app>
