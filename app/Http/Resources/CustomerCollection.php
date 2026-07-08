<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use App\Models\UserAddress;
use App\Models\Order;
use App\Http\Resources\UserAddressCollection;
use App\Http\Resources\AdminOrderListCollection;


class CustomerCollection extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'data' => $this->collection->map(function ($data) {
                return [
                    'id'             => (int) $data->id,
                    'name'           => $data->name,
                    'email'          => $data->email,
                    'email_verified' => !empty($data->email_verified_at),
                    'phone'          => $data->phone,
                    'gender'         => $data->gender,
                    'status'         => $data->status,
                    'avatar'         => $data->avatar ? asset('storage/' . $data->avatar) : null,
                    'user_type'      => $data->user_type,
                    'created_at'     => $data->created_at,
                    'updated_at'     => $data->updated_at,
                    'roles'          => $data->roles->map(function ($role) {
                        return [
                            'id'        => $role->id,
                            'role_name' => $role->name,
                        ];
                    }),
                    'detail_links'   => [
                        'single_user' => route('customers.show', $data->id),
                    ],
                ];
            }),
        ];
    }

    


    public function with($request)
    {
        return [
            'success' => true,
            'status'  => 200,
        ];
    }
}
