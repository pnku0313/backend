<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use App\Http\Resources\PermissionCollection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class PermissionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'id');       // default sort column
		$sortDir  = $request->get('sortDir', 'asc');     // default sort direction
		$perPage  = (int) $request->get('perPage', 20);  // default 20 per page

		$query = Permission::query();

		if (!empty($search)) {
			$query->where('name', 'like', "%{$search}%");
		}

		$permissions = $query->orderBy($sortBy, $sortDir)
							 ->paginate($perPage);

		return new PermissionCollection($permissions);
	}


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $rules = [
            'name' => 'required|string|max:191|unique:permissions',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $permission = Permission::create(['name' => $request->name]);

        return response()->json([
            'status' => true,
            'message' => 'Permission successfully created.',
            'data' => $permission,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $permission = Permission::find($id);

        if (!$permission) {
            return response()->json([
                'status' => false,
                'message' => 'Permission not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $permission,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $permission = Permission::find($id);

        if (!$permission) {
            return response()->json([
                'status' => false,
                'message' => 'Permission not found.'
            ], 404);
        }

        $rules = [
            'name' => 'required|string|max:191|unique:permissions,name,' . $id,
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $permission->update(['name' => $request->name]);

        return response()->json([
            'status' => true,
            'message' => 'Permission successfully updated.',
            'data' => $permission,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $permission = Permission::find($id);

        if (!$permission) {
            return response()->json([
                'status' => false,
                'message' => 'Permission not found.'
            ], 404);
        }

        $permission->delete();

        return response()->json([
            'status' => true,
            'message' => 'Permission deleted successfully.'
        ]);
    }
	public function bulk_permission_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:permissions,id', // table: permissions
		], [
			'ids.required' => 'Please select at least one permission to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more permissions do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = Permission::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} permission(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
