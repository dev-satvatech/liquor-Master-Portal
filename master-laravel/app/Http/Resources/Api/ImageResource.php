<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The original file is not offered: a photo can contain the location where it was taken.
 *
 * @mixin Media
 */
class ImageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'thumb_url' => $this->getFullUrl('thumb'),
            'large_url' => $this->getFullUrl('large'),
        ];
    }
}
