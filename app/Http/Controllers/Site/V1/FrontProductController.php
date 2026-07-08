<?php

namespace App\Http\Controllers\Site\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\ProductCollection;
use App\Http\Resources\ProductDetailCollection;
class FrontProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
     public function index(Request $request){
		$search = $request->get('search');
		$sort = $request->get('sort', 'desc');
		$shop_query = Product::query();

		if (!empty($search)) {
			$shop_query->where(function ($query) use ($search) {
				$query->where('name', 'like', "%{$search}%")
					  ->orWhere('price', 'like', "%{$search}%");
					  
			});
		}

		return new ProductCollection(
			$shop_query->orderBy('created_at', $sort)->paginate(20)
		);
	}

    /**
     * Show the form for creating a new resource.
     */
    public function create(){
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request){
        //
    }

    /**
     * Display the specified resource.
     */


    /**
     * Show the form for editing the specified resource.
     */
   public function show(string $slug){
		$product = Product::with([
			'tags', 
			'headCategories', 
			'parentCategories', 
			'childCategories', 
			'variants.color', 
			'variants.size', 
			'variants.images',
			'relatedProducts'
		])->where('slug', $slug)->first();

		if (!$product) {
			return response()->json([
				'status'  => 404,
				'success' => false,
				'message' => 'Product not found.'
			], 404);
		}

		// --- Handle variant default images ---
		foreach ($product->variants as $variant) {
			if ($variant->images->isEmpty()) {
				$baseVariant = $product->variants
					->where('color_id', $variant->color_id)
					->where('size_id', $variant->size_id)
					->first();
				if (!$baseVariant || $baseVariant->images->isEmpty()) {
					$baseVariant = $product->variants
						->where('color_id', $variant->color_id)
						->first();
				}
				if ($baseVariant && $baseVariant->images->isNotEmpty()) {
					$variant->setRelation('images', $baseVariant->images);
				}
			}

			$defaultImage = $variant->images->where('is_default', 1)->first();
			if (!$defaultImage) $defaultImage = $variant->images->first();

			$variant->variant_default_image = $defaultImage
				? asset('storage/' . $defaultImage->image)
				: null;
		}

		// --- Ratings / Reviews ---
		$reviewsQuery = ProductReview::where('product_id', $product->id)
			->where('is_active', 1)
			->with('user:id,name');

		$reviews = $reviewsQuery->get()->map(function($review) {
			return [
				'user_name'    => $review->user->name ?? 'Anonymous',
				'rating_value' => $review->rating_value,
				'rating_title' => $review->rating_title,
				'rating_desc'  => $review->rating_desc,
				'created_at'   => $review->created_at->format('Y-m-d H:i:s')
			];
		});

		$countRatings = [
			'1' => $reviewsQuery->where('rating_value', 1)->count(),
			'2' => $reviewsQuery->where('rating_value', 2)->count(),
			'3' => $reviewsQuery->where('rating_value', 3)->count(),
			'4' => $reviewsQuery->where('rating_value', 4)->count(),
			'5' => $reviewsQuery->where('rating_value', 5)->count(),
		];

		$averageRating = round($product->average_rating ?? 0);
		$star = match($averageRating) {
			0 => 'zero',
			1 => 'one',
			2 => 'two',
			3 => 'three',
			4 => 'four',
			5 => 'five',
			default => 'zero'
		};

		// Attach reviews info to the product object
		$product->reviews      = $reviews;
		$product->rating_counts = $countRatings;
		$product->star          = $star;
		$product->total_ratings = $reviewsQuery->count();

		return new ProductDetailCollection(collect([$product]));
	}




    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id){
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
	
	public function new_arrivals(Request $request){
    $perPage = $request->get('per_page', 10);
    $sort = $request->get('sort', 'desc');

    $products = Product::with([
        'variants' => function ($v) {
            $v->select('id', 'product_id', 'color_id', 'size_id', 'stock')
              ->with([
                  'color:id,name,hexa_code,hexa_code_2',
                  'size:id,name',
                  'images:id,product_variant_id,image,is_default'
              ]);
        }
		])
		->where('status', true)
		->where('new', true)
		->select('id', 'name', 'slug', 'price', 'cost_price', 'selling_price', 'default_image', 'created_at')
		->orderBy('created_at', $sort)
		->paginate($perPage);

    // Transform images into full URLs
		$products->getCollection()->transform(function ($product) {
			// product default image
			$product->default_image = $product->default_image
				? asset('storage/' . $product->default_image)
				: null;

			// variant default image
			foreach ($product->variants as $variant) {
				$defaultImage = $variant->images->where('is_default', 1)->first();
				if (!$defaultImage) {
					$defaultImage = $variant->images->first(); // fallback
				}
				$variant->variant_default_image = $defaultImage
					? asset('storage/' . $defaultImage->image)
					: null;
			}

			return $product;
		});

		return response()->json([
			'status'  => true,
			'message' => 'New arrivals fetched successfully',
			'data'    => $products
		]);
	}

}
