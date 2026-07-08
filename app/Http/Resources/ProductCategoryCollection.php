<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ProductCategoryCollection extends ResourceCollection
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
					'id'          => (int) $data->id,
					'name'        => $data->name,
					'slug'        => $data->slug,
					'description' => $data->description,
					'category_id' => $data->category_id,
					'created_at'  => $data->created_at,
					'updated_at'  => $data->updated_at,
					'parent_category' => $data->subcategories->map(function ($sub) {
						return [
							'id'   => (int) $sub->id,
							'product_category_id'   => (int) $sub->product_category_id ,
							'name' => $sub->name,
							'slug' => $sub->slug,
						];
					}),
				];
			}),
		];
	}

}
