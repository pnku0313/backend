<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ProductSize;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\ProductSizeCollection;
use App\Http\Resources\ProductSizeDetailCollection;

class ProductSizeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 10 per page

		$query = ProductSize::query()->where('status', '!=', 2); // Exclude deleted

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				  ->orWhere('status', 'like', "%{$search}%");
			});
		}

		$sizes = $query->orderBy($sortBy, $sortDir)
					   ->paginate($perPage);

		return new ProductSizeCollection($sizes);
	}


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request){
$messages = [
    'name.regex' => 'Size name can contain letters, numbers, spaces, hyphens, plus signs, underscores, and decimals with up to two digits after the decimal point.',
];

$rules = [
    // ✅ Allows letters, digits, spaces, hyphens, plus signs, underscores, and decimals with max 2 digits after decimal
    'name'   => [
        'required',
        'min:2',
        'max:191',
        'regex:/^[A-Za-z0-9\s\-\+\_]+(\.[0-9]{1,2})?$/'
    ],
    'status' => 'nullable|boolean',
];


		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status'  => 422,
				'success' => false,
			], 422);
		}

		$productSize = new ProductSize();
		$productSize->name   = $request->name;
		$productSize->status = $request->status ?? 1;
		$productSize->save();

		return response()->json([
			'message' => 'Product size created successfully.',
			'status'  => 201,
			'success' => true,
			'data'    => $productSize,
		], 201);
	}


    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        return new ProductSizeCollection(
            ProductSize::where('id', $id)->where('status', '!=', 2)->get()
        );
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        return new ProductSizeDetailCollection(
            ProductSize::where('id', $id)->where('status', '!=', 2)->get()
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
		$messages = [
    'name.regex' => 'Size name can contain letters, numbers, spaces, hyphens, plus signs, underscores, and decimals with up to two digits after the decimal point.',
];

$rules = [
    // ✅ Allows letters, digits, spaces, hyphens, plus signs, underscores, and decimals with max 2 digits after decimal
    'name'   => [
        'required',
        'min:2',
        'max:191',
        'regex:/^[A-Za-z0-9\s\-\+\_]+(\.[0-9]{1,2})?$/'
    ],
    'status' => 'nullable|boolean',
];


		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status'  => 422,
				'success' => false,
			], 422);
		}

        $productSize = ProductSize::find($id);

        if (!$productSize || $productSize->status == 2) {
            return response()->json([
                'message' => 'Product size not found.',
                'status'  => 404,
                'success' => false,
            ], 404);
        }

        $productSize->name   = $request->name;
        $productSize->status = $request->status ?? 1;
        $productSize->save();

        return response()->json([
            'message' => 'Product size updated successfully.',
            'status'  => 200,
            'success' => true,
            'data'    => $productSize,
        ], 200);
    }

    /**
     * Remove the specified resource from storage (soft delete).
     */
    public function destroy($id)
    {
        $productSize = ProductSize::find($id);

        if (!$productSize || $productSize->status == 2) {
            return response()->json([
                'status'  => 404,
                'success' => false,
                'message' => 'Product size not found.',
            ], 404);
        }

        $productSize->status = 2; // mark as deleted
        $productSize->save();

        return response()->json([
            'status'  => 200,
            'success' => true,
            'message' => 'Product size deleted successfully.',
        ], 200);
    }
	public function bulk_product_size_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:product_sizes,id', // table: product_sizes
		], [
			'ids.required' => 'Please select at least one product size to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more product sizes do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = ProductSize::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} product size(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
