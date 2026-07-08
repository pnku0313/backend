<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class BlogListCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array{
		return [
			'data' => $this->collection->map(function ($post) {
				return [
					'id' => (int) $post->id,
					'title' => $post->title,
					'seo_title' => $post->seo_title,
					'excerpt' => $post->excerpt,
					'body' => $post->body,
					'slug' => $post->slug,
					'image' => $post->image,
					'meta_description' => $post->meta_description,
					'meta_keywords' => $post->meta_keywords,
					'status' => $post->status,
					'featured' => (bool) $post->featured,
					'category' => $post->category ? [
						'id' => $post->category->id,
						'name' => $post->category->name,
						'slug' => $post->category->slug,
					] : null,
					'author' => $post->author ? [
						'id' => $post->author->id,
						'name' => $post->author->name,
						'email' => $post->author->email,
					] : null,
					'created_at' => $post->created_at,
					'updated_at' => $post->updated_at,
				];
			}),
		];
	}

}
