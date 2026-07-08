<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class HomeSliderCollection extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'data' => $this->collection->map(function ($data) {
                return [
                    'id' => (int) $data->id,
                    'background_image' => $data->background_image,
                    'background_image_url' => $data->background_image 
                        ? asset('storage/' . $data->background_image) 
                        : null,
                   /*  'top_brands' => $data->top_brands,
                    'best_price' => $data->best_price,
                    'tyre_heading' => $data->tyre_heading,
                    'off' => $data->off, */
                    'is_active' => (bool) $data->is_active,
                    'target_url' => $data->target_url,
                    'button_name' => $data->button_name,
                    'created_at' => $data->created_at,
                    'updated_at' => $data->updated_at,
                ];
            }),
        ];
    }
}
