<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class RoleCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array{
		return [
			'data' => $this->collection->map(function ($role) {
				return [
					'id' => (int) $role->id,
					'name' => $role->name,
					'guard_name' => $role->guard_name,
					'permissions' => $role->permissions->map(function ($permission) {
						return [
							'id' => $permission->id,
							'name' => $permission->name,
						];
					}),
					'created_at' => $role->created_at,
					'updated_at' => $role->updated_at,
				];
			}),
		];
	}
}
