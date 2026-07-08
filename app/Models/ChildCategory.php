<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChildCategory extends Model
{
    public function parent_category(){
		return $this->belongsTo(ProductCategory::class,'product_category_id');
	}
	public function child_category(){
		return $this->belongsTo(ProductSubCategory::class,'product_subcategory_id');
	}
	
	public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function subcategory()
    {
        return $this->belongsTo(ProductSubCategory::class, 'product_subcategory_id');
    }
	public function products(){
        return $this->belongsToMany(
            Product::class,
            'product_to_child_category', // pivot table
            'child_category_id',         // this model FK
            'product_id'                 // related model FK
        )->withTimestamps();
    }
}
