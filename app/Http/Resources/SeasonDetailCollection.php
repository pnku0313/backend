<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class SeasonDetailCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = $this->collection->first();

        if (!$data) {
            return [];
        }

        return [
            'id' => (int) $data->id,
            'name' => $data->name,
            'slug' => $data->slug,
            'is_active' => (bool) $data->is_active,
            'created_at' => $data->created_at?->toDateTimeString(),
            'updated_at' => $data->updated_at?->toDateTimeString(),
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
