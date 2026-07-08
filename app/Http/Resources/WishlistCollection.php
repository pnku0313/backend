<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use App\Http\Resources\PageListCollection;
use App\Http\Resources\ProductSizeCollection;
use App\Http\Resources\UserProfileDetailCollection;
use App\Http\Resources\ProductColorCollection;
use App\Models\User;
use App\Models\ProductColor;
use App\Models\ProductSize;
use App\Models\Product;
class WishlistCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray($request)
    {
        return [
            'data' => $this->collection->map(function ($wishlist) {
                return [
                    'id'         => (int) $wishlist->id,
                    'user_id'    => (int) $wishlist->user_id,
                    'product_id' => (int) $wishlist->product_id,
                    'color_id'   => $wishlist->color_id,
                    'size_id'    => $wishlist->size_id,
                    'created_at' => $wishlist->created_at,
                    'updated_at' => $wishlist->updated_at,
					
					//'users' => $this->user($wishlist->user_id),
					'products' => $this->product($wishlist->product_id),
					'size' => $this->size($wishlist->size_id),
					'colors' => $this->color($wishlist->color_id),
                ];
            }),
        ];
    }
	protected function user($id){
      return new UserProfileDetailCollection(User::where('id',$id)->get());
    }
	protected function product($id){
      return new PageListCollection(Product::where('id',$id)->get());
    }
	protected function size($id){
      return new ProductSizeCollection(ProductSize::where('id',$id)->get());
    }
	protected function color($id){
      return new ProductColorCollection(ProductColor::where('id',$id)->get());
    }
}
