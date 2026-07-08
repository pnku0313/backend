<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class SeasonListCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
       return [
            'data' => $this->collection->map(function ($season) {
                return [
                    'id' => (int) $season->id,
                    'name' => $season->name,
                    'slug' => $season->slug,
                    'is_active' => (bool) $season->is_active,
                    'created_at' => $season->created_at?->toDateTimeString(),
                    'updated_at' => $season->updated_at?->toDateTimeString(),
                ];
            }),
        ];
    }
}
