<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\SendConsignmentsJob;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\UserAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;
use App\Services\ShipsyService;
class ShipmentController extends Controller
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
    $validator = Validator::make($request->all(), [
        'orders' => 'required|array|min:1',
        'orders.*.id' => 'required|exists:orders,id',
        'orders.*.load_type' => 'required|string|in:DOCUMENT,NON-DOCUMENT',
        'orders.*.consignment_type' => 'required|string|in:FORWARD,RETURN',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'message' => implode(' ', $validator->errors()->all()),
            'success' => false,
            'status' => 422,
        ]);
    }

    $shipments = [];
    $failed = [];
    $shipsy = new ShipsyService();

    foreach ($request->orders as $orderInput) {
        $order = Order::with('details.product')->find($orderInput['id']);
        if (!$order) {
            $failed[] = [
                'order_id' => $orderInput['id'],
                'reason' => 'Order not found',
            ];
            continue;
        }

        $orderId = $order->id;

        // 🔹 Check if shipment already exists
        $existingShipment = Shipment::where('order_id', $orderId)
            ->whereNotNull('consignment_number')
            ->where(function ($query) {
                $query->where('status', 'created')
                      ->orWhere('status', 'booked');
            })
            ->first();

        if ($existingShipment) {
            $failed[] = [
                'order_id' => $order->order_code,
                'reason' => 'Shipment already exists',
            ];
            continue;
        }

        // ✅ Determine destination: authenticated user vs guest
        if ($order->user_id) {
            $address = UserAddress::find($order->user_address_id);
            if (!$address) {
                $failed[] = [
                    'order_id' => $order->id,
                    'reason' => 'Address not found',
                ];
                continue;
            }

            $destination = [
                "name" => $address->name ?? "Customer",
                "phone" => $address->phone_number ?? "9999999999",
                "address_line_1" => $address->street ?? "Address Line 1",
                "address_line_2" => $address->apartment_suite ?? "",
                "pincode" => $address->zipcode ?? "400001",
                "city" => optional($address->city)->name ?? "Mumbai",
                "state" => optional($address->state)->name ?? "Maharashtra",
                "email" => $address->email ?? "test@example.com",
            ];
        } else {
            // Guest order
            $destination = [
                "name" => $order->guest_name ?? "Guest Customer",
                "phone" => $order->guest_phone ?? "9999999999",
                "address_line_1" => $order->guest_shipping_address ?? "Address Line 1",
                "address_line_2" => $order->guest_billing_address ?? "",
                "pincode" => $order->guest_pincode ?? "400001",
                "city" => optional($order->city)->name ?? "Mumbai",
                "state" => optional($order->state)->name ?? "Maharashtra",
                "email" => $order->guest_email ?? "test@example.com",
            ];
        }

        // Totals and dimensions
        $totalWeight = 0;
        $totalValue = 0;
        $totalPieces = 0;
        $dimensions = ['length' => 10, 'width' => 10, 'height' => 10];

        foreach ($order->details as $item) {
            $product = $item->product;
            $qty = $item->quantity ?? 1;
            $totalPieces += $qty;
            $totalWeight += ($product->weight ?? 0.5) * $qty;
            $totalValue += $order->final_amount;
            $dimensions['length'] = max($dimensions['length'], $product->length ?? 10);
            $dimensions['width']  = max($dimensions['width'],  $product->width ?? 10);
            $dimensions['height'] = max($dimensions['height'], $product->height ?? 10);
        }

        // Service type
        $isCod = strtolower($order->payment_type) === 'cod';
        $serviceType = $isCod ? 'B2C SMART EXPRESS' : 'B2C PRIORITY';
        $shippingMode = $isCod ? 'Road' : 'Air';

        // Build payload
        $payload = [
            "consignments" => [
                [
                    "customer_code" => "GL9355",
                    "service_type_id" => $serviceType,
                    "load_type" => $orderInput['load_type'],          // per-order
                    "consignment_type" => $orderInput['consignment_type'], // per-order
                    "dimension_unit" => "cm",
                    "length" => $dimensions['length'],
                    "width" => $dimensions['width'],
                    "height" => $dimensions['height'],
                    "weight_unit" => "kg",
                    "weight" => max(0.5, round($totalWeight, 2)),
                    "declared_value" => round($totalValue, 2),
                    "eway_bill" => "",
                    "invoice_number" => $order->invoice_number ?? "INV-" . $order->id,
                    "invoice_date" => now()->toDateString(),
                    "num_pieces" => $totalPieces,
                    "origin_details" => [
                        "name" => "TYKA Warehouse",
                        "phone" => "9876543210",
                        "address_line_1" => "TK Sports Pvt. Ltd., 407, Leather Complex, Kapurthala Road, Jalandhar",
                        "address_line_2" => "Phase 2",
                        "pincode" => "144021",
                        "city" => "Jalandhar",
                        "state" => "Punjab",
                        "email" => "web.designer@tyka.com",
                    ],
                    "destination_details" => $destination,
                    "return_details" => [
                        "name" => "TYKA Warehouse",
                        "phone" => "9876543210",
                        "address_line_1" => "TK Sports Pvt. Ltd., 407, Leather Complex, Kapurthala Road, Jalandhar",
                        "address_line_2" => "Phase 2",
                        "pincode" => "144021",
                        "city" => "Jalandhar",
                        "state" => "Punjab",
                        "email" => "web.designer@tyka.com",
                    ],
                    "customer_reference_number" => $order->order_code,
                    "cod_collection_mode" => $isCod ? 'cash' : '',
                    "cod_amount" => $isCod ? $order->final_amount : 0,
                    "commodity_id" => 38,
                    "description" => "Order containing {$totalPieces} product(s) via {$shippingMode}",
                ]
            ]
        ];

        // Save shipment
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'customer_reference_number' => $order->order_code,
            'payload' => $payload,
            'status' => 'processing',
        ]);

        // Send to Shipsy
        $response = $shipsy->sendConsignments($payload);
        $responseData = $response['data'][0] ?? [];
		$isSuccess = $responseData['success'] ?? false;
		$referenceNumber = $responseData['reference_number'] ?? null;
		$apiMessage = $responseData['message'] ?? 'Unknown error from Shipsy';

		// Determine shipment status
		if (!$isSuccess || empty($referenceNumber)) {
			$shipmentStatus = 'failed';
			$errorMessage = "Shipment failed: " . $apiMessage; // human-readable
		} else {
			$shipmentStatus = 'created';
			$errorMessage = 'Shipment created successfully.';
		}

		// Save shipment with full API response
		$shipment->update([
			'response'            => $response,
			'consignment_number'  => $referenceNumber,
			'status'              => $shipmentStatus,
			'error_message'       => $errorMessage,
		]);

		// Add to processed or failed array for API response
		if ($shipmentStatus === 'failed') {
			$failed[] = [
				'order_id' => $order->order_code,
				'reason'   => $errorMessage,
				'response' => $response, // optional, for debugging
			];
		} else {
			$shipments[] = [
				'order_id'           => $order->order_code,
				'service_used'       => $serviceType,
				'mode'               => $shippingMode,
				'shipment_id'        => $shipment->id,
				'consignment_number' => $referenceNumber,
				'status'             => $shipmentStatus,
				'message'            => $errorMessage,
				'response'           => $response,
			];
		}
    }

    return response()->json([
        'message' => 'Shipments processed successfully',
        'success' => true,
        'processed' => $shipments,
        'failed' => $failed,
    ]);
}











	public function checkServiceability(Request $request)
{
    $messages = [
        'origin.required'      => "Origin pincode is required.",
        'origin.regex'         => "Origin pincode must be 6 digits.",
        'destination.required' => "Destination pincode is required.",
        'destination.regex'    => "Destination pincode must be 6 digits.",
    ];

    $rules = [
        'origin'      => 'required|regex:/^[0-9]{6}$/',
        'destination' => 'required|regex:/^[0-9]{6}$/',
    ];

    $validator = Validator::make($request->all(), $rules, $messages);

    if ($validator->fails()) {
        return response()->json([
            'message' => implode(' ', $validator->errors()->all()),
            'status'  => 422,
            'success' => false,
        ]);
    }

    $originPincode      = $request->origin;
    $destinationPincode = $request->destination;

    $url = config('services.shipsy.endpoint') . '/api/customer/integration/consignment/serviceability';

    $response = Http::withHeaders([
        'api-key'      => config('services.shipsy.api_key'),
        'Content-Type' => 'application/json',
    ])->post($url, [
        'customer_code' => config('services.shipsy.customer_code', 'TESTCUST'),
        'origin'        => $originPincode,
        'destination'   => $destinationPincode,
    ]);

    return response()->json([
        'success' => $response->successful(),
        'data'    => $response->json(),
    ]);
}






    /**
     * Display the specified resource.
     */
    public function show(Shipment $shipment) {
        return response()->json($shipment->load('order'));
    }
	public function label(Shipment $shipment)
    {
        $url = config('services.dtdc.base') .
            "/api/customer/integration/consignment/shippinglabel/stream" .
            "?reference_number={$shipment->consignment_number}" .
            "&label_code=SHIP_LABEL_4X6&label_format=pdf";

        $pdf = Http::withHeaders([
            'api-key' => config('services.dtdc.api_key')
        ])->get($url)->body();

        return response($pdf, 200)->header('Content-Type', 'application/pdf');
    }
	public function cancel(Shipment $shipment)
    {
        $url = config('services.dtdc.base') . '/api/customer/integration/consignment/cancel';

        $response = Http::withHeaders([
            'api-key' => config('services.dtdc.api_key'),
            'Content-Type' => 'application/json'
        ])->post($url, [
            'reference_number' => $shipment->consignment_number,
        ]);

        $shipment->status = 'cancelled';
        $shipment->save();

        return response()->json($response->json());
    }
	
	public function track(Request $request, Shipment $shipment){
		try {
			$reference = $shipment->consignment_number ?? $shipment->customer_reference_number;

			if (!$reference) {
				return response()->json([
					'success' => false,
					'message' => 'No reference number found for this shipment.',
				], 400);
			}

			// Step 1: Generate auth token from DTDC
			$authResponse = Http::withHeaders([
				'Content-Type' => 'application/json',
			])->post('https://blktracksvc.dtdc.com/dtdc-api/rest/secureToken', [
				'userName' => 'GL9355_trk_json',
				'password' => 'xSdeo',
			]);

			$authData = $authResponse->json();
			
			$token = $authData['token'] ?? null;

			if (!$token) {
				return response()->json([
					'success' => false,
					'message' => 'Failed to get DTDC auth token.',
					'response' => $authData,
				], 401);
			}

			// Step 2: Call track API
			$trackResponse = Http::withHeaders([
				'Content-Type' => 'application/json',
				'Authorization' => 'Bearer ' . $token,
			])->post('https://blktracksvc.dtdc.com/dtdc-api/rest/JSONCnTrk/getTrackDetails', [
				'trkType' => 'cnno',
				'strcnno' => $reference,
			]);

			$data = $trackResponse->json();

			if (!$trackResponse->successful()) {
				return response()->json([
					'success' => false,
					'message' => 'DTDC tracking failed.',
					'status_code' => $trackResponse->status(),
					'response' => $data,
				], $trackResponse->status());
			}

			// Step 3: Format response
			return response()->json([
				'success' => true,
				'message' => 'DTDC tracking fetched successfully.',
				'shipment_id' => $shipment->id,
				'reference_number' => $reference,
				'data' => $data,
			]);

		} catch (\Throwable $e) {
			return response()->json([
				'success' => false,
				'message' => 'Error occurred while tracking shipment.',
				'error' => $e->getMessage(),
			], 500);
		}
	}




	
	public function webhook(Request $request) {
        if ($request->header('x-shipsy-webhook-key') !== config('services.shipsy.webhook_key')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $payload = $request->all();
        $cn = $payload['consignment_number'] ?? null;

        if ($cn) {
            $shipment = Shipment::where('consignment_number',$cn)
                ->orWhere('customer_reference_number',$cn)
                ->first();

            if ($shipment) {
                $shipment->status = $payload['status'] ?? $shipment->status;
                $shipment->response = array_merge($shipment->response ?? [], $payload);
                $shipment->save();
            }
        }
        return response()->json(['message'=>'OK']);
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
