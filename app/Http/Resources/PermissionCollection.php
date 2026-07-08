<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class PermissionCollection extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'data' => $this->collection->map(function ($data) {
                return [
                    'id' => (int) $data->id,
                    'name' => $data->name,
                    'guard_name' => $data->guard_name,
                    'created_at' => $data->created_at,
                    'updated_at' => $data->updated_at,
                ];
            }),
        ];
    }
}
