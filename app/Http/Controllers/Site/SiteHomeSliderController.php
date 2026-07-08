<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\HomeSlider;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\HomeSliderCollection;
use App\Http\Resources\HomeSliderDetailCollection;
use Illuminate\Support\Facades\Storage;
class SiteHomeSliderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
     public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 20 per page

		$query = HomeSlider::query();

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('best_price', 'like', "%{$search}%")
				  ->orWhere('tyre_heading', 'like', "%{$search}%");
			});
		}

		$sliders = $query->where('is_active',true)->orderBy($sortBy, $sortDir)
						 ->paginate($perPage);

		return new HomeSliderCollection($sliders);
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
