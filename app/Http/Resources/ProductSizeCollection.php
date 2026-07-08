<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ProductSizeCollection extends ResourceCollection
{
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection->map(function ($data) {
                return [
                    'id'         => (int) $data->id,
                    'name'       => $data->name,
                    'status'     => (bool) $data->status,
                    'created_at' => $data->created_at->format('Y-m-d H:i:s'),
                    'updated_at' => $data->updated_at->format('Y-m-d H:i:s'),
                ];
            }),
        ];
    }
}
