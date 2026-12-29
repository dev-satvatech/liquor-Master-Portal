<?php

namespace App\Http\Resources\Api;

use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The license field is not sent, because it may hold internal notes.
 *
 * @mixin Brand
 */
class BrandResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->brand_id,
            'name' => $this->brand_name,
            'slug' => $this->brand_slug,
            'founded' => $this->brand_since,
            'website' => $this->brand_website,
            'short_description' => $this->brand_short_description,
            'description' => $this->brand_description,
            'logo' => $this->logo ? ImageResource::make($this->logo) : null,
        ];
    }
}
