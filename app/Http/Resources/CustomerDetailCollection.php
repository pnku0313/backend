<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use App\Models\UserAddress;
use App\Models\Order;
use App\Http\Resources\UserAddressCollection;
use App\Http\Resources\AdminOrderListCollection;
class CustomerDetailCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = isset($this->collection[0]) ? $this->collection[0] : null;

        if (!$data) {
            return [];
        }

         return [
                    'id'             => (int) $data->id,
                    'name'           => $data->name,
                    'email'          => $data->email,
                    'email_verified' => !empty($data->email_verified_at),
                    'phone'          => $data->phone,
                    'gender'         => $data->gender,
                    'status'         => $data->status,
                    'avatar'         => $data->avatar ? asset('storage/' . $data->avatar) : null,
                    'address'        => $this->getAddresses($data->id),
                    'orders'         => $this->getOrders($data->id),
                    'user_type'      => $data->user_type,
                    'created_at'     => $data->created_at,
                    'updated_at'     => $data->updated_at,
                    'roles'          => $data->roles->map(function ($role) {
                        return [
                            'id'        => $role->id,
                            'role_name' => $role->name,
                        ];
                    }),
                ];
    }
	protected function getAddresses($id)
    {
        return new UserAddressCollection(UserAddress::where('user_id', $id)->get());
    }

    protected function getOrders($id){
       return new AdminOrderListCollection(Order::where('user_id', $id)->get());
    }
    public function with($request)
    {
        return [
            'success' => true,
            'status' => 200,
        ];
    }
}
