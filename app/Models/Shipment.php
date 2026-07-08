<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Shipment extends Model{
	
    protected $casts = [
        'payload' => 'array',
        'response' => 'array',
        'last_synced_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    protected $fillable = [
        'order_id',
        'customer_reference_number',
        'consignment_number',
        'carrier_name',         // new
        'service_type',
        'status',
        'tracking_url',         // new
        'attempts',             // new
        'payload',
        'response',
        'label_path',
        'last_synced_at',       // new
        'delivered_at',         // new
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
