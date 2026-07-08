<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Banner;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\CustomerCollection;
use App\Http\Resources\CustomerDetailCollection;
class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
 public function index(Request $request)
{
    $search   = trim($request->get('search'));
    $sortBy   = $request->get('sortBy', 'created_at');
    $sortDir  = $request->get('sortDir', 'desc');
    $perPage  = (int) $request->get('perPage', 10);

    $query = User::query();

    if (!empty($search)) {
        $query->where(function ($q) use ($search) {
            $lowerSearch = strtolower($search);
            $q->whereRaw('LOWER(name) = ?', [$lowerSearch])
              ->orWhereRaw('LOWER(name) LIKE ?', [$lowerSearch . ' %'])
              ->orWhereRaw('LOWER(email) = ?', [$lowerSearch])
              ->orWhereRaw('LOWER(email) LIKE ?', ['%' . $lowerSearch . '%']);
        });
    }

    $customers = $query->orderBy($sortBy, $sortDir)
                       ->paginate($perPage);

    return new CustomerCollection($customers);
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
       return new CustomerDetailCollection(User::where('id', $id)->get());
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
	public function bulk_customer_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:users,id', // table: users
		], [
			'ids.required' => 'Please select at least one customer to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more customers do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		$count = User::whereIn('id', $request->ids)
			->whereHas("roles", function ($q) {
				$q->where("name", "User"); // only customers
			})
			->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} customer(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
