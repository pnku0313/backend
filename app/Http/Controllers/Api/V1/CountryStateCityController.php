<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Country;
use App\Models\State;
use App\Models\City;
use App\Http\Resources\CountryResource;
use App\Http\Resources\StateResource;
use App\Http\Resources\CityResource;
use App\Http\Resources\CountryCollection;
use App\Http\Resources\StateCollection;
use App\Http\Resources\CityCollection;

class CountryStateCityController extends Controller
{
    /**
     * List countries (with search & pagination)
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'id');       // default sort column
		$sortDir  = $request->get('sortDir', 'asc');     // default sort direction
		$perPage  = (int) $request->get('perPage', 20);  // default 20 per page

		$query = Country::query();

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				  ->orWhere('phonecode', 'like', "%{$search}%");
			});
		}

		$countries = $query->orderBy($sortBy, $sortDir)
						   ->get();

		return new CountryCollection($countries);
	}


    /**
     * List states of a country
     */
    public function states(Request $request, $country_id)
    {
        $search = $request->get('search');
        $sort   = $request->get('sort', 'desc');

        $query = State::where('country_id', $country_id);

        if (!empty($search)) {
            $query->where('name', 'like', "%{$search}%");
        }

        return new StateCollection(
            $query->orderBy('created_at', $sort)->get()
        );
    }

    /**
     * List cities of a state
     */
    public function cities(Request $request, $state_id)
    {
        $search = $request->get('search');
        $sort   = $request->get('sort', 'desc');

        $query = City::where('state_id', $state_id);

        if (!empty($search)) {
            $query->where('name', 'like', "%{$search}%");
        }

        return new CityCollection(
            $query->orderBy('created_at', $sort)->get()
        );
    }
}
