<?php

namespace App\Http\Controllers\Site\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\BlueDartService;
use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Support\Facades\Validator;
class BlueDartController extends Controller
{
	protected $blueDart;

    public function __construct(BlueDartService $blueDart)
    {
        $this->blueDart = $blueDart;
    }

    public function track(Request $request)
    {
		
        $request->validate([
            'awb' => 'required|string'
        ]);
		
		

        $trackingData = $this->blueDart->trackOrder($request->awb);

        return response()->json($trackingData);
    }
	
	public function tokenTest()
    {
        $token = $this->blueDart->getToken();
        return response()->json(['token' => $token]);
    }
	
	public function createShipment(Request $request){
		
    // ----------------------------
    // 1️⃣ VALIDATION
    // ----------------------------
    $validator = Validator::make($request->all(), [
        'order_ids' => 'required|array|min:1',
        'order_ids.*' => 'integer',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'message' => implode(' ', $validator->errors()->all()),
            'success' => false,
            'status' => 422,
        ]);
    }

    $results = [];

    // ----------------------------
    // 2️⃣ LOOP THROUGH ORDERS
    // ----------------------------
    foreach ($request->order_ids as $orderId) {
       

        $order = Order::with(['details.product', 'user'])->find($orderId);
		
		 $existingShipment = Shipment::where('order_id', $orderId)
            ->whereNotNull('consignment_number')
            ->where(function ($query) {
                $query->where('status', 'created')
                      ->orWhere('status', 'booked');
            })
            ->first();

        if ($existingShipment) {
            $results[] = [
                'order_id' => $order->order_code,
                'success' => false,
                'message' => "Shipment already exists for order ID {$order->order_code}.",
            ];
            continue;
        }

        if (!$order) {
            $results[] = [
                'order_id' => $orderId,
                'success' => false,
                'message' => "Order not found for order ID {$orderId}.",
            ];
            continue;
        }

        $orderCode = $order->order_code;
		

        // ----------------------------
        // 3️⃣ GET CONSIGNEE ADDRESS
        // ----------------------------
        $userAddress = $order->user_id
			? \App\Models\UserAddress::where('user_id', $order->user_id)
				->where('id', $order->user_address_id)
				->where('status', 1)
				->first()
			: null;

        if ($order->user_id && $userAddress) {
            $consignee = [
                'ConsigneeName'          => $userAddress->name ?? $order->user->name ?? '',
                'ConsigneeAttention'     => $userAddress->name ?? $order->user->name ?? '',
                'ConsigneeAddress1'      => $userAddress->street ?? '',
                'ConsigneeAddress2'      => $userAddress->apartment_suite ?? '',
                'ConsigneeAddress3'      => '',
                'ConsigneeAddressType'   => $userAddress->address_type === 'office' ? 'O' : 'R',
                'ConsigneeEmailID'       => $userAddress->email ?? $order->user->email ?? '',
                'ConsigneeMobile'        => $userAddress->phone_number ?? '',
                'ConsigneeTelephone'     => '',
                'ConsigneePincode'       => $userAddress->zipcode ?? '144021',
                'ConsigneeGSTNumber'     => $order->user->gst_number ?? '',
                'ConsigneeLatitude'      => '',
                'ConsigneeLongitude'     => '',
                'ConsigneeMaskedContactNumber' => '',
            ];
        } else {
            $consignee = [
                'ConsigneeName'          => $order->guest_name ?? 'Guest User',
                'ConsigneeAttention'     => $order->guest_name ?? 'Guest User',
                'ConsigneeAddress1'      => $order->guest_shipping_address ?? '',
                'ConsigneeAddress2'      => $order->guest_billing_address ?? '',
                'ConsigneeAddress3'      => $order->guest_landmark ?? '',
                'ConsigneeAddressType'   => 'R',
                'ConsigneeEmailID'       => $order->guest_email ?? '',
                'ConsigneeMobile'        => $order->guest_phone ?? '',
                'ConsigneeTelephone'     => $order->guest_phone ?? '',
                'ConsigneePincode'       => $order->guest_pincode ?? '144021',
                'ConsigneeGSTNumber'     => '',
                'ConsigneeLatitude'      => '',
                'ConsigneeLongitude'     => '',
                'ConsigneeMaskedContactNumber' => '',
            ];
        }

        // ----------------------------
        // 4️⃣ VALIDATE PINCODE
        // ----------------------------
        $consignee['ConsigneePincode'] = preg_match('/^\d{6}$/', $consignee['ConsigneePincode'])
            ? $consignee['ConsigneePincode']
            : '144021';

        // ----------------------------
        // 5️⃣ CALCULATE TOTAL WEIGHT
        // ----------------------------
        $totalWeight = $order->details->sum(function ($detail) {
            return ($detail->product->weight ?? 0.5) * ($detail->quantity ?? 1);
        }) ?: 0.5;

        // ----------------------------
        // 6️⃣ DETERMINE PAYMENT TYPE AND COLLECTABLE AMOUNT
        // ----------------------------
		// Build dimensions array
			$dimensionsArray = [];

			foreach ($order->details as $item) {
				$qty = $item->quantity ?? 1;

				for ($i = 0; $i < $qty; $i++) {
					$dimensionsArray[] = [
						"Length"  => max(1, $item->product->length ?? 10),
						"Breadth" => max(1, $item->product->width ?? 10),
						"Height"  => max(1, $item->product->height ?? 10),
					];
				}
			}

		// Ensure ActualWeight is > 0
		$totalWeight = max(0.1, $totalWeight);

		$isCod = in_array(strtolower($order->payment_type), ['cod', 'dod', 'dodfod']);

		// Only set collectable amount if COD/DOD
		$collectableAmount = $isCod ? (float) setting('shipping_charge') : 0;

		// ProductType = 1 for COD/DOD, 0 for prepaid
		$productType = $isCod ? 1 : 0;

			
		

        $productType = $collectableAmount > 0 ? 1 : 0;

        // ----------------------------
        // 7️⃣ PREPARE ITEM DETAILS
        // ----------------------------
        $itemDetails = $order->details->map(function ($detail) {
            return [
                'ItemID'       => $detail->id,
                'ItemName'     => $detail->product->name ?? '',
                'ItemQuantity' => $detail->quantity ?? 1,
                'ItemValue'    => $detail->price ?? 0,
                'ItemWeight'   => $detail->product->weight ?? 0.5,
            ];
        })->toArray();

        // ----------------------------
        // 8️⃣ PREPARE SERVICES
        // ----------------------------
        $pickupDate = "/Date(" . (time() * 1000) . ")/";
        $pickupTime = "1600";

        $services = [
            "AWBNo"                => "",
            "ActualWeight"         => $totalWeight,
            "CollectableAmount"    => 0,
            "Commodity"            => (object)[],
            "CreditReferenceNo"    => $orderCode,
            "DeclaredValue" => (float) $order->final_amount,
            "Dimensions" => $dimensionsArray,
            "PDFOutputNotRequired" => false,
            "PackType"             => "", // must be 1 character
            "PickupDate"           => $pickupDate,
            "PickupTime"           => $pickupTime,
            "PieceCount"           => 1,
            "ProductCode"          => "D",
            "ProductType"          => $productType,
            "RegisterPickup"       => true,
            "SpecialInstruction"   => $order->special_instruction ?? '',
            "SubProductCode"       => '',
            "OTPBasedDelivery"     => 0,
            "OTPCode"              => '',
            "itemdtl"              => $itemDetails,
            "noOfDCGiven"          => 0,
        ];

        // ----------------------------
        // 9️⃣ BUILD PAYLOAD
        // ----------------------------
        $payload = [
            "Request" => [
                "Consignee" => $consignee,
                "Returnadds" => [
                    "ManifestNumber" => "",
                    "ReturnAddress1" => "TK Sports Pvt. Ltd., 407, Leather Complex, Kapurthala Road, Jalandhar",
                    "ReturnAddress2" => "TK Sports Pvt. Ltd., 407, Leather Complex, Kapurthala Road, Jalandhar",
                    "ReturnAddress3" => "TK Sports Pvt. Ltd., 407, Leather Complex, Kapurthala Road, Jalandhar",
                    "ReturnContact" => "TYKA Warehouse",
                    "ReturnEmailID" => "",
                    "ReturnLatitude" => "",
                    "ReturnLongitude" => "",
                    "ReturnMaskedContactNumber" => "",
                    "ReturnMobile" => 9876543210,
                    "ReturnPincode" => 144021,
                    "ReturnTelephone" => ""
                ],
                "Services" => $services,
                "Shipper" => [
                    "CustomerAddress1" => "TK Sports Pvt. Ltd., 407, Leather Complex, Kapurthala Road, Jalandhar",
                    "CustomerAddress2" => "TK Sports Pvt. Ltd., 407, Leather Complex, Kapurthala Road, Jalandhar",
                    "CustomerAddress3" => "TK Sports Pvt. Ltd., 407, Leather Complex, Kapurthala Road, Jalandhar",
                    "CustomerCode" => 425810,
                    "CustomerEmailID" => "",
                    "CustomerGSTNumber" => "",
                    "CustomerLatitude" => "",
                    "CustomerLongitude" => "",
                    "CustomerMaskedContactNumber" => "",
                    "CustomerMobile" => 9876543210,
                    "CustomerName" => "TYKA Warehouse",
                    "CustomerPincode" => 144021,
                    "CustomerTelephone" => "",
                    "IsToPayCustomer" => false,
                    "OriginArea" => "JRD",
                    "Sender" => "NDACENTER",
                    "VendorCode" => ""
                ]
            ],
            "Profile" => [
                "LoginID" => "JRD69541",
                "LicenceKey" => "smhgu6urprlmtfuqsy5t6plsmfjl3ngk",
                "Api_type" => "S",
            ],
        ];

        // ----------------------------
        // 🔄 CALL BLUEDART API
        // ----------------------------
        $result = $this->blueDart->generateWaybill($payload, $orderId);

        if (isset($result['data']['GenerateWayBillResult']['AWBPrintContent'])) {
            unset($result['data']['GenerateWayBillResult']['AWBPrintContent']);
        }

        $results[] = array_merge(['order_id' => $orderCode], $result);
    }

    return response()->json([
        'success' => true,
        'status' => 200,
        'results' => $results,
    ]);
}

	
}