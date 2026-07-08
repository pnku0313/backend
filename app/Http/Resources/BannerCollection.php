<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class BannerCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray($request)
    {
        return [
            'data' => $this->collection->map(function ($data) {
                return [
                    'id' => (int) $data->id,
                    'banner_placement' => $data->banner_placement,
                    'banner_image' => $data->banner_image,
                    'target_url' => $data->target_url,
					'position' => $data->position,
                    'is_active' => $data->is_active,
                    'created_at' => $data->created_at,
                    'updated_at' => $data->updated_at,
                ];
            }),
        ];
    }
}
