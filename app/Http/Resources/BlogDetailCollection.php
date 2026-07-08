<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class BlogDetailCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = isset($this->collection[0]) ? $this->collection[0] : null;

        if (!$data) {
            return [];
        }

        return [
            'id' => (int) $data->id,
            'title' => $data->title,
            'seo_title' => $data->seo_title,
            'excerpt' => $data->excerpt,
            'body' => $data->body,
            'slug' => $data->slug,
            'image' => $data->image,
            'meta_description' => $data->meta_description,
            'meta_keywords' => $data->meta_keywords,
            'status' => $data->status,
            'featured' => (bool) $data->featured,
            'category' => $data->category ? [
                'id' => $data->category->id,
                'name' => $data->category->name,
                'slug' => $data->category->slug,
            ] : null,
            'author' => $data->author ? [
                'id' => $data->author->id,
                'name' => $data->author->name,
                'email' => $data->author->email,
            ] : null,
            'created_at' => $data->created_at,
            'updated_at' => $data->updated_at,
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
