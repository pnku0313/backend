<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Post;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\BlogListCollection;
use App\Http\Resources\BlogDetailCollection;
use Intervention\Image\Facades\Image;
class BlogController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 20 per page

		$query = Post::query();

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				  ->orWhere('created_at', 'like', "%{$search}%");
			});
		}

		$posts = $query->orderBy($sortBy, $sortDir)
					   ->paginate($perPage);

		return new BlogListCollection($posts);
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
        'title.regex' => "Title can contain only letters, numbers, spaces, and basic punctuation.",
    ];

    $rules = [
        'title' => 'required|min:3|max:191|regex:/^[A-Za-z0-9\s\-\.\,\?\!]+$/',
        'seo_title' => 'nullable|max:191',
        'excerpt' => 'nullable|string',
        'body' => 'required|string',
        'category_id' => 'nullable|exists:categories,id',
        'image' => [
            'nullable',
            'string',
            'regex:/^data:image\/(jpeg|jpg|png|gif|webp);base64,|^posts\/.*\.(jpeg|jpg|png|gif|webp)$/',
        ],
        'meta_description' => 'nullable|string',
        'meta_keywords' => 'nullable|string',
        'status' => 'required|in:PUBLISHED,DRAFT,PENDING',
        'featured' => 'nullable|boolean',
    ];

    $validator = Validator::make($request->all(), $rules, $messages);

    if ($validator->fails()) {
        return response()->json([
            'message' => implode(' ', $validator->errors()->all()),
            'status' => 422,
            'success' => false,
        ]);
    }

    $authorId = auth('api')->id();
    if (!$authorId) {
        return response()->json([
            'message' => 'Unauthorized: author not found',
            'status' => 401,
            'success' => false,
        ]);
    }

    // Slug generation (unique)
    $slug = Str::slug($request->title);
    $originalSlug = $slug;
    $counter = 1;
    while (Post::where('slug', $slug)->exists()) {
        $slug = $originalSlug . '-' . $counter++;
    }

    // Handle base64 image
    $imagePath = null;
    if ($request->filled('image') && Str::startsWith($request->image, 'data:image')) {
        $imagePath = $this->saveBase64Image($request->image, 'posts', $request->title);
    }

    try {
        $post = Post::create([
            'author_id' => $authorId,
            'category_id' => $request->category_id,
            'title' => $request->title,
            'seo_title' => $request->seo_title,
            'excerpt' => $request->excerpt,
            'body' => $request->body,
            'image' => $imagePath,
            'slug' => $slug,
            'meta_description' => $request->meta_description,
            'meta_keywords' => $request->meta_keywords,
            'status' => $request->status,
            'featured' => $request->featured ?? 0,
        ]);

        return response()->json([
            'message' => 'Post created successfully!',
            'status' => 200,
            'success' => true,
            'data' => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'status' => $post->status,
            ],
        ]);
    } catch (\Illuminate\Database\QueryException $e) {
        return response()->json([
            'message' => 'Database error: ' . $e->getMessage(),
            'status' => 500,
            'success' => false,
        ]);
    }
}


    /**
     * Display the specified resource.
     */
    public function show(string $id){
        return new BlogDetailCollection(Post::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
     public function edit(string $id){
      return new BlogDetailCollection(Post::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
     public function update(Request $request, $id){
		$post = Post::find($id);

		if (!$post) {
			return response()->json([
				'message' => 'Post not found.',
				'status' => 404,
				'success' => false,
			]);
		}

		$messages = [
			'title.regex' => "Title can contain only letters, numbers, spaces, and basic punctuation.",
		];

		$rules = [
			'title' => 'required|min:3|max:191|regex:/^[A-Za-z0-9\s\-\.\,\?\!]+$/',
			'seo_title' => 'nullable|max:191',
			'excerpt' => 'nullable|string',
			'body' => 'required|string',
			'category_id' => 'nullable|exists:categories,id',
			'image' => [
				'nullable',
				'string',
				'regex:/^data:image\/(jpeg|jpg|png|gif|webp);base64,|^posts\/.*\.(jpeg|jpg|png|gif|webp)$/',
			],
			'meta_description' => 'nullable|string',
			'meta_keywords' => 'nullable|string',
			'status' => 'required|in:PUBLISHED,DRAFT,PENDING',
			'featured' => 'nullable|boolean',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		// Slug update if title has changed
		if ($request->title !== $post->title) {
			$slug = Str::slug($request->title);
			$originalSlug = $slug;
			$counter = 1;

			while (
				Post::where('slug', $slug)->where('id', '!=', $post->id)->exists()
			) {
				$slug = $originalSlug . '-' . $counter++;
			}

			$post->slug = $slug;
			$post->title = $request->title;
		}

		// Update image if new base64 provided
		if ($request->filled('image') && Str::startsWith($request->image, 'data:image')) {
			$post->image = $this->saveBase64Image($request->image, 'posts', $request->title);
		}

		$post->category_id = $request->category_id;
		$post->seo_title = $request->seo_title;
		$post->excerpt = $request->excerpt;
		$post->body = $request->body;
		$post->meta_description = $request->meta_description;
		$post->meta_keywords = $request->meta_keywords;
		$post->status = $request->status;
		$post->featured = $request->featured ?? 0;
		$post->save();

		return response()->json([
			'message' => 'Post updated successfully!',
			'status' => 200,
			'success' => true,
			'data' => [
				'id' => $post->id,
				'title' => $post->title,
				'slug' => $post->slug,
				'status' => $post->status,
			],
		]);
	}
protected function saveBase64Image($base64Image, $folder, $uploadedFile = null){
    if (!is_string($base64Image) || !preg_match('/^data:image\/(\w+);base64,/', $base64Image)) {
        throw new \Exception('Invalid image input');
    }

    $imageData = preg_replace('/^data:image\/\w+;base64,/', '', $base64Image);
    $decoded   = base64_decode($imageData);

    if ($decoded === false) {
        throw new \Exception('Base64 decode failed');
    }

    $image = Image::make($decoded)->resize(1200, 1600, function ($constraint) {
        $constraint->aspectRatio();
        $constraint->upsize();
    });

    // ✅ Force WebP conversion
    $webpSupported = false;

    if (function_exists('imagewebp')) {
        $webpSupported = true; // GD with WebP
    } elseif (class_exists(\Imagick::class)) {
        $imagick = new \Imagick();
        $webpSupported = in_array('WEBP', $imagick->queryFormats());
    }

    if ($webpSupported) {
        $image->encode('webp', 85);
        $filename = $folder . '/' . Str::uuid() . '.webp';
    } else {
        // fallback (if server doesn’t support WebP)
        $image->encode('jpg', 85);
        $filename = $folder . '/' . Str::uuid() . '.jpg';
    }

    Storage::disk('public')->put($filename, (string) $image);

    return $filename;
}
    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$post = Post::find($id);
		if (!$post) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'Post not found.',
			]);
		}
		$post->delete();   // then delete
		return response()->json([
			'status' => 200,
			'success' => true,
			'message' => 'Post deleted successfully.',
		]);
	}
	public function bulk_post_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:posts,id', // table: posts
		], [
			'ids.required' => 'Please select at least one post to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more posts do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = Post::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success' => true,
			'status'  => 200,
			'message' => "{$count} post(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
