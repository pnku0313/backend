<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class StateCollection extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'data' => $this->collection->map(function ($state) {
                return [
                    'id' => (int) $state->id,
                    'name' => $state->name,
                    'country_id' => $state->country_id,
                    'country' => $state->country ? [
                        'id' => (int) $state->country->id,
                        'name' => $state->country->name,
                        'phonecode' => $state->country->phonecode,
                        'iso2' => $state->country->iso2,
                    ] : null,
                ];
            }),
        ];
    }
}
