<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ShippingCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray($request)
    {
        $data = isset($this->collection[0]) ? $this->collection[0] : [];

        if (!$data) {
            return [];
        }
        return [
            'id'                       => (int) $data->id,
            'order_id'                 => (int) $data->order_id,
            'customer_reference_number'=> $data->customer_reference_number,
            'consignment_number'       => $data->consignment_number,
            'carrier_name'             => $data->carrier_name,
            'service_type'             => $data->service_type,
            'status'                   => $data->status,
            'tracking_url'             => $data->tracking_url,
            'attempts'                 => (int) $data->attempts,
			'payload'                   => is_string($data->payload) ? json_decode($data->payload, true) : $data->payload,
            'response'                  => is_string($data->response) ? json_decode($data->response, true) : $data->response,
            'label_path'               => $data->label_path,
            'last_synced_at'           => $data->last_synced_at,
            'delivered_at'             => $data->delivered_at,
            'created_at'               => $data->created_at,
            'updated_at'               => $data->updated_at,
        ];
    }

    /**
     * Add additional meta data with the response.
     */
    public function with($request)
    {
        return [
            'success' => true,
            'status'  => 200,
        ];
    }
}
