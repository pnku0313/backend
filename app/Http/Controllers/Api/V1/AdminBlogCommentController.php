<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Post;
use App\Models\PostComment;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\BlogCommentCollection;
class AdminBlogCommentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
     public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'id');       // default sort by 'id'
		$sortDir  = $request->get('sortDir', 'desc');    // default sort direction
		$perPage  = (int) $request->get('perPage', 20);  // default 20 per page

		$query = PostComment::query();

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('guest_name', 'like', "%{$search}%")
				  ->orWhere('guest_email', 'like', "%{$search}%")
				  ->orWhere('body', 'like', "%{$search}%")
				  ->orWhere('status', 'like', "%{$search}%");
			});
		}

		$comments = $query->orderBy($sortBy, $sortDir)
						  ->paginate($perPage);

		return new BlogCommentCollection($comments);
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
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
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
	

	public function updateStatus(Request $request, $id)
	{
		// Validate using Validator::make()
		$validator = Validator::make($request->all(), [
			'status' => 'required|in:pending,approved,rejected',
		], [
			'status.required' => 'Please provide a status.',
			'status.in'       => 'Status must be one of: pending, approved, rejected.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Find the comment
		$comment = PostComment::find($id);

		if (!$comment) {
			return response()->json([
				'success' => false,
				'status'  => 404,
				'message' => 'Post comment not found',
			], 404);
		}

		// Update status
		$comment->status = $request->status;
		$comment->save();

		return response()->json([
			'success' => true,
			'status'  => 200,
			'message' => "Comment status updated to {$comment->status} successfully.",
			'data'    => [
				'id'          => $comment->id,
				'post_id'     => $comment->post_id,
				'user_id'     => $comment->user_id,
				'guest_name'  => $comment->guest_name,
				'guest_email' => $comment->guest_email,
				'body'        => $comment->body,
				'status'      => $comment->status,
			],
		], 200);
	}


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$comment = PostComment::find($id);

		if (!$comment) {
			return response()->json([
				'status'  => 404,
				'success' => false,
				'message' => 'Post comment not found.',
			], 404);
		}

		$comment->delete();

		return response()->json([
			'status'  => 200,
			'success' => true,
			'message' => 'Post comment deleted successfully.',
		], 200);
	}
	
	public function bulk_post_comment_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:post_comments,id', // table: post_comments
		], [
			'ids.required' => 'Please select at least one post comment to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more post comments do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = PostComment::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} post comment(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}


}
