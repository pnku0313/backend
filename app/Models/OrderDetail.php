<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderDetail extends Model
{
   protected $fillable = [
        'order_id','product_id','color_id','size_id','variant_details','payment_id','price',
        'sub_total','tax','shipping_cost','quantity','payment_status','transaction_id',
        'customer_id','payment_type','delivery_status','billing_address','status','created',
        'card_expire','card_name','card_email','remarks',
    ];

    protected $casts = [
        'variant_details' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
	public function product()
	{
		return $this->belongsTo(Product::class);
	}
	public function color()
	{
		return $this->belongsTo(ProductColor::class);
	}

	public function size()
	{
		return $this->belongsTo(ProductSize::class);
	}
}
