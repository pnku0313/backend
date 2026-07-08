<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\ProductReview;
use App\Models\Product;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\ProductReviewCollection;
use App\Http\Resources\ProductReviewDetailCollection;
class ProductReviewController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 10 per page

		$query = ProductReview::query();

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('rating_title', 'like', "%{$search}%")
				  ->orWhere('rating_value', 'like', "%{$search}%");
			});
		}

		$reviews = $query->orderBy($sortBy, $sortDir)
						 ->paginate($perPage);

		return new ProductReviewCollection($reviews);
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
		$messages = [
			'product_id.required' => 'Product is required.',
			'product_id.exists'   => 'Selected product does not exist.',
			'rating_value.required' => 'Rating value is required.',
			'rating_value.numeric' => 'Rating value must be a number.',
			'rating_value.min'     => 'Rating value must be at least 1.',
			'rating_value.max'     => 'Rating value must not exceed 5.',
			'rating_title.max'     => 'Rating title cannot be longer than 150 characters.',
			'rating_desc.max'      => 'Rating description cannot be longer than 250 characters.',
		];

		$rules = [
			'product_id'   => 'bail|required|exists:products,id',
			'rating_value' => 'required|numeric|min:1|max:5',
			'rating_title' => 'nullable|string|max:150',
			'rating_desc'  => 'nullable|string|max:250',
			'guest_name'   => 'nullable|string|max:100', // optional for guest users
			'guest_email'  => 'nullable|email|max:100',  // optional for guest users
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status'  => 422,
				'success' => false,
				'errors'  => $validator->errors(),
			], 422);
		}

		$product_id = $request->product_id;

		// Determine if user is logged in or guest
		$userId = auth('api')->check() ? auth('api')->id() : null;
		$isGuest = $userId ? 0 : 1;

		// Create or update the review (for logged-in user)
		$review = ProductReview::updateOrCreate(
			[
				'product_id' => $product_id,
				'user_id'    => $userId, // null for guest
				'is_guest'   => $isGuest,
			],
			[
				'rating_value' => $request->rating_value,
				'rating_title' => $request->rating_title,
				'rating_desc'  => $request->rating_desc,
				'is_active'    => $request->is_active ?? 1,
				'guest_name'   => $request->guest_name ?? null,
				'guest_email'  => $request->guest_email ?? null,
			]
		);

		// Recalculate average rating and total ratings
		$ratings       = ProductReview::where('product_id', $product_id)->where('is_active', 1);
		$averageRating = $ratings->avg('rating_value');
		$totalRatings  = $ratings->count();

		// Update the product with new rating info
		Product::where('id', $product_id)->update([
			'average_rating' => round($averageRating, 2),
			'total_rating'   => $totalRatings,
		]);

		return response()->json([
			'message' => 'Product review submitted successfully!',
			'status'  => 200,
			'success' => true,
			'data'    => [
				'id'             => $review->id,
				'product_id'     => $review->product_id,
				'rating_value'   => $review->rating_value,
				'rating_title'   => $review->rating_title,
				'rating_desc'    => $review->rating_desc,
				'user_id'        => $review->user_id,
				'is_guest'       => $review->is_guest,
				'guest_name'     => $review->guest_name,
				'guest_email'    => $review->guest_email,
				'is_active'      => $review->is_active,
				'average_rating' => round($averageRating, 2),
				'total_ratings'  => $totalRatings,
			],
		], 200);
	}



    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
       return new ProductReviewDetailCollection(ProductReview::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
       return new ProductReviewDetailCollection(ProductReview::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id){
		$messages = [
			'product_id.required' => 'Product is required.',
			'product_id.exists' => 'Selected product does not exist.',
			'rating_value.required' => 'Rating value is required.',
			'rating_value.numeric' => 'Rating value must be a number.',
			'rating_value.between' => 'Rating value must be between 1 and 5.',
			'rating_title.max' => 'Rating title cannot be longer than 150 characters.',
			'rating_desc.max' => 'Rating description cannot be longer than 250 characters.',
		];

		$rules = [
			'product_id'    => 'bail|required|exists:products,id',
			'rating_value'  => 'required|numeric|between:1,5',
			'rating_title'  => 'nullable|string|max:150',
			'rating_desc'   => 'nullable|string|max:250',
			'is_active'     => 'boolean',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status'  => 422,
				'success' => false,
			], 422);
		}

		// Find review owned by the authenticated user (optional security check)
		$review = ProductReview::where('id', $id)
			->where('user_id', auth('api')->id())
			->firstOrFail();

		$review->product_id   = $request->product_id;
		$review->rating_value = $request->rating_value;
		$review->rating_title = $request->rating_title;
		$review->rating_desc  = $request->rating_desc;
		$review->is_active    = $request->is_active ?? $review->is_active;
		$review->save();

		return response()->json([
			'message' => 'Product review updated successfully!',
			'status'  => 200,
			'success' => true,
			'data'    => [
				'id'           => $review->id,
				'product_id'   => $review->product_id,
				'rating_value' => $review->rating_value,
				'rating_title' => $review->rating_title,
				'rating_desc'  => $review->rating_desc,
				'user_id'      => $review->user_id,
				'is_active'    => $review->is_active,
			],
		], 200);
	}


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$product_review = ProductReview::find($id);
		if (!$product_review) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'product review not found.',
			]);
		}
		$product_review->delete();   // then delete
		return response()->json([
			'status' => 200,
			'success' => true,
			'message' => 'product review deleted successfully.',
		]);
	}
	public function updateStatus(Request $request, $id){
    $request->validate([
        'status' => 'required|boolean', // true = active, false = blocked
    ]);

    $review = ProductReview::find($id);

    if (!$review) {
        return response()->json([
            'success' => false,
            'status'  => 404,
            'message' => 'Review not found',
        ], 404);
    }

    $review->is_active = $request->status;
    $review->save();

    return response()->json([
        'success' => true,
        'status'  => 200,
        'message' => $review->is_active ? 'Review activated successfully' : 'Review deactivated successfully',
        'data'    => [
            'id'        => $review->id,
            'product_id'=> $review->product_id,
            'user_id'   => $review->user_id,
            'comment'   => $review->comment ?? null,
            'status'    => $review->is_active ? 'active' : 'inactive',
        ],
    ], 200);
}

	public function bulk_product_review_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:product_reviews,id', // table: product_reviews
		], [
			'ids.required' => 'Please select at least one product review to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more product reviews do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = ProductReview::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} product review(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
