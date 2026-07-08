<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ProductStockAlertCollection extends ResourceCollection
{
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection->map(function ($product) {
                return [
                    'id'     => $product->id,
                    'name'   => $product->name,
                    'slug'   => $product->slug,
                    'image'  => $product->default_image,
                    'stock'  => $product->stock,
                    'brand'  => $product->brand?->brand_name,
                    'season' => $product->season?->name,
                    'fabric' => $product->fabric?->name,

                    // Only variants with stock=0 (due to with() constraint in controller)
                    'variants' => $product->variants->map(fn($variant) => [
                        'id'    => $variant->id,
                        'sku'   => $variant->sku,
                        'stock' => $variant->stock,
                        'color' => $variant->color?->name,
                        'size'  => $variant->size?->name,
                    ]),
                ];
            }),
            'meta' => [
                'count' => $this->count(),
            ]
        ];
    }
}
