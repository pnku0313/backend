<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class PageListCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray($request)
	{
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
						'title' => $data->name,
						'cost_price' => $data->cost_price,
						'selling_price' => $data->selling_price,
						'excerpt' => $data->short_description,
						'body' => $data->description,
						'image' => $data->default_image ? asset('storage/' . $data->default_image) : null,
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
	protected function user($user_id){
       $res=array();
       $role= User::find($user_id);
       if(!empty($role)){
		   $res['id']=$role->id;
		   $res['name']=$role->name; 
		  
       }      
        return $res;
    }

}
