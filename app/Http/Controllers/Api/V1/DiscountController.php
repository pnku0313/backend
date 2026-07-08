<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Discount;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\DiscountCollection;
use App\Http\Resources\DiscountDeatilCollection;
class DiscountController extends Controller
{
    /**
     * Display a listing of the resource.
     */
   public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 20 per page

		$query = Discount::query();

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				  ->orWhere('amount', 'like', "%{$search}%");
			});
		}

		$discounts = $query->orderBy($sortBy, $sortDir)
						   ->paginate($perPage);

		return new DiscountCollection($discounts);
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
			'name.required' => 'Name is required.',
			'type.required' => 'Type is required.',
			'type.in' => 'Type must be either percentage or fixed.',
			'amount.required' => 'Amount is required.',
			'amount.numeric' => 'Amount must be a number.',
			'start_date.date' => 'Start date must be a valid date.',
			'end_date.date' => 'End date must be a valid date.',
		];

		$rules = [
			'name' => 'required|string|max:255',
			'type' => 'required|in:percentage,fixed',
			'amount' => 'required|numeric',
			'start_date' => 'nullable|date',
			'end_date' => 'nullable|date',
			'active' => 'nullable|boolean',
			'description' => 'nullable|string',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$discount = new Discount();

		$discount->name = $request->name;
		$discount->type = $request->type;
		$discount->amount = $request->amount;
		$discount->start_date = $request->start_date;
		$discount->end_date = $request->end_date;
		$discount->active = $request->active ?? true;
		$discount->description = $request->description;

		$discount->save();

		return response()->json([
			'message' => 'Discount created successfully.',
			'status' => 201,
			'success' => true,
			'data' => $discount,
		]);
	}


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
       return new DiscountDeatilCollection(Discount::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
       return new DiscountDeatilCollection(Discount::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id){
		$messages = [
			'name.required' => 'Name is required.',
			'type.required' => 'Type is required.',
			'type.in' => 'Type must be either percentage or fixed.',
			'amount.required' => 'Amount is required.',
			'amount.numeric' => 'Amount must be a number.',
			'start_date.date' => 'Start date must be a valid date.',
			'end_date.date' => 'End date must be a valid date.',
		];

		$rules = [
			'name' => 'required|string|max:255',
			'type' => 'required|in:percentage,fixed',
			'amount' => 'required|numeric',
			'start_date' => 'nullable|date',
			'end_date' => 'nullable|date',
			'active' => 'nullable|boolean',
			'description' => 'nullable|string',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$discount = Discount::find($id);

		if (!$discount) {
			return response()->json([
				'message' => 'Discount not found.',
				'status' => 404,
				'success' => false,
			]);
		}

		$discount->name = $request->name;
		$discount->type = $request->type;
		$discount->amount = $request->amount;
		$discount->start_date = $request->start_date;
		$discount->end_date = $request->end_date;
		$discount->active = $request->active ?? $discount->active;
		$discount->description = $request->description;

		//$discount->updated_by = auth('api')->id(); // if you have this column

		$discount->save();

		return response()->json([
			'message' => 'Discount updated successfully.',
			'status' => 200,
			'success' => true,
			'data' => $discount,
		]);
	}


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$discount = Discount::find($id);
		if (!$discount) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'discount not found.',
			]);
		}
		$discount->save();
		$discount->delete();   // then delete
		return response()->json([
			'status' => 200,
			'success' => true,
			'message' => 'discount deleted successfully.',
		]);
	}
	
	public function bulk_discount_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:discounts,id', // table: discounts
		], [
			'ids.required' => 'Please select at least one discount to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more discounts do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = Discount::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success' => true,
			'status'  => 200,
			'message' => "{$count} discount(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
