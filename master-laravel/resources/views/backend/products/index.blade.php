@use('App\Enums\ProductStatus')
@use('App\Models\ProductFamily')

<x-backend::layouts.app title="Product families">
    <x-backend::page-head title="Product families">
        Listed by name. A product family groups every size and pack of one product.
        @can('create', ProductFamily::class)
            <x-slot:actions>
                <x-backend::button :href="route('portal.products.create', array_filter(['department' => request()->integer('department')]))"><x-backend::icon name="plus" /> Add product family</x-backend::button>
            </x-slot:actions>
        @endcan
    </x-backend::page-head>

    <section class="card card--table" aria-label="Product families">
        <x-backend::filters :action="route('portal.products.index')" placeholder="Search name or slug">
            <x-backend::filter-select name="department" label="Department" :options="['' => 'All departments'] + $tree->departmentOptions()" />
            <x-backend::filter-select name="category" label="Category" :options="['' => 'All categories', 'none' => 'No category'] + $tree->categoryOptions()" />
            <x-backend::filter-select name="brand" label="Brand" :options="['' => 'All brands', 'none' => 'No brand'] + $brands" />
            <x-backend::filter-select name="status" label="Status" :options="['' => 'All statuses'] + ProductStatus::options()" />
            <x-backend::filter-select name="missing" label="Missing" :options="['' => 'Complete and incomplete', 'image' => 'No images', 'barcode' => 'Item without barcode']" />
        </x-backend::filters>

        @if ($families->isEmpty())
            <x-backend::empty title="No product families found">
                {{ request()->anyFilled(['q', 'department', 'category', 'brand', 'status', 'missing']) ? 'Change the search or filters.' : 'Product families appear here after they are added.' }}
            </x-backend::empty>
        @else
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th scope="col" class="col-thumb">Images</th>
                            <th scope="col">Name</th>
                            <th scope="col">Department</th>
                            <th scope="col">Category</th>
                            <th scope="col">Brand</th>
                            <th scope="col">Items</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($families as $family)
                            <tr>
                                <td data-label="Images" class="col-thumb"><a class="thumb-link" href="{{ route('portal.products.images.index', $family) }}" aria-label="Images of {{ $family->product_family_name }} ({{ $family->images_count }})"><x-backend::thumb :media="$family->mainImage" /><span>{{ $family->images_count }}</span></a></td>
                                <td data-label="Name">
                                    <span class="cell-stack">
                                        <a class="cell-strong" href="{{ route('portal.products.show', $family) }}">{{ $family->product_family_name }}</a>
                                        <small>{{ $family->product_family_slug }}</small>
                                    </span>
                                </td>
                                <td data-label="Department">{{ $family->department->department_name }}</td>
                                <td data-label="Category">{{ $tree->label($family->category_id) ?? '—' }}</td>
                                <td data-label="Brand">{{ $family->brand?->brand_name ?? '—' }}</td>
                                <td data-label="Items"><a class="cell-link" href="{{ route('portal.products.items.index', $family) }}" aria-label="Items of {{ $family->product_family_name }}">{{ $family->items_count }} {{ Str::plural('item', $family->items_count) }}</a></td>
                                <td data-label="Status"><x-backend::status :tone="$family->product_family_status === ProductStatus::Published ? 'success' : 'neutral'">{{ $family->product_family_status->name }}</x-backend::status></td>
                                <td class="col-action">
                                    @can('update', $family)
                                        <div class="actions"><x-backend::button variant="secondary" size="sm" :href="route('portal.products.show', $family)" :aria-label="'Edit '.$family->product_family_name">Edit</x-backend::button></div>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-backend::pagination :paginator="$families" per-page />
        @endif
    </section>
</x-backend::layouts.app>
