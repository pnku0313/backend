<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class CategoryTreeCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
       return $this->collection->map(function ($category) {
            return [
                'id'          => (int) $category->id,
                'name'        => $category->name,
                'slug'        => $category->slug,
                // Subcategories with children
                'subcategories' => $category->subcategories->map(function ($sub) {
					
                    return [
                       'id'   => (int) $sub->id,
						'product_category_id'   => (int) $sub->product_category_id,
						'name' => $sub->name,
						'slug' => $sub->slug,
                        // Child categories
                        'children' => $sub->children->map(function ($child) {
                            return [
                                'id'          => (int) $child->id,
                                'name'        => $child->name,
                                'slug'        => $child->slug,
                            ];
                        }),
                    ];
                }),
            ];
        })->toArray();
    }
}
