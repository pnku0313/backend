<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class FAQCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
       return [
            'data' => $this->collection->map(function ($data) {
                return [
                    'id' => (int) $data->id,
                    'question' => $data->question,
                    'answer' => $data->answer,
                    'category' => $data->category,
                    'is_active' => (bool) $data->is_active,
                    'created_at' => $data->created_at,
                    'updated_at' => $data->updated_at,
                ];
            }),
        ];
    }
}
