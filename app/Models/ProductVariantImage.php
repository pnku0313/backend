<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariantImage extends Model
{
   protected $fillable = [
        'product_variant_id',
        'image',
		'color_id',
		'size_id',
        'is_default',
    ];

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
