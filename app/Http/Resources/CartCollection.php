<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class CartCollection extends ResourceCollection
{
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection->map(function ($cart) {
                $finalTotal = $cart->items->sum('total');

                return [
                    'id' => $cart->id,
                    'user_id' => $cart->user_id,
                    'session_id' => $cart->session_id,
                    'status' => $cart->status,
                    'items' => $cart->items->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'quantity' => $item->quantity,
                            'price' => $item->price,
                            'total' => $item->total,
                            'product' => $item->product ? [
								'id' => $item->product->id,
								'name' => $item->product->name,
								'slug' => $item->product->slug,
								'default_image' => $item->product->default_image 
									? asset('storage/'.$item->product->default_image) 
									: null,
							] : null,


                            'color' => $item->color ? [
								'id'          => $item->color->id,
								'name'        => $item->color->name,
								'hexa_code'   => $item->color->hexa_code,
								'hexa_code_2' => $item->color->hexa_code_2,
								'rgb_code'    => $item->color->rgb_code,
								'rgb_code_2'  => $item->color->rgb_code_2,
								'hsv_code'    => $item->color->hsv_code,
								'hsv_code_2'  => $item->color->hsv_code_2,
								'status'      => $item->color->status,
							] : null,

                            // full size info
                            'size' => $item->size ? [
                                'id' => $item->size->id,
                                'name' => $item->size->name,
                                'status' => $item->size->status,
                            ] : null,
                        ];
                    }),

                    'final_total' => $finalTotal,
                    'created_at' => $cart->created_at->toDateTimeString(),
                    'updated_at' => $cart->updated_at->toDateTimeString(),
                ];
            }),

            'meta' => [
                'total' => $this->total(),
                'per_page' => $this->perPage(),
                'current_page' => $this->currentPage(),
            ]
        ];
    }
}
