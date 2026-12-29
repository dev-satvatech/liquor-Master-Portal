{{-- Small version of an image from the media library, or a placeholder. Leave alt empty when the text next to it says the same. --}}
@props(['media' => null, 'alt' => '', 'large' => false])

<span {{ $attributes->class(['thumb', 'thumb--large' => $large]) }}>
    @if ($media)
        <img src="{{ $media->getAvailableUrl(['thumb']) }}" alt="{{ $alt }}" loading="lazy">
    @else
        <x-backend::icon name="image" />
        @if ($alt !== '')
            <span class="sr-only">{{ $alt }}</span>
        @endif
    @endif
</span>
