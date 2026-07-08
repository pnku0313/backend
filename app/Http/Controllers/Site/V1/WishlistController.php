<?php

namespace App\Http\Controllers\Site\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ProductWishlist;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\WishlistCollection;
class WishlistController extends Controller
{
    /**
     * Display a listing of the resource.
     */
   public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at');
		$sortDir  = $request->get('sortDir', 'desc');
		$perPage  = (int) $request->get('perPage', 10); // default 10
		$userId   = auth('api')->id();

		$query = ProductWishlist::where('user_id', $userId);

		if (!empty($search)) {
			$query->whereHas('product', function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				  ->orWhere('price', 'like', "%{$search}%");
			});
		}

		$wishlists = $query->orderBy($sortBy, $sortDir)
						   ->paginate($perPage);

		return new WishlistCollection($wishlists);
	}


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request){
		if (!auth('api')->check()) {
			return response()->json([
				'message' => 'Authentication required. Please log in to add items to your wishlist.',
				'status'  => 401,
				'success' => false,
			], 401);
		}

		$rules = [
			'product_id'   => 'required|exists:products,id',
			'color_id'     => 'required|exists:product_colors,id',
			'size_id'      => 'required|exists:product_sizes,id',
			'coupon_code'  => 'nullable|string|max:50|exists:product_coupons,coupon_code',
		];

		$messages = [
			'product_id.exists'  => 'The selected product is invalid.',
			'color_id.exists'    => 'The selected color is invalid.',
			'size_id.exists'     => 'The selected size is invalid.',
			'coupon_code.exists' => 'The entered coupon code is invalid.',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status'  => 422,
				'success' => false,
			], 422);
		}

		DB::beginTransaction();
		try {
			$userId = auth('api')->id();

			// ✅ Check if already in wishlist (based on product + color + size)
			$existing = ProductWishlist::where('user_id', $userId)
				->where('product_id', $request->product_id)
				->where('color_id', $request->color_id)
				->where('size_id', $request->size_id)
				->first();

			if ($existing) {
				return response()->json([
					'message' => 'This product with selected color and size is already in your wishlist.',
					'status'  => 409,
					'success' => false,
				], 409);
			}

			// ✅ Save to wishlist
			$wishlist = new ProductWishlist();
			$wishlist->product_id = $request->product_id;
			$wishlist->color_id   = $request->color_id;
			$wishlist->size_id    = $request->size_id;
			$wishlist->user_id    = $userId;
			$wishlist->save();

			DB::commit();

			return response()->json([
				'message' => 'Product added to wishlist successfully.',
				'status'  => 201,
				'success' => true,
				'data'    => $wishlist
			], 201);

		} catch (\Exception $e) {
			DB::rollBack();
			return response()->json([
				'message' => 'Something went wrong while adding to wishlist.',
				'status'  => 500,
				'success' => false,
				'error'   => $e->getMessage()
			], 500);
		}
	}


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$userId = auth('api')->id();

		$wishlist = ProductWishlist::where('user_id', $userId)
					->where('id', $id)
					->first();

		if (!$wishlist) {
			return response()->json([
				'success' => false,
				'status'  => 404,
				'message' => 'Wishlist item not found.',
			], 404);
		}

		$wishlist->delete();

		return response()->json([
			'success' => true,
			'status'  => 200,
			'message' => 'Wishlist item deleted successfully.',
			'id'      => (int) $id,
		]);
	}

}
