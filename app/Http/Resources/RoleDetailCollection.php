<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class RoleDetailCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
     public function toArray($request){
         $role= isset($this->collection[0]) ? $this->collection[0]: [];
		 
		 if (!$role) {
					return [];
				}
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

    }
    public function with($request)
    {
        return [
            'success' => true,
            'status' => 200
        ];
    }
}
