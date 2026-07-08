<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
	protected $fillable = [
        'product_id',
        'color_id',
        'size_id',
        'stock',
        'sku',
		'price',
        'status',
    ];
	public function images()
	{
		return $this->hasMany(ProductVariantImage::class, 'product_variant_id');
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
