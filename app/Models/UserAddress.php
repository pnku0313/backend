<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserAddress extends Model
{
	protected $fillable = [
    'user_id',
	'name',
	'email',
    'street',
    'apartment_suite',
    'zipcode',
    'country_id',
    'state_id',
    'city_id',
    'status',
	'address_type',
	'phone_number',
    'created_at',
    'updated_at',
];

    public function user(){
		return $this->belongsTo(User::class,'user_address_id');
		
	}
	public function country(){
		return $this->belongsTo(Country::class,'country_id');
		
	}
	public function state(){
		return $this->belongsTo(State::class,'state_id');
		
	}
	public function city(){
		return $this->belongsTo(City::class,'city_id');
		
	}
}
