<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Setting;
use Illuminate\Support\Str;
use App\Models\ProductVariant;
use App\Models\ProductCoupon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\CartCollection;

class CartController extends Controller{
    /**
     * Display a listing of the resource.
     */
   public function index(Request $request){
    $userId     = auth('api')->id(); // null for guests
    $guestToken = $request->header('guest_token') ?? $request->guest_token;
    $search     = $request->get('search');
    $sortBy     = $request->get('sortBy', 'created_at');
    $sortDir    = $request->get('sortDir', 'desc');
    $perPage    = (int) $request->get('perPage', 10);

    $query = Cart::with(['items.product', 'items.color', 'items.size'])
        ->where('status', 'active')
        ->when($userId, function ($q) use ($userId) {
            $q->where('user_id', $userId);
        }, function ($q) use ($guestToken) {
            $q->where('guest_token', $guestToken);
        });

    // 🔍 search inside product name
    if (!empty($search)) {
        $query->whereHas('items.product', function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%");
        });
    }

    $carts = $query->orderBy($sortBy, $sortDir)->paginate($perPage);

    return new CartCollection($carts);
}





    /**
     * Add item to cart.
     */
    public function store(Request $request){
    $rules = [
        'product_id'  => 'required|exists:products,id',
        'color_id'    => 'required|exists:product_colors,id',
        'size_id'     => 'required|exists:product_sizes,id',
        'quantity'    => 'required|integer|min:1',
        'coupon_code' => 'nullable|string|max:50|exists:product_coupons,coupon_code',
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
        $userId     = auth('api')->id();
        $guestToken = $request->header('guest_token') ?? $request->guest_token;

        if (!$userId && !$guestToken) {
            // Generate a temporary token if frontend didn't send one
            $guestToken = Str::uuid()->toString();
        }

        // 🔹 Resolve product variant
        $variant = ProductVariant::where('product_id', $request->product_id)
                    ->where('color_id', $request->color_id)
                    ->where('size_id', $request->size_id)
                    ->first();

        if (!$variant) {
            return response()->json([
                'message' => 'Product variant not found.',
                'status'  => 404,
                'success' => false,
            ], 404);
        }

        if ($variant->stock < $request->quantity) {
            return response()->json([
                'message' => 'Not enough stock available.',
                'status'  => 422,
                'success' => false,
            ], 422);
        }

        // 🔹 Get or create cart for user or guest
        $cart = Cart::firstOrCreate(
            [
                'user_id'     => $userId,
                'guest_token' => $userId ? null : $guestToken,
                'status'      => 'active',
            ],
            [
                'total_amount'    => 0,
                'discount_amount' => 0,
                'final_amount'    => 0,
            ]
        );

        // 🔹 Add or update cart item
        $cartItem = CartItem::firstOrNew([
            'cart_id'    => $cart->id,
            'product_id' => $request->product_id,
            'color_id'   => $request->color_id,
            'size_id'    => $request->size_id,
        ]);

        $newQuantity = ($cartItem->exists ? $cartItem->quantity : 0) + $request->quantity;

        if ($variant->stock < $newQuantity) {
            return response()->json([
                'message' => 'Not enough stock for total quantity.',
                'status'  => 422,
                'success' => false,
            ], 422);
        }

        $unitPrice   = $variant->product->selling_price;
        $subtotal    = $unitPrice * $request->quantity;
        $discountAmt = $this->calculateDiscounts($variant, $subtotal, $request->coupon_code);
        $finalTotal  = max(0, $subtotal - $discountAmt);
        $finalUnit   = round($finalTotal / $request->quantity, 2);

        $cartItem->quantity = $newQuantity;
        $cartItem->price    = $finalUnit;
        $cartItem->total    = $finalUnit * $newQuantity;
        $cartItem->save();

        // 🔹 Recalculate full cart totals
        $cartTotals = $cart->items()->with('product')->get()->reduce(function ($carry, $item) use ($request) {
            $variantItem = ProductVariant::where('product_id', $item->product_id)
                ->where('color_id', $item->color_id)
                ->where('size_id', $item->size_id)
                ->first();

            if (!$variantItem) return $carry;

            $subtotal = $item->quantity * $variantItem->product->selling_price;
            $discount = $this->calculateDiscounts($variantItem, $subtotal, $request->coupon_code);

            $carry['total']    += $subtotal;
            $carry['discount'] += $discount;
            return $carry;
        }, ['total' => 0, 'discount' => 0]);

        $cart->total_amount    = $cartTotals['total'];
        $cart->discount_amount = $cartTotals['discount'];
        $cart->final_amount    = max(0, $cartTotals['total'] - $cartTotals['discount']);
        $cart->save();

        DB::commit();

        $user = auth('api')->user();

        return response()->json([
            'message'     => 'Product added to cart successfully.',
            'status'      => 201,
            'success'     => true,
            'data'        => $cart->load('items.product', 'items.color', 'items.size'),
            'cart_count'  => $cart->items->count(),
            'guest_token' => $guestToken, // frontend must save this
            'wishlist'    => $user ? $user->wishlist()->count() : 0,
        ], 201);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'message' => 'Error: ' . $e->getMessage(),
            'status'  => 500,
            'success' => false,
        ], 500);
    }
}




    /**
     * Update cart item quantity.
     */
    public function update(Request $request, $id){
		$rules = ['quantity' => 'required|integer|min:1'];
		$validator = Validator::make($request->all(), $rules);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status'  => 422,
				'success' => false,
			], 422);
		}

		DB::beginTransaction();
		try {
			$cartItem = CartItem::with('cart')->findOrFail($id);
			$cart     = $cartItem->cart;

			/**
			 * 🔒 Ownership check (user or guest)
			 */
			if (auth('api')->check()) {
				if ($cart->user_id !== auth('api')->id()) {
					return response()->json([
						'message' => 'Unauthorized access.',
						'status'  => 403,
						'success' => false,
					], 403);
				}
			} else {
				$guestToken = $request->header('guest_token') ?? $request->guest_token;
				if (!$guestToken || $cart->guest_token !== $guestToken) {
					return response()->json([
						'message' => 'Unauthorized access.',
						'status'  => 403,
						'success' => false,
					], 403);
				}
			}

			/**
			 * 🔹 Resolve product variant
			 */
			$variant = ProductVariant::where('product_id', $cartItem->product_id)
				->where('color_id', $cartItem->color_id)
				->where('size_id', $cartItem->size_id)
				->first();

			if (!$variant) {
				return response()->json([
					'message' => 'Product variant not found.',
					'status'  => 404,
					'success' => false,
				], 404);
			}

			/**
			 * 🔹 Stock check
			 */
			if ($variant->stock < $request->quantity) {
				return response()->json([
					'message' => 'Not enough stock available.',
					'status'  => 422,
					'success' => false,
				], 422);
			}

			/**
			 * 🔹 Price calculation
			 */
			$subtotal        = $variant->product->selling_price * $request->quantity;
			$discountAmount  = $this->calculateDiscounts($variant, $subtotal);
			$finalTotal      = max(0, $subtotal - $discountAmount);
			$finalUnitPrice  = round($finalTotal / $request->quantity, 2);

			/**
			 * 🔹 Update cart item
			 */
			$cartItem->update([
				'quantity' => $request->quantity,
				'price'    => $finalUnitPrice,
				'total'    => $finalTotal,
			]);

			/**
			 * 🔹 Recalculate full cart totals
			 */
			$cartItems     = $cart->items()->with('product')->get();
			$cartTotal     = 0;
			$totalDiscount = 0;

			foreach ($cartItems as $item) {
				$variantItem = ProductVariant::where('product_id', $item->product_id)
					->where('color_id', $item->color_id)
					->where('size_id', $item->size_id)
					->first();

				if (!$variantItem) {
					continue;
				}

				$sub = $item->quantity * $variantItem->product->selling_price;
				$dis = $this->calculateDiscounts($variantItem, $sub);

				$cartTotal     += $item->total;
				$totalDiscount += $dis;
			}

			$cart->update([
				'total_amount'    => $cartTotal,
				'discount_amount' => $totalDiscount,
				'final_amount'    => max(0, $cartTotal - $totalDiscount),
			]);

			DB::commit();

			return response()->json([
				'message' => 'Cart item updated successfully.',
				'status'  => 200,
				'success' => true,
				'data'    => $cart->load('items.product', 'items.color', 'items.size'),
			], 200);

		} catch (\Exception $e) {
			DB::rollBack();
			return response()->json([
				'message' => 'Error: ' . $e->getMessage(),
				'status'  => 500,
				'success' => false,
			], 500);
		}
	}



    /**
     * Remove cart item.
     */
    public function destroy(Request $request, $id){
    DB::beginTransaction();

    try {
        $cartItem = CartItem::with('cart')->findOrFail($id);

        $cart = $cartItem->cart;
        if (!$cart) {
            return response()->json([
                'message' => 'Cart not found for this item.',
                'status'  => 404,
                'success' => false,
            ], 404);
        }

        // 🔒 Ownership check (authenticated user or guest)
        $userId = auth('api')->id();
        $guestToken = $request->header('guest_token') ?? $request->guest_token;

        if ($userId) {
            if ($cart->user_id !== $userId) {
                return response()->json([
                    'message' => 'Unauthorized to delete this cart item.',
                    'status'  => 403,
                    'success' => false,
                ], 403);
            }
        } else {
            if (!$guestToken || $cart->guest_token !== $guestToken) {
                return response()->json([
                    'message' => 'Unauthorized to delete this cart item.',
                    'status'  => 403,
                    'success' => false,
                ], 403);
            }
        }

        // 🔹 Delete the cart item
        $cartItem->delete();

        // 🔹 Recalculate cart totals
        $cartItems     = $cart->items()->with('product')->get();
        $cartTotal     = 0;
        $totalDiscount = 0;

        foreach ($cartItems as $item) {
            $variantItem = ProductVariant::where('product_id', $item->product_id)
                ->where('color_id', $item->color_id)
                ->where('size_id', $item->size_id)
                ->first();

            if ($variantItem) {
                $sub = $item->quantity * $variantItem->product->selling_price;
                $dis = $this->calculateDiscounts($variantItem, $sub);

                $cartTotal     += $item->total;
                $totalDiscount += $dis;
            }
        }

        $cart->update([
            'total_amount'    => $cartTotal,
            'discount_amount' => $totalDiscount,
            'final_amount'    => max(0, $cartTotal - $totalDiscount),
        ]);

        DB::commit();

        return response()->json([
            'message'  => 'Cart item removed successfully.',
            'status'   => 200,
            'success'  => true,
            'data'     => $cart->fresh('items.product', 'items.color', 'items.size'),
            'cart'     => $userId ? auth('api')->user()->cartCount() : $cart->items()->count(),
            'wishlist' => $userId ? auth('api')->user()->wishlist()->count() : 0,
            'guest_token' => $cart->guest_token, // frontend must save this
        ], 200);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'message' => 'Error: ' . $e->getMessage(),
            'status'  => 500,
            'success' => false,
        ], 500);
    }
}




    /**
     * Clear cart.
     */
   public function clear(Request $request){
		DB::beginTransaction();

		try {
			$userId     = auth('api')->id();
			$guestToken = $request->header('guest_token') ?? $request->guest_token;

			// Fetch all active carts for this user or guest
			$carts = Cart::with('items')
				->where('status', 'active')
				->where(function ($q) use ($userId, $guestToken) {
					if ($userId) {
						$q->where('user_id', $userId);
					} elseif ($guestToken) {
						$q->where('guest_token', $guestToken);
					}
				})
				->get();

			if ($carts->isEmpty()) {
				return response()->json([
					'message' => 'No active carts found.',
					'status'  => 404,
					'success' => false,
				], 404);
			}

			// Delete all items and carts
			foreach ($carts as $cart) {
				$cart->items()->delete(); // remove items first
				$cart->delete();          // then remove cart
			}

			DB::commit();

			return response()->json([
				'message' => 'All carts and their items have been deleted successfully.',
				'status'  => 200,
				'success' => true,
			], 200);

		} catch (\Exception $e) {
			DB::rollBack();
			return response()->json([
				'message' => 'Error: ' . $e->getMessage(),
				'status'  => 500,
				'success' => false,
			], 500);
		}
	}




    /**
     * Calculate discounts (product + coupon)
     */
    private function calculateDiscounts($variant, $subtotal, $couponCode = null){
        $discountAmount = 0;
        $today = now()->toDateString();

        // Product discount
        /* if ($variant->product->discount) {
            $discount = $variant->product->discount;
            if ($discount->active &&
                (!$discount->start_date || $discount->start_date <= $today) &&
                (!$discount->end_date || $discount->end_date >= $today) &&
                $discount->amount > 0
            ) {
                if ($discount->type === 'percentage') {
                    $discountAmount += round(($subtotal * $discount->amount) / 100, 2);
                } elseif ($discount->type === 'fixed') {
                    $discountAmount += min($discount->amount, $subtotal);
                }
            }
        } */

        // Coupon discount
        if ($couponCode) {
            $coupon = ProductCoupon::where('coupon_code', $couponCode)->first();
            if ($coupon &&
                $coupon->active &&
                (!$coupon->date_from || $coupon->date_from <= $today) &&
                (!$coupon->date_to || $coupon->date_to >= $today) &&
                (!$coupon->no_uses_allowed || $coupon->no_of_uses < $coupon->no_uses_allowed) &&
                (!$coupon->min_amount || $subtotal >= $coupon->min_amount)
            ) {
                if ($coupon->discount_type === 'percentage') {
                    $discountAmount += round(($subtotal * $coupon->discount_value) / 100, 2);
                } elseif ($coupon->discount_type === 'fixed') {
                    $discountAmount += min($coupon->discount_value, $subtotal);
                }

                // Increment usage
                $coupon->increment('no_of_uses');
            }
        }

        return $discountAmount;
    }
	public function cart_count(Request $request)
    {
        $count = auth('api')->user()->cartCount();
        return response()->json(['count' => $count]);
    }
	public function shipping_charge(Request $request)
    {
        $shippingCharge = Setting::where('name', 'shipping_charge')->value('val') ?? 0;

        return response()->json(['shipping_charge' => $shippingCharge]);
    }
	public function apply_coupon(Request $request){
		
		if (!auth('api')->check()) {
			return response()->json([
				'message' => 'Unauthorized. Please login to apply coupon.',
				'status'  => 401,
				'success' => false,
			], 401);
		}
		$rules = [
			'coupon_code' => 'required|string|max:100|exists:product_coupons,coupon_code',
		];

		$messages = [
			'coupon_code.required' => 'Please enter a coupon code.',
			'coupon_code.exists'   => 'The entered coupon code is invalid.',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status'  => 422,
				'success' => false,
			], 422);
		}

		$cart = Cart::where('user_id', auth('api')->id())
			->where('status', 'active')
			->first();
			

		if (!$cart) {
			return response()->json([
				'message' => 'No active cart found.',
				'status'  => 404,
				'success' => false,
			], 404);
		}

		$subtotal = $cart->total_amount;
		
		 
		$coupon = ProductCoupon::where('coupon_code', $request->coupon_code)->first();

		if ($coupon->date_from && $coupon->date_from > now()->toDateString()) {
			return response()->json(['message' => 'This coupon is not yet active.', 'status' => 400, 'success' => false], 400);
		}
		if ($coupon->date_to && $coupon->date_to < now()->toDateString()) {
			return response()->json(['message' => 'This coupon has expired.', 'status' => 400, 'success' => false], 400);
		}

		if ($coupon->min_amount && $subtotal < $coupon->min_amount) {
			return response()->json(['message' => "Minimum order amount of {$coupon->min_amount} is required.", 'status' => 400, 'success' => false], 400);
		}

		if ($coupon->no_uses_allowed && $coupon->no_of_uses >= $coupon->no_uses_allowed) {
			return response()->json(['message' => 'This coupon has reached its usage limit.', 'status' => 400, 'success' => false], 400);
		}

		$discount = 0;
		if ($coupon->discount_type === 'fixed') {
			$discount = min($coupon->discount_value, $subtotal);
		} elseif ($coupon->discount_type === 'percentage') {
			$discount = ($subtotal * $coupon->discount_value) / 100;
		}

		$finalAmount = $subtotal - $discount;
		
		//dd($finalAmount);


		
		$cart->update([
			'discount_amount' => $discount,
			'final_amount'    => $finalAmount,
			'coupon_id'       => $coupon->id,
		]);

		$coupon->increment('no_of_uses');

		return response()->json([
			'message'        => 'Coupon applied successfully.',
			'status'         => 200,
			'success'        => true,
			'subtotal'       => $subtotal,
			'discount'       => $discount,
			'final_amount'   => $finalAmount,
			'coupon_applied' => $coupon->only(['id','coupon_name','coupon_code','discount_type','discount_value']),
		]);
	}


}
