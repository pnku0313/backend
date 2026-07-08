<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Post;
use Illuminate\Http\Resources\Json\ResourceCollection;
use App\Http\Resources\UserProfileDetailCollection;
use App\Http\Resources\BlogListCollection;

class BlogCommentCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     */
    public function toArray(Request $request): array
    {
       return [
            'data' => $this->collection->map(function ($data) {
                return [
                    'id' => (int) $data->id,
                    'post_id' => $data->post_id,
                    'user_id' => $data->user_id,
                    'is_guest' => (bool) !$data->user_id, // true if guest
                    'guest_name' => $data->guest_name,
                    'guest_email' => $data->guest_email,
                    'body' => $data->body,
                    'status' => $data->status,
                    'created_at' => $data->created_at,
                    'updated_at' => $data->updated_at,
                    'user' => $this->getUserDetail($data),
                    'post' => $this->getPost($data->post_id),
                    'detail_links' => [
                        'single_comment' => route('site-post-comment.show', $data->id),
                    ]
                ];
            }),
        ];
    }

    protected function getUserDetail($comment)
    {
        if ($comment->user) {
            return new UserProfileDetailCollection(collect([$comment->user]));
        } else {
            return [
                'id' => null,
                'name' => $comment->guest_name,
                'email' => $comment->guest_email,
            ];
        }
    }

    protected function getPost($id)
    {
        return new BlogListCollection(Post::where('id', $id)->get());
    }

    public function with($request)
    {
        return [
            'success' => true,
            'status' => 200,
        ];
    }
}
