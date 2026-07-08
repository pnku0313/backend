<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\ProductColor;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\ProductColorCollection;
use App\Http\Resources\ProductColorDetailCollection;
class ProductColorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 10 per page

		$query = ProductColor::query();

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				  ->orWhere('status', 'like', "%{$search}%");
			});
		}

		$colors = $query->orderBy($sortBy, $sortDir)
						->paginate($perPage);

		return new ProductColorCollection($colors);
	}


    /**
     * Show the form for creating a new resource.
     */
    public function create(){
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request){
		$messages = [
			'name.regex' => 'Color name can contain only letters, spaces, and hyphens.',
		];

		$rules = [
			'name' => 'required|min:2|max:191|regex:/^[A-Za-z\s\-]+$/',
			'status' => 'nullable|boolean',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$color = new ProductColor(); // Assuming model is App\Models\ProductColor
		$color->name = $request->name;
		$color->hexa_code = $request->hexa_code;
		$color->hexa_code_2 = $request->hexa_code_2;
		$color->rgb_code = $request->rgb_code;
		$color->rgb_code_2 = $request->rgb_code_2;
		$color->hsv_code = $request->hsv_code;
		$color->hsv_code_2 = $request->hsv_code_2;
		$color->status = $request->status ?? 1; // Default to 1 if not provided
		$color->save();

		return response()->json([
			'message' => 'Product color saved successfully.',
			'status' => 201,
			'success' => true,
			'data' => $color,
		]);
	}


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
       return new ProductColorDetailCollection(ProductColor::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return new ProductColorDetailCollection(ProductColor::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id){
		$messages = [
			'name.regex' => 'Color name can contain only letters, spaces, and hyphens.',
		];

		$rules = [
			'name' => 'required|min:2|max:191|regex:/^[A-Za-z\s\-]+$/',
			'status' => 'nullable|boolean',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$color = ProductColor::find($id); // Replace with your model if named differently

		if (!$color) {
			return response()->json([
				'message' => 'Product color not found.',
				'status' => 404,
				'success' => false,
			]);
		}

		$color->name = $request->name;
		$color->hexa_code = $request->hexa_code;
		$color->hexa_code_2 = $request->hexa_code_2;
		$color->rgb_code = $request->rgb_code;
		$color->rgb_code_2 = $request->rgb_code_2;
		$color->hsv_code = $request->hsv_code;
		$color->hsv_code_2 = $request->hsv_code_2;
		$color->status = $request->status ?? 1;
		$color->save();

		return response()->json([
			'message' => 'Product color updated successfully.',
			'status' => 200,
			'success' => true,
			'data' => $color,
		]);
	}


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$product_color = ProductColor::find($id);
		if (!$product_color) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'Product Color not found.',
			]);
		}
		$product_color->save();
		$product_color->delete();   // then delete
		return response()->json([
			'status' => 200,
			'success' => true,
			'message' => 'Product Color deleted successfully.',
		]);
	}
	public function bulk_product_color_deletebulk_product_color_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:product_colors,id', // table: product_colors
		], [
			'ids.required' => 'Please select at least one product color to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more product colors do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = ProductColor::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} product color(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
