<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class CountryCollection extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'data' => $this->collection->map(function ($data) {
                return [
                    'id' => (int) $data->id,
                    'sortname' => $data->sortname,
                    'name' => $data->name,
                    'phonecode' => $data->phonecode,
                ];
            }),
        ];
    }
}
