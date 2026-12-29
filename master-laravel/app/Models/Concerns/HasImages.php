<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Several images in a chosen order. The first one is the main image.
 */
trait HasImages
{
    use HasCatalogMedia;

    /**
     * @return MorphMany<Media, $this>
     */
    public function images(): MorphMany
    {
        return $this->media()->where('collection_name', 'images')->orderBy('order_column')->orderBy('id');
    }

    /**
     * @return MorphOne<Media, $this>
     */
    public function mainImage(): MorphOne
    {
        return $this->morphOne(Media::class, 'model')->ofMany(
            ['order_column' => 'min', 'id' => 'min'],
            fn (Builder $query) => $query->where('collection_name', 'images'),
        );
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images');
    }
}
