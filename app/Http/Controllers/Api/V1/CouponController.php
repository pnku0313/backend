<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\ProductCoupon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\CouponCollection;
use App\Http\Resources\CouponDetailCollection;
class CouponController extends Controller
{
    /**
     * Display a listing of the resource.
     */
     public function index(Request $request){
			$search   = $request->get('search');
			$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
			$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
			$perPage  = (int) $request->get('perPage', 10);    // default 20 per page

			$query = ProductCoupon::query();

			if (!empty($search)) {
				$query->where(function ($q) use ($search) {
					$q->where('coupon_name', 'like', "%{$search}%")
					  ->orWhere('coupon_code', 'like', "%{$search}%");
				});
			}

			$coupons = $query->orderBy($sortBy, $sortDir)
							 ->paginate($perPage);

			return new CouponCollection($coupons);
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
			'coupon_name.required' => 'Coupon name is required.',
			'coupon_code.required' => 'Coupon code is required.',
			'discount_value.required' => 'Discount value is required.',
			'discount_value.numeric' => 'Discount value must be a number.',
			'discount_type.required' => 'Discount type is required.',
			'date_from.date' => 'Date from must be a valid date.',
			'date_to.date' => 'Date to must be a valid date.',
			'no_uses_allowed.numeric' => 'No. of uses allowed must be a number.',
			'no_of_uses.numeric' => 'No. of uses must be a number.',
			'min_amount.numeric' => 'Minimum amount must be a number.',
		];

		$rules = [
			'coupon_name' => 'required|string|max:100',
			'coupon_code' => 'required|string|max:100|unique:product_coupons,coupon_code',
			'discount_value' => 'required|numeric',
			'discount_type' => 'required|string|max:100',
			'date_from' => 'nullable|date',
			'date_to' => 'nullable|date',
			'no_uses_allowed' => 'nullable|numeric',
			'no_of_uses' => 'nullable|numeric',
			'coupon_type' => 'nullable|string|max:100',
			'min_amount' => 'nullable|numeric',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$coupon = new ProductCoupon();

		$coupon->coupon_name = $request->coupon_name;
		$coupon->coupon_code = $request->coupon_code;
		$coupon->discount_value = $request->discount_value;
		$coupon->discount_type = $request->discount_type;
		$coupon->date_from = $request->date_from;
		$coupon->date_to = $request->date_to;
		$coupon->no_uses_allowed = $request->no_uses_allowed;
		$coupon->no_of_uses = $request->no_of_uses;
		$coupon->coupon_type = $request->coupon_type;
		$coupon->min_amount = $request->min_amount;

		$coupon->save();

		return response()->json([
			'message' => 'Coupon created successfully.',
			'status' => 201,
			'success' => true,
			'data' => $coupon,
		]);
	}

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
       return new CouponDetailCollection(ProductCoupon::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return new CouponDetailCollection(ProductCoupon::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
   public function update(Request $request, $id){
		$coupon = ProductCoupon::find($id);

		if (!$coupon) {
			return response()->json([
				'message' => 'Coupon not found.',
				'status' => 404,
				'success' => false,
			]);
		}

		$messages = [
			'coupon_name.required' => 'Coupon name is required.',
			'coupon_code.required' => 'Coupon code is required.',
			'discount_value.required' => 'Discount value is required.',
			'discount_value.numeric' => 'Discount value must be a number.',
			'discount_type.required' => 'Discount type is required.',
			'date_from.date' => 'Date from must be a valid date.',
			'date_to.date' => 'Date to must be a valid date.',
			'no_uses_allowed.numeric' => 'No. of uses allowed must be a number.',
			'no_of_uses.numeric' => 'No. of uses must be a number.',
			'min_amount.numeric' => 'Minimum amount must be a number.',
		];

		$rules = [
			'coupon_name' => 'required|string|max:100',
			'coupon_code' => 'required|string|max:100',
			'discount_value' => 'required|numeric',
			'discount_type' => 'required|string|max:100',
			'date_from' => 'nullable|date',
			'date_to' => 'nullable|date',
			'no_uses_allowed' => 'nullable|numeric',
			'no_of_uses' => 'nullable|numeric',
			'coupon_type' => 'nullable|string|max:100',
			'min_amount' => 'nullable|numeric',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$coupon->coupon_name = $request->coupon_name;
		$coupon->coupon_code = $request->coupon_code;
		$coupon->discount_value = $request->discount_value;
		$coupon->discount_type = $request->discount_type;
		$coupon->date_from = $request->date_from;
		$coupon->date_to = $request->date_to;
		$coupon->no_uses_allowed = $request->no_uses_allowed;
		$coupon->no_of_uses = $request->no_of_uses;
		$coupon->coupon_type = $request->coupon_type;
		$coupon->min_amount = $request->min_amount;

		$coupon->save();

		return response()->json([
			'message' => 'Coupon updated successfully.',
			'status' => 200,
			'success' => true,
			'data' => $coupon,
		]);
	}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$product_coupon = ProductCoupon::find($id);
		if (!$product_coupon) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'product coupon not found.',
			]);
		}
		$product_coupon->save();
		$product_coupon->delete();   // then delete
		return response()->json([
			'status' => 200,
			'success' => true,
			'message' => 'product coupon deleted successfully.',
		]);
	}
	
	public function bulk_product_coupon_delete(Request $request){
		
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:product_coupons,id', // adjust table name if different
		], [
			'ids.required' => 'Please select at least one product coupon to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more product coupons do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = ProductCoupon::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success' => true,
			'status'  => 200,
			'message' => "{$count} product coupon(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
