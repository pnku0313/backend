<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\UserAddress;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\UserAddressCollection;
use App\Http\Resources\UserAddressDetailCollection;

class UserAddressController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 10 per page
		$userId   = auth('api')->id();                     // current user

		$query = UserAddress::where('user_id', $userId);

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('street', 'like', "%{$search}%")
				  ->orWhere('apartment_suite', 'like', "%{$search}%")
				  ->orWhere('zipcode', 'like', "%{$search}%");
			});
		}

		$addresses = $query->orderBy($sortBy, $sortDir)
						   ->paginate($perPage);

		return new UserAddressCollection($addresses);
	}


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $messages = [
            'user_id.exists'        => 'The selected user does not exist.',
            'zipcode.regex'         => 'Zipcode format is invalid.',
        ];

        $rules = [
            'user_id'         => 'required|exists:users,id',
            'street'          => 'required',
            'apartment_suite' => 'nullable',
            'zipcode'         => 'required|regex:/^[0-9A-Za-z\-]{4,10}$/',
            'country_id'      => 'nullable|exists:countries,id',
            'state_id'        => 'nullable|exists:states,id',
            'city_id'         => 'nullable|exists:cities,id',
            'status'          => 'required|in:0,1',
			'name'         => 'nullable',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return response()->json([
                'message' => implode(' ', $validator->errors()->all()),
                'status'  => 422,
                'success' => false,
            ], 422);
        }

        $address = UserAddress::create($request->only([
            'user_id', 'street', 'apartment_suite', 'zipcode',
            'country_id', 'state_id', 'city_id', 'status','name','email','address_type','phone_number'
        ]));

        return response()->json([
            'message' => 'Address saved successfully.',
            'status'  => 201,
            'success' => true,
            'data'    => $address,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        return new UserAddressDetailCollection(UserAddress::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        return new UserAddressDetailCollection(UserAddress::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $messages = [
            'user_id.exists'        => 'The selected user does not exist.',
            'zipcode.regex'         => 'Zipcode format is invalid.',
        ];

        $rules = [
            'user_id'         => 'required|exists:users,id',
            'street'          => 'required',
            'apartment_suite' => 'nullable',
            'zipcode'         => 'required|regex:/^[0-9A-Za-z\-]{4,10}$/',
            'country_id'      => 'nullable|exists:countries,id',
            'state_id'        => 'nullable|exists:states,id',
            'city_id'         => 'nullable|exists:cities,id',
            'status'          => 'required|in:0,1',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return response()->json([
                'message' => implode(' ', $validator->errors()->all()),
                'status'  => 422,
                'success' => false,
            ], 422);
        }

        $address = UserAddress::find($id);

        if (!$address) {
            return response()->json([
                'message' => 'Address not found.',
                'status'  => 404,
                'success' => false,
            ], 404);
        }

        $address->update($request->only([
            'user_id', 'street', 'apartment_suite', 'zipcode',
            'country_id', 'state_id', 'city_id', 'status','name','email','address_type','phone_number'
        ]));

        return response()->json([
            'message' => 'Address updated successfully.',
            'status'  => 200,
            'success' => true,
            'data'    => $address,
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $address = UserAddress::find($id);

        if (!$address) {
            return response()->json([
                'status'  => 404,
                'success' => false,
                'message' => 'Address not found.',
            ], 404);
        }

        $address->delete();

        return response()->json([
            'status'  => 200,
            'success' => true,
            'message' => 'Address deleted successfully.',
        ], 200);
    }
	
	public function bulk_user_address_delete(Request $request){
		$userId = auth('api')->id(); // get the authenticated user

		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:user_addresses,id', // table: user_addresses
		], [
			'ids.required' => 'Please select at least one address to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more addresses do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Only delete addresses belonging to the authenticated user
		$count = UserAddress::whereIn('id', $request->ids)
			->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} address(es) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
