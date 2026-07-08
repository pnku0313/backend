<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ProductChildCategoryDetailCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray($request)
    {
        $data = isset($this->collection[0]) ? $this->collection[0] : null;

        if (!$data) {
            return [];
        }

        return [
            'id' => (int) $data->id,
            'name' => $data->name,
            'slug' => $data->slug,
            'description' => $data->description,
            'category_id' => $data->category_id,
            'product_category_id' => $data->product_category_id,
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
            'banner' => $data->banner_image ? asset($data->banner_image) : null,
        ];
    }

    public function with($request)
    {
        return [
            'success' => true,
            'status' => 200,
        ];
    }
}
