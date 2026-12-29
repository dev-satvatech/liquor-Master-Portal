{{-- Rows and page buttons. Also sent on their own to public/js/live-list.js. --}}
@use('App\Enums\ProductStatus')

@if ($families->isEmpty())
    <x-backend::list-empty title="No product families found">Product families appear here after they are added.</x-backend::list-empty>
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
