<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\SubscriberListCollection;
use App\Mail\NewSubscriberCreated;
use Illuminate\Support\Facades\Mail;
use App\Notifications\NewSubscriberJoined;
class SubscriberController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 10 per page

		$query = Subscriber::query();

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				  ->orWhere('email', 'like', "%{$search}%");
			});
		}

		$subscribers = $query->orderBy($sortBy, $sortDir)
							 ->paginate($perPage);

		return new SubscriberListCollection($subscribers);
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
		// Validation rules
		$rules = [
			'email' => 'required|email|max:255|unique:subscribers,email',
		];

		$messages = [
			'email.unique' => 'This email is already subscribed.',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$namePart = explode('@', $request->email)[0];
		$formattedName = ucwords(str_replace(['.', '_'], ' ', $namePart));

		$subscriber = new Subscriber();
		$subscriber->email = $request->email;
		$subscriber->name = $formattedName;
		$subscriber->status = 'SUBSCRIBED';
		$subscriber->subscribed_at = now();
		$subscriber->ip_address = $request->ip();
		$subscriber->save();

		$admin = User::whereHas("roles", function($q){
			$q->where("name","super admin");
		})->first();
		
		Mail::to($admin->email)->queue(new NewSubscriberCreated($subscriber));
		$admin->notify((new NewSubscriberJoined($subscriber))->delay(now()->addSeconds(5)));


		return response()->json([
			'message' => 'Subscription successful. Thank you!',
			'status' => 201,
			'success' => true,
			'data' => $subscriber,
		]);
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
    public function destroy($id)
    {
        $tag = Subscriber::find($id);

        if (!$tag) {
            return response()->json([
                'status'  => 404,
                'success' => false,
                'message' => 'Subscriber not found.',
            ], 404);
        }

        $tag->delete();

        return response()->json([
            'status'  => 200,
            'success' => true,
            'message' => 'Subscriber deleted successfully.',
        ]);
    }
	
	public function bulk_subscriber_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:users,id', // table: users
		], [
			'ids.required' => 'Please select at least one subscriber to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more subscribers do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Only delete users with role 'subscriber'
		$count = Subscriber::whereIn('id', $request->ids)
			->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} subscriber(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
