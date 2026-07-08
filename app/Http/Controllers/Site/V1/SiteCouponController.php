<?php

namespace App\Http\Controllers\Site\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\ProductCoupon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\CartCollection;
class SiteCouponController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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
		$rules = [
        'cart_id'     => 'required|exists:carts,id',
        'coupon_code' => 'required|string|max:100|exists:product_coupons,coupon_code',
		];

		$validator = Validator::make($request->all(), $rules);
		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status'  => 422,
				'success' => false,
			], 422);
		}

		try {
			$cart = Cart::with('items')->find($request->cart_id);

			if (!$cart || $cart->items->isEmpty()) {
				return response()->json([
					'message' => 'Cart is empty.',
					'status'  => 404,
					'success' => false,
				], 404);
			}

			$cartTotal = $cart->items->sum('total');

			// Get coupon details
			$coupon = ProductCoupon::where('coupon_code', $request->coupon_code)->first();

			// 🔹 Validation 1: Date validity
			$today = now()->format('Y-m-d');
			if ($coupon->date_from && $today < $coupon->date_from) {
				return response()->json([
					'message' => 'Coupon is not active yet.',
					'status'  => 400,
					'success' => false,
				], 400);
			}
			if ($coupon->date_to && $today > $coupon->date_to) {
				return response()->json([
					'message' => 'Coupon has expired.',
					'status'  => 400,
					'success' => false,
				], 400);
			}
			// 🔹 Validation 2: Minimum cart amount
			if ($coupon->min_amount && $cartTotal < $coupon->min_amount) {
				return response()->json([
					'message' => "Minimum cart amount required to use this coupon is {$coupon->min_amount}.",
					'status'  => 400,
					'success' => false,
				], 400);
			}

			// 🔹 Validation 3: Usage limit
			if ($coupon->no_uses_allowed !== null) {
				if ((int)$coupon->no_of_uses >= (int)$coupon->no_uses_allowed) {
					return response()->json([
						'message' => 'Coupon usage limit has been reached.',
						'status'  => 400,
						'success' => false,
					], 400);
				}
			}

			// 🔹 Validation 4: Check if already applied to this cart
			if ($cart->applied_coupon && $cart->applied_coupon === $coupon->coupon_code) {
				return response()->json([
					'message' => 'This coupon has already been applied to the cart.',
					'status'  => 400,
					'success' => false,
				], 400);
			}

			// ✅ Calculate discount
			$discountAmount = 0;
			if ($coupon->discount_type === 'percentage') {
				$discountAmount = ($cartTotal * $coupon->discount_value) / 100;
			} elseif ($coupon->discount_type === 'flat') {
				$discountAmount = $coupon->discount_value;
			}

			// Ensure discount is not more than cart total
			$discountAmount = min($discountAmount, $cartTotal);

			// Final amount
			$finalAmount = $cartTotal - $discountAmount;

			// Save in cart
			$cart->total_amount    = $cartTotal;
			$cart->discount_amount = $discountAmount;
			$cart->final_amount    = $finalAmount;
			$cart->applied_coupon  = $coupon->coupon_code;
			$cart->save();

			// Increment coupon usage count
			$coupon->no_of_uses = (int)$coupon->no_of_uses + 1;
			$coupon->save();

			return response()->json([
				'message' => 'Coupon applied successfully.',
				'status'  => 200,
				'success' => true,
				'data'    => [
					'cart_total'     => $cartTotal,
					'discount'       => $discountAmount,
					'final_total'    => $finalAmount,
					'applied_coupon' => $coupon->coupon_code
				],
			], 200);

		} catch (\Exception $e) {
			return response()->json([
				'message' => 'Error: ' . $e->getMessage(),
				'status'  => 500,
				'success' => false,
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
    public function destroy(string $id)
    {
        //
    }
}
