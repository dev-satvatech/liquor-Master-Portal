<?php

namespace App\Models\Concerns;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Images in the shared media library. Every image also gets a small and a large WebP version.
 */
trait HasCatalogMedia
{
    use InteractsWithMedia;

    /**
     * The package deletes the files before the record. Here they are deleted
     * after it, so a delete that the database refuses does not lose images.
     */
    public static function bootHasCatalogMedia(): void
    {
        static::deleted(fn (self $model) => $model->media()->get()->each(fn (Media $media) => $media->delete()));
    }

    public function initializeHasCatalogMedia(): void
    {
        $this->deletePreservingMedia = true;
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->fit(Fit::Max, 300, 300)->format('webp');
        $this->addMediaConversion('large')->fit(Fit::Max, 1200, 1200)->format('webp');
    }
}
