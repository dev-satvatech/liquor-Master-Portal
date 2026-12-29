@use('App\Support\ImageUpload')
@use('Illuminate\Support\Number')

{{-- Used for product families and for items. --}}
<x-backend::layouts.app :title="'Images of '.$title">
    <x-backend::page-head :title="'Images of '.$title">
        The first image is the main one.
        @can('update', $owner)
            Drag a row by its handle to change the order.
        @endcan
        <x-slot:actions>
            @foreach ($back as $label => $url)
                <x-backend::button variant="secondary" :href="$url">{{ $label }}</x-backend::button>
            @endforeach
        </x-slot:actions>
    </x-backend::page-head>

    @can('update', $owner)
        <section class="card" aria-labelledby="add-title">
            <h2 class="card__title" id="add-title">Add images</h2>
            @if ($images->count() < config('portal.images.max_per_product'))
                <form class="form" method="post" action="{{ route("{$routes}.store", $parameters) }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    <x-backend::file name="images" label="Images" multiple required :max-files="config('portal.images.max_per_upload')" :hint="ImageUpload::hint(multiple: true).' Choose up to '.config('portal.images.max_per_upload').' images at a time.'" />
                    <div class="form__actions">
                        <x-backend::button>Add images</x-backend::button>
                    </div>
                </form>
            @else
                <p class="card__sub">This product has {{ $images->count() }} images, which is the limit. Delete one to add another.</p>
            @endif
        </section>
    @endcan

    <section class="card card--table" aria-label="Images">
        @if ($images->isEmpty())
            <x-backend::empty title="No images yet">Images appear here after they are added.</x-backend::empty>
        @else
            <p class="list-message" data-list-message role="status" hidden></p>
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            @can('update', $owner)
                                <th scope="col" class="col-drag"><span class="sr-only">Move</span></th>
                            @endcan
                            <th scope="col" class="col-thumb">Image</th>
                            <th scope="col">File</th>
                            <th scope="col">Size</th>
                            <th scope="col">Added</th>
                            <th scope="col">Sort order</th>
                            <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody data-sortable>
                        @foreach ($images as $image)
                            <tr data-id="{{ $image->id }}" data-group="images" data-branch="{{ $image->id }}/">
                                @can('update', $owner)
                                    <x-backend::drag-handle :label="$image->name" :data-url="route($routes.'.move', [...$parameters, $image])" />
                                @endcan
                                <td data-label="Image" class="col-thumb">
                                    <a class="thumb-link" href="{{ $image->getAvailableUrl(['large']) }}" target="_blank" rel="noopener" aria-label="Open {{ $image->name }}"><x-backend::thumb :media="$image" large /></a>
                                </td>
                                <td data-label="File">
                                    <span class="cell-strong cell-wrap">{{ $image->name }}</span>
                                    <x-backend::status tone="info" class="main-image">Main</x-backend::status>
                                </td>
                                <td data-label="Size">{{ Number::fileSize($image->size, maxPrecision: 1) }}</td>
                                <td data-label="Added"><x-backend::datetime :value="$image->created_at" /></td>
                                <td data-label="Sort order" data-sort-order>{{ $image->order_column }}</td>
                                <td class="col-action">
                                    @can('update', $owner)
                                        <div class="actions">
                                            <form method="post" action="{{ route("{$routes}.destroy", [...$parameters, $image]) }}" data-confirm="Delete {{ $image->name }}? It also disappears from client websites. This cannot be undone.">
                                                @csrf
                                                @method('delete')
                                                <x-backend::button variant="secondary" size="sm" :aria-label="'Delete '.$image->name">Delete</x-backend::button>
                                            </form>
                                        </div>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-backend::layouts.app>
