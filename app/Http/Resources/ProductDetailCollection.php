<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ProductDetailCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $product = $this->collection->first();

        if (!$product) {
            return [];
        }

        return [
            'id'                  => (int) $product->id,
            'name'                => $product->name,
            'slug'                => $product->slug,
            'sku'                 => $product->sku,
            'hsn'                 => $product->hsn,
            'description'         => $product->description,
            'short_description'   => $product->short_description,
            'price'               => $product->cost_price,
            'sale_price'          => $product->sale_price,
            'stock'               => $product->stock,
			'total_stock' => $product->variants()->sum('stock'),
            'video_url'        => $product->video_url,
            'weight'              => $product->weight,
            'height'              => $product->height,
            'width'               => $product->width,
            'length'              => $product->length,
            'status'           => (bool) $product->status,
            'featured'         => (bool) $product->featured,
			'new'              => (bool) $product->new,
			'gst'              =>  $product->gst,
			'gst_type'         => $product->gst_type,
            'sale'             => (bool) $product->sale,
            'top_selling'    => (bool) $product->top_selling,
            'meta_title'          => $product->meta_title,
            'cost_price'          => $product->cost_price,
            'selling_price'          => $product->selling_price,
            'meta_description'    => $product->meta_description,
            'meta_keywords'       => $product->meta_keywords,
            'banner_placement'    => $product->banner_placement,
            'banner_image'        => $product->banner_image,
            'target_url'          => $product->target_url,
			'color_ids'           => $this->decodeJsonColumn($product->color_ids),
            'size_ids'            => $this->decodeJsonColumn($product->size_ids),
            'created_at'          => $product->created_at,
            'updated_at'          => $product->updated_at,
            'default_image' => $product->default_image ? asset('storage/' . $product->default_image) : null,
            // 'tags'                => $product->whenLoaded('tags'),
            // 'head_categories'     => $product->whenLoaded('headCategories'),
            // 'parent_categories'   => $product->whenLoaded('parentCategories'),
            // 'child_categories'    => $product->whenLoaded('childCategories'),
            // 'related_products'    => $product->whenLoaded('relatedProducts'),
            // 'variants'            => $product->whenLoaded('variants'),
			'Review' => $product->review->map(function ($data) {
				return [
					'id'           => (int) $data->id,
					'product_id'   => $data->product_id,
					'rating_value' => $data->rating_value,
					'rating_title' => $data->rating_title,
					'rating_desc'  => $data->rating_desc,
					'user' => $data->user ? [
						'id'       => $data->user->id,
						'name'     => $data->user->name,
						'email'    => $data->user->email,
					] : [
						'id'       => null,
						'name'     => $data->guest_name,
						'email'    => $data->guest_email,
					],
				];
			}),
			'rating_counts' => $product->review->count() 
				? $product->review
					->groupBy('rating_value')
					->mapWithKeys(fn($group, $key) => [$key => $group->count()])
					->toArray() 
				: [],
			'star' => $product->review->avg('rating_value') ? round($product->review->avg('rating_value'), 1) : 0,
			'total_ratings' => $product->review->count(),

			'related_products' => $product->relatedProducts->map(function ($related) {
				return [
					'id' => (int) $related->id,
					'name' => $related->name,
					'slug' => $related->slug,
					'price' => $related->price,
					'default_image' => $related->default_image ? asset('storage/' . $related->default_image) : null,
				];
			}),
            'discount' => $product->discount ? [
                    'id'   => (int) $product->discount->id,
                    'name' => $product->discount->amount,
                ] : null,
                    
            'season' => $product->season ? [
                    'id'   => (int) $product->season->id,
                    'name' => $product->season->name,
                ] : null,
            'brand' => $product->brand ? [
                    'id'   => (int) $product->brand->id,
                    'name' => $product->brand->brand_name,
                ] : null,
            'fabric' => $product->fabric ? [
                    'id'   => (int) $product->fabric->id,
                    'name' => $product->fabric->name,
                ] : null,
            'tags' => $product->tags->map(function ($category) {
                return [
                    'id' => (int) $category->id,
                    'name' => $category->name,
                ];
            }),
            'head_categories' => $product->headCategories->map(function ($category) {
                return [
                    'id' => (int) $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                ];
            }),
            'parent_categories'   => $product->parentCategories->map(function ($category) {
                return [
                    'id' => (int) $category->id,
                    'name' => $category->name,
					'product_category_id' => $category->product_category_id,
					'slug' => $category->slug,
					
                ];
            }),
            /* 'child_categories'    => $product->childCategories->map(function ($category) {
                return [
                    'id' => (int) $category->id,
                    'name' => $category->name,
					'product_category_id' => $category->product_category_id,
					
                ];
            }), */
            'child_categories'    => $product->childCategories->map(function ($category) {
                return [
                    'id' => (int) $category->id,
                    'name' => $category->name,
					'product_category_id' => $category->product_category_id,
					'product_subcategory_id' => $category->product_subcategory_id,
					'slug' => $category->slug,
                ];
            }),
			 'images'              => $this->formatImages($product->id),
            'variants' => $product->variants->map(function ($variant) {
                return [
                    'id'         => (int) $variant->id,
                    'color_id'        => $variant->color->id,
					'color_name'        => $variant->color->name,
                    'color_code'        => $variant->color->hexa_code,
					'color_code_2'        => $variant->color->hexa_code_2,
				// 	'rgb_code'        => $variant->color->rgb_code,
				// 	'rgb_code_2'        => $variant->color->rgb_code_2,
				// 	'hsv_code'        => $variant->color->hsv_code,
				// 	'hsv_code_2'        => $variant->color->hsv_code_2,
                    'size_id'      => $variant->size?->id,
					'size_name'      => $variant->size?->name,
                    'stock'      => $variant->stock,
					'status'      => $variant->status,
                    'created_at' => $variant->created_at,
                    'updated_at' => $variant->updated_at,
					'variant_default_image' => $variant->variant_default_image,
					'variant_images'     => $variant->images->map(function ($image) {
						return [
							'id'         => (int) $image->id,
							'path'       => asset('storage/' . $image->image),
							'alt_text'   => $image->alt_text,
							'is_default' => (bool) $image->is_default,
						];
					}),
                ];
            }),
            'Review' => $product->review->map(function ($data) {
                return [
                    'id' => (int) $data->id,
                    'product_id' => $data->product_id,
                    'rating_value' => $data->rating_value,
                    'rating_title' => $data->rating_title,
                    'rating_desc' => $data->rating_desc,
                ];
            }),


        ];
    }
	protected function formatImages(int $productId): array
	{
		$images = ProductImage::where('product_id', $productId)->get();

		if ($images->isEmpty()) {
			return [];
		}

		return $images->map(function ($image, $index) {
			return [
				'id'            => $image->id,
				'product_id'    => $image->product_id,
				'path_original' => asset('storage/' . $image->image_path),
				'alt_text'      => $image->alt_text ?? null,
				'is_primary'    => (bool) $image->is_primary,
			];
		})->values()->all();
	}
	private function decodeJsonColumn($value): array{
        if (empty($value)) {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }
    public function with($request)
    {
        return [
            'success' => true,
            'status' => 200,
        ];
    }
}
