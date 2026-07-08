<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductColor extends Model
{
    protected $fillable = [
    'name',
    'hexa_code',
    'hexa_code_2',
    'rgb_code',
	'rgb_code_2',
    'hsv_code',
	'hsv_code_2',
    'status',
];

}
