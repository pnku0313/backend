<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ProductCollection extends ResourceCollection
{
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection->map(function ($product) {

                return [
                    'id'                  => (int) $product->id,
                    'name'                => $product->name,
                    'slug'                => $product->slug,
                    'sku'                 => $product->sku,
                    'hsn'                 => $product->hsn,
                    'description'         => $product->description,
                    'short_description'   => $product->short_description,
                    'price'               => $product->cost_price,
                    'selling_price'       => $product->selling_price,
                    'stock'               => $product->stock,
                    'total_stock'         => $product->variants()->sum('stock'),
                    'stock_status'        => $product->stock_status,
                    'weight'              => $product->weight,
                    'height'              => $product->height,
                    'gst_type'            => $product->gst_type,
                    'width'               => $product->width,
                    'length'              => $product->length,
                    'is_active'           => (bool) $product->status,
                    'is_featured'         => (bool) $product->is_featured,
                    'is_sale'             => (bool) $product->is_sale,
                    'is_special_offer'    => (bool) $product->is_special_offer,
                    'meta_title'          => $product->meta_title,
                    'meta_description'    => $product->meta_description,
                    'meta_keywords'       => $product->meta_keywords,
                    'banner_placement'    => $product->banner_placement,
                    'banner_image'        => $product->banner_image,
                    'target_url'          => $product->target_url,
                    'default_image'       => asset('storage/' . $product->default_image),
                    'created_at'          => $product->created_at,
                    'updated_at'          => $product->updated_at,

                    // Product Images
                    'images' => $this->formatImages($product->images),

                    // Head Categories
                    'categories' => $product->headCategories->map(function ($category) {
                        return [
                            'id'   => $category->id,
                            'name' => $category->name,
                        ];
                    }),

                    // Parent/Sub Categories
                    'sub_categories' => $product->parentCategories->map(function ($subcategory) {
                        return [
                            'id'   => $subcategory->id,
                            'name' => $subcategory->name,
                        ];
                    }),

                    // Child Categories
                    'child_categories' => $product->childCategories->map(function ($childCategory) {
                        return [
                            'id'   => $childCategory->id,
                            'name' => $childCategory->name,
                        ];
                    }),

                ];
            }),
        ];
    }

	protected function formatImages($images): array
	{
		return collect($images)->map(function ($value, $index) {
			return [
				'id'            => $index, // fake id since it's not from DB
				'product_id'    => null,
				'path_original' => asset('storage/products/' . $value),
				'alt_text'      => null,
				'is_primary'    => $index === 0, // first one as default
			];
		})->values()->all();
	}

}
