<?php
namespace App\Http\Controllers\Site\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\CategoryTreeCollection;
use App\Models\ProductCategory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use App\Http\Resources\ProductCollection;
use App\Models\Product;

class SiteMenuController extends Controller
{
    public function mega(){
		
		/* $data = Cache::remember('mega_menu_v1', now()->addMinutes(60), function () {
			return ProductCategory::with([
				'subcategories.children'
			])->get();
		});  */
		
		$data = ProductCategory::with([
				'subcategories.children'
			])->get();
		
			$user = auth('api')->user();
			
			

			$wishlistCount = 0;
			$cartCount = 0;

			if ($user) {
				$wishlistCount = $user->wishlist()->count();
				$cartCount = $user->cartCount();
				
				

			}
			
			$settings = [
			'app_name'        => setting('app_name'),
			'logo'            => asset('storage/logo/' . setting('logo')),
			'favicon'         => asset('storage/favicon/' . setting('favicon')),
			'footer_text'     => setting('footer_text'),
			'email'           => setting('email'),
			'phone'           => setting('phone'),
			'shipping_charge' => setting('shipping_charge'),

			// Social Links
			'facebook_url'    => setting('facebook_url'),
			'twitter_url'     => setting('twitter_url'),
			'instagram_url'   => setting('instagram_url'),
			'linkedin_url'    => setting('linkedin_url'),
			'youtube_url'     => setting('youtube_url'),

			// Meta
			'meta_site_name'      => setting('meta_site_name'),
			'meta_description'    => setting('meta_description'),
			'meta_keyword'        => setting('meta_keyword'),
			'meta_image'          => asset('storage/favicon/' . setting('meta_image')),
			'store_image'          => asset('storage/store_image/' . setting('store_image')),
			'meta_fb_app_id'      => setting('meta_fb_app_id'),
			'meta_twitter_site'   => setting('meta_twitter_site'),
			'meta_twitter_creator'=> setting('meta_twitter_creator'),

			// Google Analytics (can be embedded in frontend)
			'google_analytics' => setting('google_analytics'),
		];

				return response()->json([
				'status'   => true,
				'message'  => 'Mega menu fetched successfully',
				'data'     => new CategoryTreeCollection($data),
				'wishlist' => $wishlistCount,
				'cart'     => $cartCount,
				'settings'  => $settings,
			]);
	}

    public function featured()
    {
        $data = Cache::remember('mega_menu_featured_v1', now()->addMinutes(60), function () {
            return ProductCategory::where('is_featured', true) // make sure this column exists
                ->with(['subcategories.children'])
                ->get();
        });

        return CategoryTreeCollection::collection($data);
    }
	
	
	// In SiteMenuController.php

	public function search(Request $request){
		$messages = [
			'q.regex' => "Search can contain only letters, numbers, spaces, and basic punctuation.",
		];

		$rules = [
			'q'        => 'nullable|string|max:255|regex:/^[A-Za-z0-9\s\-\.\,\?\!]+$/',
			'page'     => 'nullable|integer|min:1',
			'per_page' => 'nullable|integer|min:1|max:50',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status'  => 422,
				'success' => false,
			], 422);
		}

		$query   = $request->input('q', '');
		$perPage = $request->input('per_page', 20);

		// Use the search scope
		$products = Product::with(['brand', 'headCategories', 'tags'])
							->search($query)
							->paginate($perPage);

		return new ProductCollection($products);
	}

}
