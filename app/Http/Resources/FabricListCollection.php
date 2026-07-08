<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class FabricListCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
       return [
            'data' => $this->collection->map(function ($fabric) {
                return [
                    'id' => (int) $fabric->id,
                    'name' => $fabric->name,
                    'slug' => $fabric->slug,
                    'status' => (bool) $fabric->status,
                    'created_at' => $fabric->created_at?->toDateTimeString(),
                    'updated_at' => $fabric->updated_at?->toDateTimeString(),
                ];
            }),
        ];
    }
}
