<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ProductColorCollection extends ResourceCollection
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
                    'name' => $data->name,
					'hexa_code' => $data->hexa_code,
					'hexa_code_2' => $data->hexa_code_2,
					'rgb_code' => $data->rgb_code,
					'hsv_code' => $data->hsv_code,
                    'status' => (bool) $data->status,
                    'created_at' => $data->created_at,
                    'updated_at' => $data->updated_at,
                ];
            }),
        ];
    }
}
