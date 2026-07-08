<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Season;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\SeasonListCollection;
use App\Http\Resources\SeasonDetailCollection;
use App\Mail\NewSubscriberCreated;
use Illuminate\Support\Facades\Mail;
use App\Notifications\NewSubscriberJoined;
class SeasonController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 10 per page

		$query = Season::query();

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				  ->orWhere('email', 'like', "%{$search}%");
			});
		}

		$seasons = $query->orderBy($sortBy, $sortDir)
						 ->paginate($perPage);

		return new SeasonListCollection($seasons);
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
    public function store(Request $request){
		$messages = [
			'name.regex' => 'Name can contain only letters, spaces, and hyphens.',
			'slug.regex' => 'Slug can contain only lowercase letters, numbers, and hyphens.',
		];

		$rules = [
			'name' => 'required|min:3|regex:/^[A-Za-z\s\-]+$/',
			'slug' => 'required|regex:/^[a-z0-9\-]+$/|unique:seasons,slug',
			'is_active' => 'nullable|boolean',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$season = new Season();
		$season->name = $request->name;
		$season->slug = $request->slug;
		$season->is_active = $request->is_active ?? 1;
		$season->save();

		return response()->json([
			'message' => 'Season created successfully.',
			'status' => 201,
			'success' => true,
			'data' => $season,
		]);
	}


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return new SeasonListCollection(Season::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
      return new SeasonListCollection(Season::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id){
		$season = Season::find($id);

		if (!$season) {
			return response()->json([
				'message' => 'Season not found.',
				'status' => 404,
				'success' => false,
			]);
		}

		$messages = [
			'name.regex' => 'Name can contain only letters, spaces, and hyphens.',
			'slug.regex' => 'Slug can contain only lowercase letters, numbers, and hyphens.',
		];

		$rules = [
			'name' => 'required|min:3|regex:/^[A-Za-z\s\-]+$/',
			'slug' => 'required|regex:/^[a-z0-9\-]+$/|unique:seasons,slug,' . $season->id,
			'is_active' => 'nullable|boolean',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$season->name = $request->name;
		$season->slug = $request->slug;
		$season->is_active = $request->is_active ?? $season->is_active;
		$season->save();

		return response()->json([
			'message' => 'Season updated successfully.',
			'status' => 200,
			'success' => true,
			'data' => $season,
		]);
	}


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$season = Season::find($id);
		if (!$season) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'Season not found.',
			]);
		}

		// If you want to actually delete from DB, uncomment below
		$season->delete();

		return response()->json([
			'status' => 200,
			'success' => true,
			'message' => 'Season deleted successfully.',
		]);
	}
	public function bulk_season_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:seasons,id', // table: seasons
		], [
			'ids.required' => 'Please select at least one season to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more seasons do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = Season::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} season(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}


}
