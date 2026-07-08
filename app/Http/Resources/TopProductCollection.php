<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class TopProductCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection->map(function ($data) {
                return [
                    'product_id'   => $data->product_id,
                    'product_name' => $data->product->name ?? 'N/A',
                    'total_qty'    => $data->total_qty,
                    'total_sales'  => $data->total_sales,
                ];
            }),
        ];
    }
}
