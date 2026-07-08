<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class PageDetailCollection extends ResourceCollection
{
    public function toArray($request)
    {
         $data= isset($this->collection[0]) ? $this->collection[0]: [];
		 if (!$data) {
					return [];
				}
                return [
					'data' => $this->collection->map(function ($data) {
					return [
						'id' => (int) $data->id,
						'author' => $data->user ? [
							'id' => $data->user->id,
							'name' => $data->user->name,
							'email' => $data->user->email,
							'role' => $data->user->roles->map(function ($role) {
								return [
									'id' => $role->id,
									'role_name' => $role->name,
								];
							}),
						] : null,
						'title' => $data->title,
						'excerpt' => $data->excerpt,
						'body' => $data->body,
						'image' => $data->image ? asset('storage/' . $data->image) : null,
						'slug' => $data->slug,
						'meta_description' => $data->meta_description,
						'meta_keywords' => $data->meta_keywords,
						'status' => $data->status,
						'created_at' => $data->created_at,
						'updated_at' => $data->updated_at,
					];
				}),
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
