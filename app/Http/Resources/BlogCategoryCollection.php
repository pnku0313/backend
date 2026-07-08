<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class BlogCategoryCollection extends ResourceCollection
{
    public function toArray($request)
    {
       return [
			'data' => $this->collection->map(function ($data) {
				return [
					'id' => (int) $data->id,
					'order' => $data->order,
					'name' => $data->name,
					'slug' => $data->slug,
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
