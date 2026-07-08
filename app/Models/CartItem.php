<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
	  protected $fillable = [
        'cart_id',
        'product_id',
        'color_id',
        'size_id',
        'quantity',
        'price',
        'total',
    ];
    public function cart(){
		return $this->belongsTo(Cart::class,'cart_id');
	}
	public function product()
	{
		return $this->belongsTo(Product::class);
	}

	public function color()
	{
		return $this->belongsTo(ProductColor::class, 'color_id');
	}

	public function size()
	{
		return $this->belongsTo(ProductSize::class, 'size_id');
	}

}
