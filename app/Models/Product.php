<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
    'name',
    'slug',
    'short_description',
    'description',
    'price',
    'stock',
    'weight',
    'length',
    'width',
    'height',
    'status',
    'new',
    'featured',
    'top_selling',
    'sale',
    'viewed',
    'average_rating',
    'total_rating',
    'video_url',
    'meta_title',
    'meta_description',
    'meta_keywords',
    'sku',
    'hsn',
    'cost_price',
    'selling_price',
    'discount_id',
    'gst',
	'gst_type',
    'season_id',
    'fabric_id',
    'brand_id',
    'default_image',
    'color_ids',
    'size_ids',
	'article_code',
];

// In App\Models\Product.php

	public function scopeSearch($query, $term){
		if (!$term) return $query;

		$term = "%{$term}%";

		return $query->where(function($q) use ($term) {
			$q->where('name', 'like', $term)
			  ->orWhere('slug', 'like', $term)
			  ->orWhere('sku', 'like', $term)
			  ->orWhere('short_description', 'like', $term)
			  ->orWhere('description', 'like', $term)
			  ->orWhere('meta_title', 'like', $term)
			  ->orWhere('meta_description', 'like', $term)
			  ->orWhere('meta_keywords', 'like', $term)
			  ->orWhereHas('brand', fn($b) => $b->where('name', 'like', $term))
			  ->orWhereHas('headCategories', fn($c) => $c->where('name', 'like', $term))
			  ->orWhereHas('tags', fn($t) => $t->where('name', 'like', $term));
		});
	}

 // 🔹 Product belongs to one season
    public function season()
    {
        return $this->belongsTo(Season::class);
    }

    // 🔹 Product belongs to one fabric
    public function fabric()
    {
        return $this->belongsTo(FabricType::class);
    }

    // 🔹 Product belongs to one brand
    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }
	public function discount()
    {
        return $this->belongsTo(Discount::class);
    }

    // 🔹 Multiple product images
    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    // 🔹 Product variants
    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    // 🔹 Tags (many-to-many)
    public function tags()
    {
        return $this->belongsToMany(ProductTag::class, 'product_product_tag', 'product_id', 'product_tag_id')->withTimestamps();
    }

    // 🔹 Head categories (many-to-many)
    public function headCategories()
    {
        return $this->belongsToMany(ProductCategory::class, 'product_to_product_category', 'product_id', 'product_category_id')
                    ->withTimestamps();
    }

    // 🔹 Parent categories (many-to-many)
    public function parentCategories()
    {
        return $this->belongsToMany(ProductSubCategory::class, 'product_to_product_sub_category', 'product_id', 'product_sub_category_id')
                    ->withTimestamps();
    }

    // 🔹 Child categories (many-to-many)
    public function childCategories()
    {
        return $this->belongsToMany(ChildCategory::class, 'product_to_child_category', 'product_id', 'child_category_id')
                    ->withTimestamps();
    }
	public function defaultVariant(){
		return $this->hasOne(ProductVariant::class)
					->where('status', true);
					/* ->orderBy('id'); */
	}

	


    // 🔹 Related products (self-relationship)
    public function relatedProducts()
    {
        return $this->belongsToMany(Product::class, 'product_related', 'product_id', 'product_related_id');
    }
    
    public function review()
    {
        return $this->hasMany(ProductReview::class)->where('is_active', true);;
        
    }
}
