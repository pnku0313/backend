<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use App\Http\Resources\RoleCollection;
use App\Http\Resources\RoleDetailCollection;
use Illuminate\Support\Facades\Validator;

class RoleController extends Controller
{
    /**
     * Display a listing of roles.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 10 per page

		$query = Role::with('permissions');

		if (!empty($search)) {
			$query->where('name', 'like', "%{$search}%");
		}

		$roles = $query->orderBy($sortBy, $sortDir)
					   ->paginate($perPage);

		return new RoleCollection($roles);
	}


    /**
     * Store a newly created role.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:191|unique:roles',
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $role = Role::create(['name' => $request->name]);

        if (!empty($request->permissions)) {
            $role->syncPermissions($request->permissions);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Role successfully created.',
            'data'    => $role->load('permissions'),
        ], 201);
    }

    /**
     * Display the specified role.
     */
    public function show($id)
    {
        $role = Role::with('permissions')->find($id);

        if (!$role) {
            return response()->json([
                'status'  => false,
                'message' => 'Role not found.',
            ], 404);
        }

        return new RoleDetailCollection([$role]);
    }

    /**
     * Update the specified role.
     */
    public function update(Request $request, $id)
    {
        $role = Role::find($id);

        if (!$role) {
            return response()->json([
                'status'  => false,
                'message' => 'Role not found.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:191|unique:roles,name,' . $id,
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $role->update(['name' => $request->name]);

        if (!empty($request->permissions)) {
            $role->syncPermissions($request->permissions);
        } else {
            $role->syncPermissions([]);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Role successfully updated.',
            'data'    => $role->load('permissions'),
        ]);
    }

    /**
     * Remove the specified role.
     */
    public function destroy($id)
    {
        $role = Role::find($id);

        if (!$role) {
            return response()->json([
                'status'  => false,
                'message' => 'Role not found.',
            ], 404);
        }

        $role->permissions()->detach();
        $role->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Role deleted successfully.',
        ]);
    }
	public function bulk_role_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:roles,id', // table: roles
		], [
			'ids.required' => 'Please select at least one role to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more roles do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = Role::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} role(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
