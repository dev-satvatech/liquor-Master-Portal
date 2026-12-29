<?php

namespace App\Http\Resources\Api;

use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Department
 */
class DepartmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->department_id,
            'name' => $this->department_name,
            'slug' => $this->department_slug,
            'key' => $this->department_key,
            'short_description' => $this->department_short_description,
            'description' => $this->department_description,
            'sort_order' => $this->department_sort_order,
        ];
    }
}
