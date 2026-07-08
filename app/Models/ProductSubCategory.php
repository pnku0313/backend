<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductSubCategory extends Model
{
	public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function children()
    {
        return $this->hasMany(ChildCategory::class, 'product_subcategory_id');
    }
    public function parent_category(){
		return $this->belongsTo(ProductCategory::class,'product_category_id');
	}
	 public function products(){
        return $this->belongsToMany(
            Product::class,
            'product_to_product_sub_category',
            'product_sub_category_id', 
            'product_id'               
        )->withTimestamps();
    }
}
