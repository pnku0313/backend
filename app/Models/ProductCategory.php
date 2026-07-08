<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ProductCategory extends Model
{
	public function subcategories()
    {
        return $this->hasMany(ProductSubCategory::class,'product_category_id');
    }
    public function parent_category(){
		return $this->belongsTo(ProductCategory::class,'product_category_id');
	}
	public function products()
	{
		return $this->belongsToMany(Product::class, 'product_to_product_category', 'product_category_id', 'product_id')
					->withTimestamps();
	}

}
