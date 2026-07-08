<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ProductColorDetailCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = isset($this->collection[0]) ? $this->collection[0] : null;

        if (!$data) {
            return [];
        }

        return [
            'id' => (int) $data->id,
            'name' => $data->name,
			'hexa_code' => $data->hexa_code,
			'hexa_code_2' => $data->hexa_code_2,
			'rgb_code' => $data->rgb_code,
			'rgb_code_2' => $data->rgb_code_2,
			'hsv_code' => $data->hsv_code,
			'hsv_code_2' => $data->hsv_code_2,
            'status' => (bool) $data->status,
            'created_at' => $data->created_at,
            'updated_at' => $data->updated_at,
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
