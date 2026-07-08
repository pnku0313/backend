<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use App\Models\Country;
use App\Models\State;
use App\Models\City;
use App\Models\User;

class UserAddressDetailCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $data = isset($this->collection[0]) ? $this->collection[0] : null;

        if (!$data) {
            return [];
        }

        return [
            'id'             => (int) $data->id,
            'user'           => $this->profile($data->user_id),
			'name'           => $data->name,
			'email'           => $data->email,
            'street'         => $data->street,
            'apartment_suite'=> $data->apartment_suite,
            'zipcode'        => $data->zipcode,
            'country'        => $this->country($data->country_id),
            'state'          => $this->state($data->state_id),
            'city'           => $this->city($data->city_id),
            'status'         => (int) $data->status,
			'address_type'         => $data->address_type,
			'phone_number'         => $data->phone_number,
            'created_at'     => $data->created_at,
            'updated_at'     => $data->updated_at,
        ];
    }

    public function with($request)
    {
        return [
            'success' => true,
            'status'  => 200
        ];
    }

    protected function country($id)
    {
        return $id ? Country::find($id) : null;
    }

    protected function state($id)
    {
        return $id ? State::find($id) : null;
    }

    protected function city($id)
    {
        return $id ? City::find($id) : null;
    }

    protected function profile($id)
    {
        return $id ? User::find($id) : null;
    }
}
