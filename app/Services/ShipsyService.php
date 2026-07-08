<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ShipsyService
{
    protected function endpoint($path = '')
    {
        return rtrim(config('services.shipsy.endpoint'), '/') . $path;
    }

    public function checkServiceability($origin, $destination)
    {
        $url = $this->endpoint('/api/customer/integration/consignment/serviceability');
        try {
            $response = Http::withHeaders([
                'api-key' => config('services.shipsy.api_key'),
                'Content-Type' => 'application/json',
            ])->timeout(20)
              ->retry(2, 1000)
              ->post($url, [
                  'customer_code' => config('services.shipsy.customer_code'),
                  'origin' => (string) $origin,
                  'destination' => (string) $destination,
              ]);

            return $response->json();
        } catch (Throwable $e) {
            Log::error('🚨 Shipsy serviceability exception', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function sendConsignments(array $payload)
	{
		$url = 'https://dtdcapi.shipsy.io/api/customer/integration/consignment/softdata';

		$response = Http::withHeaders([
			'api-key' => 'c4254bd00a9681b050c880ebb0a681',
			'Content-Type' => 'application/json',
		])->timeout(30)->post($url, $payload);

		return $response->json();
	}

}
