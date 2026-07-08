<?php

namespace App\Jobs;

use App\Models\Shipment;
use App\Services\ShipsyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SendConsignmentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public Shipment $shipment;
    public $tries = 3;
    public $backoff = [60, 300, 900];

    public function __construct(Shipment $shipment)
    {
        $this->shipment = $shipment;
    }

    public function handle(ShipsyService $shipsy)
    {
        try {
            Log::info('📦 Sending consignment', ['shipment_id' => $this->shipment->id]);
            $response = $shipsy->sendConsignments($this->shipment->payload['consignments']);
            $this->shipment->update(['response' => $response]);

            $first = $response['data'][0] ?? null;
            if (empty($first) || !$first['success']) {
                $this->shipment->update(['status' => 'failed']);
                Log::warning('⚠️ Consignment creation failed', ['response' => $response]);
                return;
            }

            $ref = $first['reference_number'] ?? null;
            $piece = $first['pieces'][0]['reference_number'] ?? null;

            $this->shipment->update([
                'status' => 'created',
                'consignment_number' => $ref,
                'piece_number' => $piece,
            ]);

            Log::info('✅ Shipment created', [
                'consignment_number' => $ref,
                'piece_number' => $piece,
            ]);
        } catch (Throwable $e) {
            Log::error('🚨 Job failed', ['error' => $e->getMessage()]);
            $this->shipment->update(['status' => 'failed', 'response' => ['error' => $e->getMessage()]]);
        }
    }
}
