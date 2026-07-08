<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Facades\Storage;

class BrandDetailCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $data = isset($this->collection[0]) ? $this->collection[0] : null;

        if (!$data) {
            return [];
        }

        return [
            'id' => (int) $data->id,
            'brand_name' => $data->brand_name,
            'brand_description' => $data->brand_description,
            'slug' => $data->slug,
            'logo' => $data->logo && Storage::disk('public')->exists($data->logo)
                ? Storage::disk('public')->url($data->logo)
                : null,
            'meta_title' => $data->meta_title,
            'meta_description' => $data->meta_description,
            'sort_order' => $data->sort_order,
            'is_active' => (bool) $data->is_active,
            'menu_status' => (bool) $data->menu_status,
            'created_at' => $data->created_at?->toDateTimeString(),
            'updated_at' => $data->updated_at?->toDateTimeString(),
        ];
    }

    public function with($request)
    {
        return [
            'success' => true,
            'status' => 200
        ];
    }
}
