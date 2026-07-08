<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use App\Http\Resources\UserProfileDetailCollection;
use App\Http\Resources\UserAddressDetailCollection;
use App\Http\Resources\OrderDetailCollection;
use App\Http\Resources\CouponDetailCollection;
use App\Models\User;
use App\Models\ProductCoupon;
use App\Models\OrderDetail;
use App\Models\UserAddress;
use App\Http\Resources\ShippingCollection;
use App\Models\Shipment;

class AdminOrderDetailCollection extends ResourceCollection
{
    public function toArray($request): array
    {
        $data = isset($this->collection[0]) ? $this->collection[0] : null;

        if (!$data) {
            return [];
        }

        return [
            'id' => (int) $data->id,
            'user_id' => $data->user_id,
			'guest_token' => $data->guest_token,
			'guest_name' => $data->guest_name,
			'guest_email' => $data->guest_email,
			'guest_phone' => $data->guest_phone,
			'guest_shipping_address' => $data->guest_shipping_address,
			'guest_billing_address' => $data->guest_billing_address,
            'user_address_id' => $data->user_address_id,
            'order_code' => $data->order_code,
            'shipping_address' => $data->shipping_address,
            'billing_address' => $data->billing_address,
            'user_address_detail' => $data->user_address_detail,
            'transaction_id' => $data->transaction_id,
            'payment_type' => $data->payment_type,
            'total_amount' => $data->total_amount,
			'discount_amount' => $data->discount_amount,
			'final_amount' => $data->final_amount,
			'shipping_charge' => $data->shipping_charge,
			'coupon_id' => $data->coupon_id,
            'order_date' => $data->order_date,
            'order_status' => $data->order_status,
            'cancellation_reason' => $data->cancellation_reason,
            'payment_status' => $data->payment_status,
            'created_at' => $data->created_at?->toDateTimeString(),
            'updated_at' => $data->updated_at?->toDateTimeString(),
			'users' => $this->user($data->user_id),
			'user_address' => $this->user_address($data->user_address_id,$data->user_id),
			'order_details' => $this->order_details($data->id),
			'coupon_id' => $this->coupon($data->coupon_id),
			'shipping_detail' => $this->shipping($data->id),
        ];
    }
	protected function shipping($id)
	{
		return new ShippingCollection(
			Shipment::where('order_id', $id)
				->whereNotNull('consignment_number')
				->get()
		);
	}

	protected function user($id){
      return new UserProfileDetailCollection(User::where('id',$id)->where('status',1)->get());
    }
	protected function user_address($id, $user_id){
		return new UserAddressDetailCollection(
			UserAddress::where('id', $id)->where('user_id', $user_id)->get()
		);
	}
	protected function coupon($id){
      return new CouponDetailCollection(ProductCoupon::where('id',$id)->get());
    }
	protected function order_details($id){
      return new OrderDetailCollection(OrderDetail::where('order_id',$id)->get());
    }
    public function with($request): array
    {
        return [
            'success' => true,
            'status'  => 200,
        ];
    }
}
