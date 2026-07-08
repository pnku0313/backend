<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\User;
use App\Models\OrderDetail;
use App\Models\UserAddress;
use App\Models\ProductVariant;
use App\Services\PayUService;
use App\Services\PayPalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Mail\OrderStatusUpdatedMail;
use App\Notifications\OrderStatusUpdatedNotification;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\OrdersExport;
use App\Http\Resources\AdminOrderListCollection;
use App\Http\Resources\AdminOrderDetailCollection;
use Illuminate\Support\Facades\Mail;
use App\Notifications\UserOrderNotification;
use Illuminate\Support\Facades\Log;
class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
	protected PayUService $payu;

	public function __construct(PayUService $payu)
	{
		$this->payu = $payu;
	}

    public function index(Request $request){
		$search        = $request->get('search');
		$sortBy        = $request->get('sortBy', 'created_at');
		$sortDir       = $request->get('sortDir', 'desc');
		$perPage       = (int) $request->get('perPage', 10);
		
		// Filters from dropdowns
		$paymentType   = $request->get('payment_type');
		$orderStatus   = $request->get('order_status');
		$paymentStatus = $request->get('payment_status');

		// Date range
		$startDate     = $request->get('start_date'); // format: YYYY-MM-DD
		$endDate       = $request->get('end_date');   // format: YYYY-MM-DD

		$query = Order::with(['user', 'address', 'details', 'coupon']);

if (!empty($search)) {
    $words = preg_split('/\s+/', trim($search));

    // Get matching user IDs
    $matchingUserIds = User::where(function($q) use ($words) {
        foreach ($words as $word) {
            $q->where('name', 'like', "%{$word}%"); // AND logic: all words must exist
        }
    })->pluck('id')->toArray();

    $query->where(function($q) use ($matchingUserIds, $words, $search) {
        // Registered users
        if (!empty($matchingUserIds)) {
            $q->whereIn('user_id', $matchingUserIds);
        }

        // Guest orders: search guest_name
        $q->orWhere(function($sub) use ($words) {
            foreach ($words as $word) {
                $sub->where('guest_name', 'like', "%{$word}%"); // AND logic for guest name
            }
        });

        // Other fields
        $q->orWhere('total_amount', 'like', "%{$search}%")
          ->orWhere('order_code', 'like', "%{$search}%")
          ->orWhere('payment_type', 'like', "%{$search}%")
          ->orWhere('payment_status', 'like', "%{$search}%");
    });
}



		// Filters
		if (!empty($paymentType)) {
			$query->where('payment_type', $paymentType);
		}

		if (!empty($orderStatus)) {
			$query->where('order_status', $orderStatus);
		}

		if (!empty($paymentStatus)) {
			$query->where('payment_status', $paymentStatus);
		}

		// Date range filter on order_date (type DATE)
		if (!empty($startDate) && !empty($endDate)) {
			$query->whereBetween('order_date', [$startDate, $endDate]);
		} elseif (!empty($startDate)) {
			$query->where('order_date', '>=', $startDate);
		} elseif (!empty($endDate)) {
			$query->where('order_date', '<=', $endDate);
		}

		// Sorting & pagination
		$orders = $query->orderBy($sortBy, $sortDir)
						->paginate($perPage);

		return new AdminOrderListCollection($orders);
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
   $userId     = auth('api')->id();
   
    $guestToken = $request->header('guest_token') ?? $request->guest_token;

    // ---------- VALIDATION MESSAGES ----------
    $messages = [
        'user_address_id.required' => 'User address is required.',
        'user_address_id.exists'   => 'Invalid address.',
        'payment_type.required'    => 'Payment type is required.',
        'payment_type.in'          => 'Payment type must be either PayU, COD, or PayPal.',
        'name.required'            => 'Name is required for guest checkout.',
        'email.required'           => 'Email is required for guest checkout.',
        'phone.required'           => 'Phone is required for guest checkout.',
        'shipping_address.required'=> 'Shipping address is required.',
        'guest_city.required'      => 'City is required.',
        'guest_state.required'     => 'State is required.',
    ];

    // ---------- BASE RULES ----------
    $rules = [
        'payment_type' => 'required|in:payu,cod,paypal',
    ];

    // ---------- LOGGED-IN USER ----------
    if ($userId) {
        $hasAddress = \App\Models\UserAddress::where('user_id', $userId)->exists();

        if ($hasAddress) {
            // User has an address → must select it
            $rules['user_address_id'] = [
                'required',
                Rule::exists('user_addresses', 'id')->where(fn($q) => $q->where('user_id', $userId)),
            ];
        } else {
            // User logged in but has no address → treat as guest
            $rules = array_merge($rules, [
                'name'             => 'required|string|max:255',
                'email'            => 'required|email|max:255',
                'phone'            => 'required|string|max:20',
                'shipping_address' => 'required|string',
                'guest_city'       => 'required|string|max:100',
                'guest_state'      => 'required|string|max:100',
            ]);
        }
    } 
    // ---------- GUEST USER ----------
    else {
        $rules = array_merge($rules, [
            'name'             => 'required|string|max:255',
            'email'            => 'required|email|max:255',
            'phone'            => 'required|string|max:20',
            'shipping_address' => 'required|string',
            'guest_city'       => 'required|max:100',
            'guest_state'      => 'required|max:100',
        ]);
    }

    $validator = Validator::make($request->all(), $rules, $messages);
    if ($validator->fails()) {
        return response()->json([
            'message' => implode(' ', $validator->errors()->all()),
            'status'  => 422,
            'success' => false,
        ], 422);
    }

    // ---------- FETCH CART ----------
    $cart = Cart::with('items')
        ->where('status', 'active')
        ->when($userId, fn($q) => $q->where('user_id', $userId))
        ->when(!$userId, fn($q) => $q->where('guest_token', $guestToken))
        ->first();

    if (!$cart || $cart->items->isEmpty()) {
        return response()->json([
            'success' => false,
            'status'  => 400,
            'message' => 'No active cart or items found.',
        ], 400);
    }

    // ---------- CART TOTALS ----------
    $cartTotal       = (float) ($cart->total_amount ?? $cart->items->sum(fn ($i) => $i->price * $i->quantity));
    $discountAmount  = (float) ($cart->discount_amount ?? 0.00);
    $finalAmount     = (float) ($cart->final_amount ?? max(0, $cartTotal - $discountAmount));
    $appliedCouponId = $cart->coupon_id ?? null;
    $shippingCharge  = 0;

    if ($request->payment_type === 'cod') {
        $shippingCharge = setting('shipping_charge') ?? 50; // configurable
        $finalAmount   += $shippingCharge;
		
		
    }

    DB::beginTransaction();
    try {
        // ---------- ORDER PAYLOAD ----------
        $orderPayload = [
            'order_code'      => $this->generateOrderCode(),
            'total_amount'    => $cartTotal,
            'order_date'      => now()->toDateString(),
            'order_status'    => 'pending',
            'payment_type'    => $request->payment_type,
            'payment_status'  => 'unpaid',
            'cart_id'         => $cart->id,
            'discount_amount' => $discountAmount,
            'final_amount'    => $finalAmount,
            'shipping_charge' => $shippingCharge,
            'coupon_id'       => $appliedCouponId,
        ];

        if ($userId) {
            // Logged-in user
            $user    = User::findOrFail($userId);
            $address = UserAddress::findOrFail($request->user_address_id);

            $orderPayload['user_id']             = $userId;
            $orderPayload['user_address_id']     = $address->id;
            $orderPayload['shipping_address']    = $address->shipping_address ?? null;
            $orderPayload['billing_address']     = $address->billing_address ?? null;
            $orderPayload['user_address_detail'] = json_encode($address);
        } else {
            // Guest user
            $orderPayload['guest_token']            = $guestToken;
            $orderPayload['guest_name']             = $request->name;
            $orderPayload['guest_email']            = $request->email;
            $orderPayload['guest_phone']            = $request->phone;
            $orderPayload['guest_shipping_address'] = $request->shipping_address;
            $orderPayload['guest_billing_address']  = $request->billing_address ?? $request->shipping_address;
			$orderPayload['guest_pincode']  = $request->guest_pincode;
			$orderPayload['guest_city']  = $request->guest_city;
			$orderPayload['guest_state']  = $request->guest_state;
			$orderPayload['guest_country']  = $request->guest_country;
			$orderPayload['user_address_detail']  = '';
        }

        $order = Order::create($orderPayload);

        // ---------- ORDER DETAILS ----------
        $productItems = [];

        foreach ($cart->items as $item) {
            OrderDetail::create([
                'order_id'        => $order->id,
                'product_id'      => $item->product_id,
                'color_id'        => $item->color_id ?? null,
                'size_id'         => $item->size_id ?? null,
                'price'           => (float) $item->price,
                'sub_total'       => (float) $item->total,
                'tax'             => 0,
                'shipping_cost'   => 0,
                'quantity'        => (int) $item->quantity,
                'payment_status'  => 'unpaid',
                'delivery_status' => 'Pending',
                'status'          => 'active',
                'created'         => $userId ?? null,
            ]);

            $productItems[] = $item->product->name ?? 'Product';

            // Decrement stock
            ProductVariant::where('product_id', $item->product_id)
                ->when($item->color_id, fn($q) => $q->where('color_id', $item->color_id))
                ->when($item->size_id, fn($q) => $q->where('size_id', $item->size_id))
                ->decrement('stock', (int) $item->quantity);
        }

        // Mark cart as completed
        $cart->status = 'completed';
        $cart->save();

        DB::commit();

        // ---------- NOTIFY ADMIN ----------
        $admin = User::role('super admin')->first();
        if ($admin) {
            $notificationData = [
                'body'            => 'A new order has been placed for ' . join(', ', $productItems) . ' (Order: ' . $order->order_code . ')',
                'request_id'      => $order->id,
                'user_id'         => $order->user_id ?? null,
                'head'            => 'New Order Notification',
                'type'            => 'order_placed',
                'sender_id'       => $userId ?? null,
                'notifiable_type' => get_class($order),
                'url'             => '/admin/orders/' . $order->id,
                'color'           => 'info',
                'class'           => 'custom-notification',
                'content'         => 'New order received.',
            ];
            $admin->notify(new UserOrderNotification($notificationData));
        }

        // ---------- EMAIL ----------
        $customerEmail = $userId ? $user->email : $request->email;
        $data = [
            'order'        => $order,
            'user'         => $userId ? $user : null,
            'productItems' => $productItems,
        ];

        Mail::send('emails.user_contact_form', $data, function ($message) use ($customerEmail) {
            $message->from(config('mail.from.address'), config('app.name'));
            $message->to($customerEmail);
            $message->subject("Order Confirmation from " . config('app.name'));
        });
		
		// mail to super admin 
		$adminEmail = env('MAIL_FROM_ADDRESS', config('mail.from.address'));
		Mail::send('emails.admin_order_detail', $data, function ($message) use ($adminEmail) {
			$message->from(config('mail.from.address'), config('app.name'));
			$message->to($adminEmail);
			$message->subject("New Order Placed - " . config('app.name'));
		});

        // ---------- RETURN ----------
        if ($request->payment_type === 'payu') {
			
            $payuData = $this->payu->generatePaymentRequest(
                $order,
                $userId ? $user : null,
                $userId ? null : $guestToken
            );

            return response()->json([
                'success'  => true,
                'status'   => 201,
                'order_id' => $order->id,
                'payment'  => $payuData,
            ], 201);
        }
		
		if ($request->payment_type === 'cod') {
			
			$this->sendWhatsAppOrderNotification('cod', $order);
		}


        return response()->json([
            'success'    => true,
            'status'     => 201,
            'order_id'   => $order->id,
            'order_code' => $order->order_code,
            'message'    => 'Order placed successfully with ' . strtoupper($request->payment_type),
        ], 201);

    } catch (\Throwable $e) {
        DB::rollBack();
        return response()->json([
            'success' => false,
            'status'  => 500,
            'error'   => $e->getMessage(),
        ], 500);
    }
}

protected function sendWhatsAppOrderNotification(string $type, \App\Models\Order $order)
{
    $templates = [
        'cod'     => 'https://app.wanotifier.com/api/v1/notifications/kQSq9IWYyI?key=ABXORyRNji39PwepmyVrZoDbNMNOeu',
        'prepaid' => 'https://app.wanotifier.com/api/v1/notifications/OweoMo0TDU?key=ABXORyRNji39PwepmyVrZoDbNMNOeu',
        'cancel'  => 'https://app.wanotifier.com/api/v1/notifications/lLBx3cIlZK?key=ABXORyRNji39PwepmyVrZoDbNMNOeu',
    ];

    if (!isset($templates[$type])) {
        Log::warning('WhatsApp invalid type', compact('type'));
        return false;
    }

    /* ---------- NAME (USER / GUEST) ---------- */
    $fullName = trim(
        $order->user->name
        ?? $order->guest_name
        ?? 'Customer'
    );

    $parts = array_values(array_filter(explode(' ', $fullName)));

    $firstName = $parts[0] ?? 'Customer';
    $lastName  = $parts[1] ?? '.';

    $rawPhone = $order->address
        ? ($order->address->phone_number ?? null)
        : ($order->guest_phone ?? null);

    if (!$rawPhone) {
        Log::warning('WhatsApp skipped: phone missing', ['order_id' => $order->id]);
        return false;
    }

    $rawPhone = preg_replace('/\D/', '', $rawPhone);

    $phone = str_starts_with($rawPhone, '91')
        ? '+' . $rawPhone
        : '+91' . ltrim($rawPhone, '0');

    /* ---------- PRODUCTS (SAFE) ---------- */
    $products = $order->details()
        ->with('product')
        ->get()
        ->pluck('product.name')
        ->filter()
        ->implode(', ');

    if (!$products) {
        $products = 'Product Purchased';
    }

    /* ---------- PAYLOAD ---------- */
    $payload = [
        "data" => [
            "body_variables" => [
                $firstName,
                $lastName,
                $order->order_code,
                $products,
                "₹" . number_format((float) $order->final_amount, 2),
            ]
        ],
        "recipients" => [
            [
                "whatsapp_number" => $phone,
                "first_name"      => $firstName,
                "last_name"       => $lastName,
                "attributes" => [
                    "custom_attribute_1" => "",
                    "custom_attribute_2" => "",
                    "custom_attribute_3" => "",
                ],
                "lists"   => ["Default"],
                "tags"    => ["order", $type],
                "replace" => false,
            ]
        ]
    ];

    $response = Http::withHeaders([
        'Content-Type' => 'application/json'
    ])->post($templates[$type], $payload);

    Log::info('WhatsApp API response', [
        'order_id' => $order->id,
        'type'     => $type,
        'status'   => $response->status(),
        'body'     => $response->json(),
    ]);

    return $response->successful() && ($response->json('status') !== 'failed');
}





	public function generateOrderCode(){
    
    $lastOrder = Order::select('order_code')
        ->where('order_code', 'like', 'ORD%')
        ->orderByDesc('id')
        ->first();

    if (!$lastOrder) {
        $nextNumber = 1;
    } else {
        $lastNumber = (int) substr($lastOrder->order_code, 3);
        $nextNumber = $lastNumber + 1;
    }

    return 'ORD' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
}

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
      return new AdminOrderDetailCollection(Order::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
       return new AdminOrderDetailCollection(Order::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
   public function update(Request $request, $orderId){
		$rules = [
			'user_address_id'          => 'nullable|exists:user_addresses,id',
			'payment_type'             => 'nullable|in:payu,cod,paypal',
			'order_status' => 'nullable|in:pending,processing,shipped,delivered,cancelled',
			'payment_status'           => 'nullable|in:pending,paid,failed,refunded,unpaid',
			'cancellation_reason'      => 'nullable|string|max:255',
			'items'                    => 'nullable|array',
			'items.*.id'               => 'nullable|exists:order_details,id',
			'items.*.product_id'       => 'required|exists:products,id',
			'items.*.size_id'          => 'nullable|exists:product_sizes,id',
			'items.*.color_id'         => 'nullable|exists:product_colors,id',
			'items.*.quantity'         => 'required|integer|min:1',
			'items.*.price'            => 'required|numeric|min:0',
			'items.*.tax'              => 'nullable|numeric|min:0',
			'items.*.shipping_cost'    => 'nullable|numeric|min:0',
			'items.*.status'           => 'nullable|in:active,cancelled',
			'remove_items'             => 'nullable|array',
			'remove_items.*'           => 'exists:order_details,id',
		];

		$validator = Validator::make($request->all(), $rules);
		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'message' => implode(' ', $validator->errors()->all())
			], 422);
		}

		DB::beginTransaction();
		try {
			$order = Order::with('details')->findOrFail($orderId);

			// --- 1. Update order main fields ---
			if ($request->filled('user_address_id')) {
				$address = UserAddress::find($request->user_address_id);
				$order->user_address_id     = $address->id;
				$order->shipping_address    = $address->shipping_address ?? $order->shipping_address;
				$order->billing_address     = $address->billing_address ?? $order->billing_address;
				$order->user_address_detail = json_encode($address);
			}

			if ($request->filled('payment_type')) {
				$order->payment_type = $request->payment_type;
			}	
			

			if ($request->filled('order_status')) {
				$order->order_status = $request->order_status;
			}

			if ($request->filled('payment_status')) {
				$order->payment_status = $request->payment_status;
			}

			if ($request->filled('cancellation_reason')) {
				$order->cancellation_reason = $request->cancellation_reason;
			}

			// --- 2. Update / Insert items with variant stock handling ---
			if ($request->has('items')) {
				foreach ($request->items as $item) {
					$subTotal = $item['price'] * $item['quantity'];

					$variant = ProductVariant::where('product_id', $item['product_id'])
											 ->where('size_id', $item['size_id'] ?? null)
											 ->where('color_id', $item['color_id'] ?? null)
											 ->first();

					if (!empty($item['id'])) {
						$detail = OrderDetail::where('order_id', $order->id)
											 ->where('id', $item['id'])
											 ->first();
						if ($detail) {
							// Adjust stock if quantity changed
							$quantityDiff = $item['quantity'] - $detail->quantity;
							if ($variant && $quantityDiff != 0) {
								if ($quantityDiff > 0) {
									$variant->decrement('stock', $quantityDiff);
								} else {
									$variant->increment('stock', abs($quantityDiff));
								}
							}

							$detail->update([
								'product_id'    => $item['product_id'],
								'size_id'       => $item['size_id'] ?? null,
								'color_id'      => $item['color_id'] ?? null,
								'quantity'      => $item['quantity'],
								'price'         => $item['price'],
								'sub_total'     => $subTotal,
								'tax'           => $item['tax'] ?? 0,
								'shipping_cost' => $item['shipping_cost'] ?? 0,
								'status'        => $item['status'] ?? $detail->status,
							]);
						}
					} else {
						// New item → reduce variant stock
						if ($variant) {
							$variant->decrement('stock', $item['quantity']);
						}

						$order->details()->create([
							'product_id'    => $item['product_id'],
							'size_id'       => $item['size_id'] ?? null,
							'color_id'      => $item['color_id'] ?? null,
							'quantity'      => $item['quantity'],
							'price'         => $item['price'],
							'sub_total'     => $subTotal,
							'tax'           => $item['tax'] ?? 0,
							'shipping_cost' => $item['shipping_cost'] ?? 0,
							'status'        => $item['status'] ?? 'active',
						]);
					}
				}
			}

			// --- 3. Remove items and restore variant stock ---
			if ($request->has('remove_items')) {
				foreach ($request->remove_items as $removeId) {
					$detail = OrderDetail::where('order_id', $order->id)
										 ->where('id', $removeId)
										 ->first();
					if ($detail) {
						$variant = ProductVariant::where('product_id', $detail->product_id)
												 ->where('size_id', $detail->size_id)
												 ->where('color_id', $detail->color_id)
												 ->first();
						if ($variant) {
							$variant->increment('stock', $detail->quantity);
						}
						$detail->delete();
					}
				}
			}

			// --- 4. Recalculate totals ---
			// $order->refresh(); // reload details after updates
			$totalAmount = $order->details->sum(function ($detail) {
				return $detail->sub_total + $detail->tax + $detail->shipping_cost;
			});

			$discountAmount = $order->discount_amount ?? 0;
			$shippingCharge = $order->payment_type === 'cod' ? (setting('shipping_charge') ?? 50) : 0;
			$finalAmount = max(0, $totalAmount - $discountAmount + $shippingCharge);

			$order->total_amount    = $totalAmount;
			$order->discount_amount = $discountAmount;
			$order->shipping_charge = $shippingCharge;
			$order->final_amount    = $finalAmount;
			$order->save();

			DB::commit();

			return response()->json([
				'success' => true,
				'status'  => 200,
				'message' => 'Order updated successfully.',
				'data'    => $order->load('details'),
			]);

		} catch (\Throwable $e) {
			DB::rollBack();
			return response()->json([
				'success' => false,
				'status'  => 500,
				'message' => 'Failed to update order.',
				'error'   => $e->getMessage(),
			], 500);
		}
	}


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$order = Order::find($id);
		if (!$order) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'order not found.',
			]);
		}
		
		$order->delete();   // then delete
		return response()->json([
			'status' => 200,
			'success' => true,
			'message' => 'Order deleted successfully.',
		]);
	}


	public function updateStatus(Request $request, $id){
		$order = Order::find($id);

		if (!$order) {
			return response()->json([
				'success' => false,
				'status'  => 404,
				'message' => 'Order not found.'
			], 404);
		}

		$allowedStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

		$rules = [
			'status' => 'required|string|in:' . implode(',', $allowedStatuses),
		];

		$messages = [
			'status.required' => 'Order status is required.',
			'status.string'   => 'Order status must be a valid string.',
			'status.in'       => 'Invalid order status. Allowed values are: ' . implode(', ', $allowedStatuses),
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status'  => 422,
				'success' => false,
			], 422);
		}

		$order->order_status = $request->status;
		$order->save();
		
		 if($request->status === 'cancelled' && $order->payment_type === 'cod'){
				$this->sendWhatsAppOrderNotification('cancel', $order);
			}
		
		$user = $order->user;

		if ($user) {
			// Send mail
			Mail::to($user->email)->send(new OrderStatusUpdatedMail($order, $request->status));

			// Send DB notification
			$user->notify(new OrderStatusUpdatedNotification($order, $request->status));
		}


		return new AdminOrderDetailCollection([$order]);
	}
	public function paypalSuccess(Request $request)
	{
		$orderId = $request->get('order_id');
		$paypalOrderId = $request->get('token'); // PayPal sends token as order ID

		$order = Order::findOrFail($orderId);

		// Capture PayPal payment
		$client = app('paypal')->client;
		$captureRequest = new \PayPalCheckoutSdk\Orders\OrdersCaptureRequest($paypalOrderId);
		$captureRequest->prefer('return=representation');
		$response = $client->execute($captureRequest);

		if ($response->result->status === 'COMPLETED') {
			$order->payment_status = 'paid';
			$order->order_status   = 'processing';
			$order->save();

			return redirect()->route('order.success', ['order_id' => $order->id]);
		}

		return redirect()->route('order.failed', ['order_id' => $order->id]);
	}

	public function paypalCancel(Request $request)
	{
		$orderId = $request->get('order_id');
		return redirect()->route('order.cancelled', ['order_id' => $orderId]);
	}
	public function success(Request $request){
		$posted_hash = $request->hash;
		$status      = $request->status;
		$txnid       = $request->txnid;
		$amount      = number_format((float)$request->amount, 2, '.', '');

		// Get UDFs safely
		$udfs = [];
		for ($i = 1; $i <= 10; $i++) {
			$udfs[$i] = $request->input("udf{$i}") ?? '';
		}

		$salt = config('services.payu.salt');
		$key  = config('services.payu.key');

		$reverse_hash_seq = implode('|', [
			$salt,
			$status,
			$udfs[10],
			$udfs[9],
			$udfs[8],
			$udfs[7],
			$udfs[6],
			$udfs[5],
			$udfs[4],
			$udfs[3],
			$udfs[2],
			$udfs[1],
			$request->email ?? '',
			$request->firstname ?? '',
			$request->productinfo ?? '',
			$amount,
			$txnid,
			$key
		]);

		$expected_hash = strtolower(hash('sha512', $reverse_hash_seq));

		if ($posted_hash !== $expected_hash) {
			\Log::info('PayU Success Hash Mismatch', [
				'posted_hash'      => $posted_hash,
				'expected_hash'    => $expected_hash,
				'reverse_hash_seq' => $reverse_hash_seq,
				'request_data'     => $request->all()
			]);
			return redirect(config('app.frontend_url') . "/payment/failure?reason=hash_mismatch");
		}

		$order = Order::find($udfs[1]);
		if ($order) {
			$order->payment_status = 'paid';
			$order->transaction_id = $txnid;
			$order->save();

			if ($order->cart) {
				$order->cart->status = 'completed';
				$order->cart->save();
				
				
			}
			
			// WhatsApp
			$this->sendWhatsAppOrderNotification('prepaid', $order);
		}

		return redirect(config('app.frontend_url') . "/payment/success?order_id={$order->id}&txnid={$txnid}");
	}



	public function failure(Request $request){
		$posted_hash = $request->hash;
		$status      = $request->status;
		$txnid       = $request->txnid;
		$amount      = number_format((float)$request->amount, 2, '.', '');

		// Get UDFs safely
		$udfs = [];
		for ($i = 1; $i <= 10; $i++) {
			$udfs[$i] = $request->input("udf{$i}") ?? '';
		}

		$salt = config('services.payu.salt');
		$key  = config('services.payu.key');

		$reverse_hash_seq = implode('|', [
			$salt,
			$status,
			$udfs[10],
			$udfs[9],
			$udfs[8],
			$udfs[7],
			$udfs[6],
			$udfs[5],
			$udfs[4],
			$udfs[3],
			$udfs[2],
			$udfs[1],
			$request->email ?? '',
			$request->firstname ?? '',
			$request->productinfo ?? '',
			$amount,
			$txnid,
			$key
		]);

		$expected_hash = strtolower(hash('sha512', $reverse_hash_seq));

		if ($posted_hash !== $expected_hash) {
			\Log::info('PayU Failure Hash Mismatch', [
				'posted_hash'      => $posted_hash,
				'expected_hash'    => $expected_hash,
				'reverse_hash_seq' => $reverse_hash_seq,
				'request_data'     => $request->all()
			]);
			return redirect(config('app.frontend_url') . "/payment/failure?reason=hash_mismatch");
		}

		$order = Order::find($udfs[1]);
		if ($order) {
			$order->payment_status = 'unpaid';
			$order->transaction_id = $txnid;
			$order->save();
		}

		return redirect(config('app.frontend_url') . "/payment/failure?order_id={$order->id}");
	}

	public function bulk_order_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:orders,id', // table: orders
		], [
			'ids.required' => 'Please select at least one order to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more orders do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = Order::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} order(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}
	
	public function export()
    {
        $fileName = 'orders_export_' . now()->format('Y_m_d_His') . '.xlsx';
        return Excel::download(new OrdersExport, $fileName);
    }
	
	public function sendCodOrderConfirmation(Request $request)
    {
        /** Validation (your preferred format) */
        $validator = Validator::make($request->all(), [
            'first_name'       => 'required|string',
            'last_name'        => 'required|string',
            'order_code'       => 'required|string',
            'order_products'   => 'required|string',
            'amount'           => 'required|numeric',
            'whatsapp_number'  => 'required|digits:10',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status'  => 422,
                'message' => implode(' ', $validator->errors()->all())
            ], 422);
        }

        /** Wanotifier URL */
        $url = 'https://app.wanotifier.com/api/v1/notifications/kQSq9IWYyI?key=ABXORyRNji39PwepmyVrZoDbNMNOeu';

        /** Payload */
        $payload = [
            "data" => [
                "body_variables" => [
                    $request->first_name,
                    $request->last_name,
                    $request->order_code,
                    $request->order_products,
                    "₹" . $request->amount
                ]
            ],
            "recipients" => [
                [
                    "whatsapp_number" => "+91" . $request->whatsapp_number,
                    "first_name"      => $request->first_name,
                    "last_name"       => $request->last_name,
                    "attributes" => [
                        "custom_attribute_1" => "",
                        "custom_attribute_2" => "",
                        "custom_attribute_3" => ""
                    ],
                    "lists" => ["Default"],
                    "tags"  => ["new lead", "notification sent"],
                    "replace" => false
                ]
            ]
        ];

        /** API Call */
        $response = Http::withHeaders([
            'Content-Type' => 'application/json'
        ])->post($url, $payload);

        /** Response Handling */
        if ($response->successful()) {
            return response()->json([
                'success' => true,
                'status'  => 200,
                'message' => 'COD order confirmation WhatsApp message sent successfully',
                'data'    => $response->json()
            ]);
        }

        return response()->json([
            'success' => false,
            'status'  => $response->status(),
            'message' => 'Failed to send WhatsApp notification',
            'error'   => $response->json()
        ], $response->status());
    }


}
