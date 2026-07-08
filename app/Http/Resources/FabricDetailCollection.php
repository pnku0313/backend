<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class FabricDetailCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        $fabric = $this->collection->first();

        if (!$fabric) {
            return [];
        }

        return [
            'id' => (int) $fabric->id,
            'name' => $fabric->name,
            'slug' => $fabric->slug,
            'status' => (bool) $fabric->status,
            'created_at' => $fabric->created_at?->toDateTimeString(),
            'updated_at' => $fabric->updated_at?->toDateTimeString(),
        ];
    }

    public function with($request)
    {
        return [
            'success' => true,
            'status' => 200,
        ];
    }
}
