<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ProductSubCategoryCollection extends ResourceCollection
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
                    'id' => (int) $data->id,
                    'name' => $data->name,
                    'slug' => $data->slug,
                    'description' => $data->description,
                    'product_category_id' => $data->product_category_id ,
                    'created_at' => $data->created_at,
                    'updated_at' => $data->updated_at,
					'parent_category' => $data->parent_category ? [
                        'id' => (int) $data->parent_category->id,
                        'name' => $data->parent_category->name,
                        'slug' => $data->parent_category->slug,
                    ] : null,
                ];
            }),
        ];
    }
}
