<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class CityCollection extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'data' => $this->collection->map(function ($city) {
                return [
                    'id' => (int) $city->id,
                    'name' => $city->name,
                    'state_id' => $city->state_id,
                    'state' => $city->state ? [
                        'id' => (int) $city->state->id,
                        'name' => $city->state->name,
                        'country_id' => $city->state->country_id,
                        'country' => $city->state->country ? [
                            'id' => (int) $city->state->country->id,
                            'name' => $city->state->country->name,
                            'phonecode' => $city->state->country->phonecode,
                            'iso2' => $city->state->country->iso2,
                        ] : null,
                    ] : null,
                ];
            }),
        ];
    }
}
