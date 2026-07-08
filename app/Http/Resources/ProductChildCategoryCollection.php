<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ProductChildCategoryCollection extends ResourceCollection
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
					'product_subcategory_id' => $data->product_subcategory_id,
                    'created_at' => $data->created_at,
                    'updated_at' => $data->updated_at,
					'parent_category' => $data->parent_category ? [
                        'id' => (int) $data->parent_category->id,
                        'name' => $data->parent_category->name,
                        'slug' => $data->parent_category->slug,
                    ] : null,
					'child_category' => $data->child_category ? [
                        'id' => (int) $data->child_category->id,
                        'name' => $data->child_category->name,
                        'slug' => $data->child_category->slug,
                    ] : null,
                ];
            }),
        ];
    }
}
