<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Facades\Storage;

class BannerDetailCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $data = isset($this->collection[0]) ? $this->collection[0] : null;

        if (!$data) {
            return [];
        }

        return [
            'id' => (int) $data->id,
            'banner_placement' => $data->banner_placement,
            'banner_image' => $data->banner_image && Storage::disk('public')->exists($data->banner_image)
                ? Storage::disk('public')->url($data->banner_image)
                : null,
            'target_url' => $data->target_url,
            'is_active' => (bool) $data->is_active,
			'position' => $data->position,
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
