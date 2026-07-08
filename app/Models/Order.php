<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
  protected $fillable = [
        'user_id','user_address_id','order_code','shipping_address','billing_address',
        'user_address_detail','transaction_id','payment_type','total_amount','order_date',
        'order_status','cancellation_reason','payment_status','session_id',
        'discount_amount','final_amount','coupon_id','cart_id','guest_token',
		'shipping_charge',
		'guest_name',
		'guest_shipping_address',
		'guest_email',
		'guest_phone',
		'guest_billing_address',
		'guest_city',
		'guest_state',
		'guest_country',
		'guest_pincode',
    ];
	protected $casts = [
        'user_address_detail' => 'array',
        'order_date' => 'date',
    ];

    public function details()
    {
        return $this->hasMany(OrderDetail::class, 'order_id');
    }
	public function cart()
    {
        return $this->belongsTo(Cart::class,'cart_id');
    }
	public function user()
    {
        return $this->belongsTo(User::class,'user_id');
    }
	public function address()
    {
        return $this->belongsTo(UserAddress::class,'user_address_id');
    }
	public function coupon()
    {
        return $this->belongsTo(ProductCoupon::class,'coupon_id');
    }
	public function shipments()
    {
        return $this->hasMany(Shipment::class, 'order_id');
    }
	
	public function country(){
		return $this->belongsTo(Country::class,'guest_country');
		
	}
	public function state(){
		return $this->belongsTo(State::class,'guest_state');
		
	}
	public function city(){
		return $this->belongsTo(City::class,'guest_city');
		
	}
	
}
