<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class FAQDetailCollection extends ResourceCollection
{
     public function toArray($request)
    {
         $data= isset($this->collection[0]) ? $this->collection[0]: [];
		 if (!$data) {
					return [];
				}
                 return [
                    'id' => (int) $data->id,
                    'question' => $data->question,
                    'answer' => $data->answer,
                    'category' => $data->category,
                    'is_active' => (bool) $data->is_active,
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
