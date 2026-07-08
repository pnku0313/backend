<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
class ConsignmentController extends Controller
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
 public function store(Request $request)
{
    $payload = [
        "consignments" => [
            [
                "customer_code" => "GL9355",
                "service_type_id" => "B2C PRIORITY",
                "load_type" => "NON-DOCUMENT",
                "consignment_type" => "FORWARD",
                "dimension_unit" => "cm",
                "length" => 10,
                "width" => 10,
                "height" => 10,
                "weight_unit" => "kg",
                "weight" => 0.5,
                "declared_value" => round(500, 2), // ✅ Fixed - always has a numeric value
                "eway_bill" => "",
                "invoice_number" => "INV-125",
                "invoice_date" => date('Y-m-d'),
                "num_pieces" => 1,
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
                "destination_details" => [
                    "name" => "Simranjit Singh",
                    "phone" => "918070988880",
                    "address_line_1" => "Vill Sadhu Chak Dist Gurdaspur",
                    "address_line_2" => "Tarkhana Mohala",
                    "pincode" => "110001",
                    "city" => "Gurdaspur",
                    "state" => "Punjab",
                    "email" => "simranjit.3384@gmail.com",
                ],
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
                "customer_reference_number" => "ORD000004",
                "cod_collection_mode" => "",
                "cod_amount" => 0,
                "commodity_id" => 38,
                "description" => "Order containing 1 product(s) via Air",
            ],
        ],
    ];

    // ✅ Send request to Shipsy / DTDC API
		$response = Http::withHeaders([
			'api-key' => 'c4254bd00a9681b050c880ebb0a681', // Replace with your live API key
			'Content-Type' => 'application/json',
		])
        ->timeout(30)
        ->post('https://dtdcapi.shipsy.io/api/customer/integration/consignment/softdata', $payload);

    // ✅ Return response
    return response()->json([
        'request_payload' => $payload,
        'response' => $response->json(),
        'status_code' => $response->status(),
    ]);
}


public function bluedartLogin()
    {
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://apigateway.bluedart.com/in/transportation/token/v1/login',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => [
                'ClientID: j4oUpX9D0gezgh4uH1PgpaOWzkTRXp1c',
                'clientSecret: fNIYI87EQr6i9RlO',
            ],
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $response = curl_exec($curl);
        $error    = curl_error($curl);
        curl_close($curl);

        if ($error) {
            return response()->json([
                "status" => "error",
                "message" => "Failed to connect to BlueDart API",
                "error" => $error
            ], 500);
        }

        return response()->json([
            "status"   => "success",
            "response" => json_decode($response, true) ?: $response
        ]);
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
	 public function generateWaybill(Request $request)
    {
        try {
            $url = "https://apigateway.bluedart.com/in/transportation/waybill/v1/GenerateWayBill";

            $payload = [
                "Request" => [
                    "Consignee" => [
                        "ConsigneeAddress1" => "Test Cngee Addr1",
                        "ConsigneeAddress2" => "Test Cngee Addr2",
                        "ConsigneeAddress3" => "Test Cngee Addr3",
                        "ConsigneeAddressType" => "R",
                        "ConsigneeAttention" => "ABCD",
                        "ConsigneeEmailID" => "",
                        "ConsigneeGSTNumber" => "",
                        "ConsigneeLatitude" => "",
                        "ConsigneeLongitude" => "",
                        "ConsigneeMaskedContactNumber" => "",
                        "ConsigneeMobile" => 9995554441,
                        "ConsigneeName" => "Test Consignee Name",
                        "ConsigneePincode" => 110027,
                        "ConsigneeTelephone" => ""
                    ],
                    "Returnadds" => [
                        "ManifestNumber" => "",
                        "ReturnAddress1" => "Test RTO Addr1",
                        "ReturnAddress2" => "Test RTO Addr2",
                        "ReturnAddress3" => "Test RTO Addr3",
                        "ReturnContact" => "Test RTO",
                        "ReturnEmailID" => "",
                        "ReturnLatitude" => "",
                        "ReturnLongitude" => "",
                        "ReturnMaskedContactNumber" => "",
                        "ReturnMobile" => 9995554447,
                        "ReturnPincode" => 400057,
                        "ReturnTelephone" => ""
                    ],
                    "Services" => [
                        "AWBNo" => "",
                        "ActualWeight" => 0.5,
                        "CollectableAmount" => 30,
                        "Commodity" => (object)[],
                        "CreditReferenceNo" => "PNKU1500",
                        "DeclaredValue" => 1550.52,
                        "Dimensions" => [
                            [
                                "Length" => 10,
                                "Breadth" => 5,
                                "Height" => 2
                            ]
                        ],
                        "PDFOutputNotRequired" => false, // ✅ ask BlueDart to return PDF
                        "PackType" => "",
                        "PickupDate" => "/Date(1758345919)/",
                        "PickupTime" => "1600",
                        "PieceCount" => 1,
                        "ProductCode" => "D",
                        "ProductType" => 0,
                        "RegisterPickup" => true,
                        "SpecialInstruction" => "",
                        "SubProductCode" => "",
                        "OTPBasedDelivery" => 0,
                        "OTPCode" => "",
                        "itemdtl" => [],
                        "noOfDCGiven" => 0
                    ],
                    "Shipper" => [
                        "CustomerAddress1" => "Test Cust Addr1",
                        "CustomerAddress2" => "Test Cust Addr2",
                        "CustomerAddress3" => "Test Cust Addr3",
                        "CustomerCode" => 425810, // prepaid:423684
                        "CustomerEmailID" => "",
                        "CustomerGSTNumber" => "",
                        "CustomerLatitude" => "",
                        "CustomerLongitude" => "",
                        "CustomerMaskedContactNumber" => "",
                        "CustomerMobile" => 9996665554,
                        "CustomerName" => "Test Cust Name",
                        "CustomerPincode" => 110030,
                        "CustomerTelephone" => "",
                        "IsToPayCustomer" => false,
                        "OriginArea" => "JRD",
                        "Sender" => "Tyka Sports",
                        "VendorCode" => ""
                    ]
                ],
                "Profile" => [
                    "LoginID"   => "JRD69541",
                    "LicenceKey"=> "smhgu6urprlmtfuqsy5t6plsmfjl3ngk",
                    "Api_type"  => "S"
                ]
            ];

            $response = Http::withHeaders([
                "content-type" => "application/json",
                "JWTToken"     => "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJzdWIiOiJzdWJqZWN0LXN1YmplY3QiLCJhdWQiOlsiYXVkaWVuY2UxIiwiYXVkaWVuY2UyIl0sImlzcyI6InVybjpcL1wvYXBpZ2VlLWVkZ2UtSldULXBvbGljeS10ZXN0IiwiZXhwIjoxNzYxNDc0NTQ1LCJpYXQiOjE3NjEzODgxNDUsImp0aSI6IjQ3NWFmMTQzLThiMTUtNDdhZS04MjkxLTJiN2M1NDNhNGI5MSJ9.1fVDbGBNFUfXPBaS9vXG8zNqWqJ34_2nY5zCvSNbXkQ"
            ])->withoutVerifying()->post($url, $payload);

            $data = $response->json();

            // ✅ check if BlueDart returned a PDF
            $awbContent = $data['GenerateWayBillResult']['AWBPrintContent'] ?? null;
            $mpsContent = $data['GenerateWayBillResult']['MPSLabelPrintContent'] ?? null;

            if ($awbContent) {
                if (is_array($awbContent)) {
                    // Convert array of integers to binary string
                    $pdfBinary = implode(array_map("chr", $awbContent));
                } else {
                    $pdfBinary = $awbContent; // in case future response is already a string
                }

                return response($pdfBinary, 200)
                    ->header('Content-Type', 'application/pdf')
                    ->header('Content-Disposition', 'inline; filename="awb_label.pdf"');
            } elseif ($mpsContent) {
                if (is_array($mpsContent)) {
                    $pdfBinary = implode(array_map("chr", $mpsContent));
                } else {
                    $pdfBinary = $mpsContent;
                }

                return response($pdfBinary, 200)
                    ->header('Content-Type', 'application/pdf')
                    ->header('Content-Disposition', 'inline; filename="mps_label.pdf"');
            }


            // fallback → just return JSON if no label found
            return response()->json([
                "success" => $response->successful(),
                "status"  => $response->status(),
                "data"    => $data,
            ], $response->status());

        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => $e->getMessage()
            ], 500);
        }
    }
}
