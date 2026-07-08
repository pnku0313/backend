<?php

namespace App\Http\Controllers\Site\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Post;
use App\Models\PostComment;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\BlogCommentCollection;
class BlogCommentController extends Controller{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
	
	}

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request){
		$messages = [
			'post_id.required' => 'Post is required.',
			'post_id.exists'   => 'Selected post does not exist.',
			'body.required'    => 'Comment body is required.',
		];

		$rules = [
			'post_id'     => 'bail|required|exists:posts,id',
			'body'        => 'required|string|max:1000', // limit comment length
			'guest_name'  => 'nullable|string|max:255',  // optional for guest
			'guest_email' => 'nullable|email|max:255',   // optional for guest
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status'  => 422,
				'success' => false,
				'errors'  => $validator->errors(),
			], 422);
		}

		$post_id = $request->post_id;

		// Determine if user is logged in or guest
		$userId  = auth('api')->check() ? auth('api')->id() : null;
		$isGuest = $userId ? 0 : 1;

		// Create the comment
		$comment = PostComment::create([
			'post_id'     => $post_id,
			'user_id'     => $userId, // null for guest
			'is_guest'    => $isGuest,
			'guest_name'  => $request->guest_name ?? null,
			'guest_email' => $request->guest_email ?? null,
			'body'        => $request->body,
			'status'      => 'pending', // default to pending approval
		]);

		return response()->json([
			'message' => 'Comment submitted successfully!',
			'status'  => 200,
			'success' => true,
			'data'    => [
				'id'         => $comment->id,
				'post_id'    => $comment->post_id,
				'user_id'    => $comment->user_id,
				'is_guest'   => $comment->is_guest,
				'guest_name' => $comment->guest_name,
				'guest_email'=> $comment->guest_email,
				'body'       => $comment->body,
				'status'     => $comment->status,
				'created_at' => $comment->created_at,
				'updated_at' => $comment->updated_at,
			],
		], 200);
	}


    /**
     * Display the specified resource.
     */
    public function show($postId){
		$comments = PostComment::where('post_id', $postId)->where('status', 'approved')
							   ->orderBy('created_at', 'desc')
							   ->get();

		return new BlogCommentCollection($comments);
	}


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
