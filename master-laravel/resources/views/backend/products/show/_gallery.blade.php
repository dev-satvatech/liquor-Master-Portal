@use('App\Support\ImageUpload')

{{-- Images of the product or of one size, with the form to add more. --}}
@php($limit = config('portal.images.max_per_product'))

@if ($images->isNotEmpty() || $fallback)
    <ul class="gallery">
        @foreach ($images as $image)
            <li class="gallery__item">
                <a class="gallery__image" href="{{ $image->getAvailableUrl(['large']) }}" target="_blank" rel="noopener"><img src="{{ $image->getAvailableUrl(['large']) }}" alt="Open {{ $image->name }}" loading="lazy"></a>
                <span class="gallery__caption">
                    <span class="cell-wrap">{{ $image->name }}</span>
                    @if ($loop->first && $loop->count > 1)
                        <x-backend::status tone="info">Main</x-backend::status>
                    @endif
                </span>
                @can('update', $owner)
                    <form method="post" action="{{ route("{$routes}.destroy", [...$parameters, $image]) }}" data-ajax data-busy="Deleting…" data-ajax-confirm="Delete {{ $image->name }}? It also disappears from client websites. This cannot be undone.">
                        @csrf
                        @method('delete')
                        <x-backend::button variant="danger-outline" size="sm" :aria-label="'Delete '.$image->name">Delete</x-backend::button>
                    </form>
                @endcan
            </li>
        @endforeach
        @if ($fallback)
            <li class="gallery__item gallery__item--fallback">
                <span class="gallery__image"><img src="{{ $fallback->getAvailableUrl(['large']) }}" alt="" loading="lazy"></span>
                <span class="gallery__caption">This product has no images of its own. This is the image of a size.</span>
            </li>
        @endif
    </ul>
@endif

@can('update', $owner)
    @if ($images->count() < $limit)
        <form class="dropzone" method="post" action="{{ route("{$routes}.store", $parameters) }}" enctype="multipart/form-data" data-ajax data-upload data-busy="Uploading…" data-max-files="{{ config('portal.images.max_per_upload') }}" data-max-total="{{ ImageUpload::maxTotalBytes() }}">
            @csrf
            <input class="sr-only" id="{{ $scope }}-images" name="images[]" type="file" accept="{{ ImageUpload::ACCEPT }}" multiple aria-describedby="{{ $scope }}-images-hint {{ $scope }}-images-error">
            <label class="btn btn--secondary btn--sm" for="{{ $scope }}-images" data-busy-label>Add images</label>
            <span class="dropzone__text">or drop them here</span>
            <span class="field__error dropzone__error" id="{{ $scope }}-images-error" data-form-message role="alert" hidden></span>
        </form>
    @endif
    <p class="field__hint" id="{{ $scope }}-images-hint">
        {{ $images->count() < $limit ? $hint : "There are {$limit} images, which is the limit. Delete one to add another." }}
        @if ($images->count() > 1)
            <a href="{{ route("{$routes}.index", $parameters) }}">Change the order</a>
        @endif
    </p>
@elseif ($images->isEmpty() && ! $fallback)
    <p class="card__sub">No images yet.</p>
@endcan
