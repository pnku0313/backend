<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Facades\Storage;

class BrandCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        return $this->collection->map(function ($brand) {
            return [
                'id' => (int) $brand->id,
                'brand_name' => $brand->brand_name,
                'brand_description' => $brand->brand_description,
                'slug' => $brand->slug,
                'logo' => $brand->logo ? Storage::disk('public')->url($brand->logo) : null,
                'meta_title' => $brand->meta_title,
                'meta_description' => $brand->meta_description,
                'sort_order' => $brand->sort_order,
                'is_active' => (bool) $brand->is_active,
                'menu_status' => (bool) $brand->menu_status,
                'created_at' => $brand->created_at ? $brand->created_at->toDateTimeString() : null,
                'updated_at' => $brand->updated_at ? $brand->updated_at->toDateTimeString() : null,
            ];
        })->toArray();
    }
}
