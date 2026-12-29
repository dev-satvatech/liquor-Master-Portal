<?php

namespace App\Http\Resources\Api;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->category_id,
            'name' => $this->category_name,
            'slug' => $this->category_slug,
            'key' => $this->category_key,
            'path' => $this->category_path,
            'department_id' => $this->department_id,
            'parent_category_id' => $this->parent_category_id,
            'short_description' => $this->category_short_description,
            'description' => $this->category_description,
            'sort_order' => $this->category_sort_order,
        ];
    }
}
