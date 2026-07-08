<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use App\Models\Shipment;
use Illuminate\Support\Facades\Storage;

class BlueDartService
{
    protected $token;

    public function getToken()
    {
        if ($this->token) {
            return $this->token;
        }

        $url = config('bluedart.sandbox') 
            ? config('bluedart.sandbox_token_url') 
            : config('bluedart.production_token_url');

/*         $response = Http::withHeaders([
            'ClientID' => config('bluedart.client_id'),
            'clientSecret' => config('bluedart.client_secret')
        ])->get($url); */
		
		$response = Http::withoutVerifying()->withHeaders([
            'ClientID' => env('BLUEDART_CLIENT_ID'),
            'clientSecret' => env('BLUEDART_CLIENT_SECRET'),
        ])->get(env('BLUEDART_LOGIN_URL'));

        /* if ($response->successful()) {
            $data = $response->json();
            $this->token = $data['JWTToken'] ?? 'MOCK_SANDBOX_TOKEN';
            return $this->token;
        }

        return 'MOCK_SANDBOX_TOKEN'; // Always return a mock token for sandbox testing */
		
		  $data = $response->json();
		  
		
		  
        $token = $data['JWTToken'] ?? null;
		return $token;
    }

    public function trackOrder($awb)
    {
        $token = $this->getToken();

        if (!$token) {
            return ['error' => 'Unable to get access token'];
        }

        // Sandbox mock response
        if (config('bluedart.sandbox')) {
			
            return $this->mockTrackingResponse($awb);
        }

        // Production call
        $trackingUrl = config('bluedart.tracking_url_production') . $awb;

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token
        ])->get($trackingUrl);

        if ($response->successful()) {
            return $response->json();
        }

        return ['error' => 'Unable to fetch tracking info', 'details' => $response->body()];
    }
	
	
	public function generateWaybill(array $shipment, $orderId){
    try {
        
        $token = $this->getToken();

        $response = Http::withoutVerifying()
            ->withHeaders([
                'Content-Type' => 'application/json',
                'JWTToken'     => $token,
            ])
            ->post(env('BLUEDART_WAYBILL_URL'), $shipment);

        $data = $response->json();

        if (!isset($data['GenerateWayBillResult'])) {
            return [
                'success' => false,
                'status'  => $response->status(),
                'message' => 'Invalid API response from BlueDart.',
                'data'    => $data,
            ];
        }

        $result = $data['GenerateWayBillResult'];
        $awbNumber = $result['AWBNo'] ?? null;
        $awbContent = $result['AWBPrintContent'] ?? null;

        $labelPath = null;
        if ($awbContent) {
            // BlueDart sends PDF as array of bytes → convert to binary string
            $pdfBinary = is_array($awbContent)
                ? implode(array_map('chr', $awbContent))
                : $awbContent;

            $labelPath = "labels/bluedart_{$awbNumber}.pdf";
            Storage::disk('public')->put($labelPath, $pdfBinary);
        }

        // 🔹 Step 5: Save shipment record
        $shipmentModel = Shipment::create([
            'order_id'                  => $orderId,
            'customer_reference_number' => $shipment['Request']['Services']['CreditReferenceNo'] ?? null,
            'consignment_number'        => $awbNumber,
            'carrier_name'              => 'bluedart',
            'service_type'              => $shipment['Request']['Services']['ProductCode'] ?? null,
            'status'                    => $awbNumber ? 'booked' : 'failed',
            'tracking_url'              => $awbNumber
                ? "https://bluedart.com/tracking?awb={$awbNumber}"
                : null,
            'payload'                   => json_encode($shipment),
            'response'                  => json_encode($data),
            'label_path'                => $labelPath,
            'last_synced_at'            => now(),
        ]);

        // 🔹 Step 6: Return unified response
        return [
            'success'      => $response->successful(),
            'status'       => $response->status(),
            'awb_no'       => $awbNumber,
            'label_path'   => $labelPath ? asset("storage/{$labelPath}") : null,
            'shipment_id'  => $shipmentModel->id,
            'data'         => $data,
        ];
    } catch (\Throwable $e) {
        // 🔹 Handle exceptions safely
        return [
            'success' => false,
            'status'  => 500,
            'message' => $e->getMessage(),
        ];
    }
}



    private function mockTrackingResponse($awb)
    {
        // Mock data simulating real tracking
        return [
            'awb' => $awb,
            'status' => 'In Transit',
            'history' => [
                [
                    'date' => now()->subDays(2)->format('Y-m-d'),
                    'time' => '10:00',
                    'location' => 'Lucknow',
                    'description' => 'Shipment received at origin'
                ],
                [
                    'date' => now()->subDays(1)->format('Y-m-d'),
                    'time' => '14:00',
                    'location' => 'Delhi',
                    'description' => 'Shipment departed from transit hub'
                ]
            ]
        ];
    }
}
