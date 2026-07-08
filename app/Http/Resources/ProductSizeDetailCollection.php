<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use App\Models\ProductSize;

class ProductSizeDetailCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $data = isset($this->collection[0]) ? $this->collection[0] : null;

        if (!$data) {
            return [];
        }

        return [
            'id'         => (int) $data->id,
            'name'       => $data->name,
            'status'     => (int) $data->status,
            'created_at' => $data->created_at,
            'updated_at' => $data->updated_at,
        ];
    }

    public function with($request)
    {
        return [
            'success' => true,
            'status'  => 200
        ];
    }
}
