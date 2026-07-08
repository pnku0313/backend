<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Product;
use Illuminate\Http\Resources\Json\ResourceCollection;
use App\Http\Resources\ProductListCollection;
use App\Http\Resources\UserProfileDetailCollection;
class ProductReviewCollection extends ResourceCollection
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
                    'product_id' => $data->product_id,
                    'rating_value' => $data->rating_value,
                    'rating_title' => $data->rating_title,
                    'rating_desc' => $data->rating_desc,
                    'user_id' => $data->user_id,
                    'is_active' => $data->is_active,
					'created_at' => $data->created_at,
					'updated_at' => $data->updated_at,
					'user'         => $this->getUserDetail($data),
					'product' => $this->shop($data->product_id),
					'detail_links' => [
                    'single_product_review' => route('product-reviews.show', $data->id),
    
                    ]
                ];
            }),
        ];
    }
	
	protected function getUserDetail($review){
		if ($review->user) {
			return new UserProfileDetailCollection(collect([$review->user]));
		} else {
			return [
				'id'    => null,
				'name'  => $review->guest_name,
				'email' => $review->guest_email,
			];
		}
	}

	protected function shop($id)
	{
	 return new ProductListCollection(Product::where('id',$id)->get());
	}
	
	public function with($request)
    {
        return [
            'success' => true,
            'status' => 200,
        ];
    }
}
