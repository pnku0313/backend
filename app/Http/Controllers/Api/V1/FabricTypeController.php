<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\FabricType;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\FabricListCollection;
use App\Http\Resources\FabricDetailCollection;

class FabricTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 20 per page

		$query = FabricType::where('status', '!=', 2); // exclude soft-deleted (status = 2)

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				  ->orWhere('slug', 'like', "%{$search}%");
			});
		}

		$fabrics = $query->orderBy($sortBy, $sortDir)
						 ->paginate($perPage);

		return new FabricListCollection($fabrics);
	}


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $messages = [
            'name.regex' => 'Name can contain only letters, spaces, and hyphens.',
            'slug.regex' => 'Slug can contain only lowercase letters, numbers, and hyphens.',
        ];

        $rules = [
            'name' => 'required|min:3|regex:/^[A-Za-z\s\-]+$/',
            'slug' => 'required|regex:/^[a-z0-9\-]+$/|unique:fabric_types,slug',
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

        $fabricType = new FabricType();
        $fabricType->name = $request->name;
        $fabricType->slug = $request->slug;
        $fabricType->status = $request->status ?? 1;
        $fabricType->save();

        return response()->json([
            'message' => 'FabricType created successfully.',
            'status' => 201,
            'success' => true,
            'data' => $fabricType,
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $fabricType = FabricType::find($id);

        if (!$fabricType) {
            return response()->json([
                'message' => 'FabricType not found.',
                'status' => 404,
                'success' => false,
            ]);
        }

        return new FabricDetailCollection(collect([$fabricType]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $fabricType = FabricType::find($id);

        if (!$fabricType) {
            return response()->json([
                'message' => 'FabricType not found.',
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
            'slug' => 'required|regex:/^[a-z0-9\-]+$/|unique:fabric_types,slug,' . $fabricType->id,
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

        $fabricType->name = $request->name;
        $fabricType->slug = $request->slug;
        $fabricType->status = $request->status ?? $fabricType->status;
        $fabricType->save();

        return response()->json([
            'message' => 'FabricType updated successfully.',
            'status' => 200,
            'success' => true,
            'data' => $fabricType,
        ]);
    }

    /**
     * Remove the specified resource from storage (soft delete).
     */
    public function destroy($id)
    {
        $fabricType = FabricType::find($id);

        if (!$fabricType) {
            return response()->json([
                'status' => 404,
                'success' => false,
                'message' => 'FabricType not found.',
            ]);
        }

        $fabricType->status = 2; // Mark as deleted
        $fabricType->save();

        return response()->json([
            'status' => 200,
            'success' => true,
            'message' => 'FabricType deleted successfully.',
        ]);
    }
	public function bulk_fabric_type_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:fabric_types,id', // table: fabric_types
		], [
			'ids.required' => 'Please select at least one fabric type to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more fabric types do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = FabricType::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} fabric type(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
