<?php

namespace App\Http\Controllers\Site\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Banner;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use App\Models\Product;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\BannerCollection;
use App\Http\Resources\BannerDetailCollection;
use App\Http\Resources\ProductCollection;
class SiteBannerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$sort = $request->get('sort', 'desc'); // default sorting

		$shop_query = Banner::query();

		// First 4 banners
		 $section1 = Banner::where('is_active', true)->where('position', 'top_banner')
                      ->orderBy('created_at', $sort)
                    //   ->take(4)
                      ->get();

		// Next 2 banners (skip 4)
		  $section2 = Banner::where('is_active', true)->where('position', 'bottom_banner')
                      ->orderBy('created_at', $sort)
                      ->take(2)
                      ->get();
					  
		$featuredProducts = new ProductCollection(Product::where('status', true)
        ->where('featured', true)
        ->latest()
        ->take(10) // limit for homepage
        ->get());
		
		$topProducts = new ProductCollection(Product::where('status', true)
        ->where('sale', true)
        ->latest()
        ->take(10) // limit for homepage
        ->get());
		
		
		return response()->json([
			'top_banner' => new BannerCollection($section1),
			'bottom_banner' => new BannerCollection($section2),
			'featured_products'=> $featuredProducts,
			'top_products'     => $topProducts,
		]);
	}


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
