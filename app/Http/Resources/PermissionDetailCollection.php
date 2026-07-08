<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class PermissionDetailCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
     public function toArray($request)
    {
         $data= isset($this->collection[0]) ? $this->collection[0]: [];
		 if (!$data) {
					return [];
				}
                return [
				 'id' => (int) $data->id,
                'name' => $data->name,
                'guard_name' => $data->guard_name,
                'created_at' => $data->created_at,
                'updated_at' => $data->updated_at,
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
