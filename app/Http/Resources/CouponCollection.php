<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class CouponCollection extends ResourceCollection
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
                    'coupon_name' => $data->coupon_name,
                    'coupon_code' => $data->coupon_code,
                    'discount_value' => (float) $data->discount_value,
                    'discount_type' => $data->discount_type,
                    'date_from' => $data->date_from,
                    'date_to' => $data->date_to,
                    'no_uses_allowed' => $data->no_uses_allowed,
                    'no_of_uses' => $data->no_of_uses,
                    'coupon_type' => $data->coupon_type,
                    'min_amount' => (float) $data->min_amount,
                    'created_at' => $data->created_at,
                    'updated_at' => $data->updated_at,
                ];
            }),
        ];
    }
}
