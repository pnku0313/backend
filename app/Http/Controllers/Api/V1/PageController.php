<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Page;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\PageListCollection;
use App\Http\Resources\PageDetailCollection;
class PageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 20 per page

		$query = Page::with('user');

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('banner_placement', 'like', "%{$search}%")
				  ->orWhere('target_url', 'like', "%{$search}%")
				  ->orWhereHas('user', function ($q2) use ($search) {
					  $q2->where('name', 'like', "%{$search}%")
						 ->orWhere('email', 'like', "%{$search}%");
				  });
			});
		}

		$pages = $query->orderBy($sortBy, $sortDir)
					   ->paginate($perPage);

		return new PageListCollection($pages);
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
			'title.required' => 'Title is required.',
			'slug.required' => 'Slug is required.',
			'slug.regex' => 'Slug can only contain lowercase letters, numbers, and hyphens.',
			'status.in' => 'Status must be either ACTIVE or INACTIVE.',
		];

		$rules = [
			'author_id' => 'required|exists:users,id',
			'title' => 'required|string|min:3',
			'excerpt' => 'nullable|string',
			'body' => 'nullable|string',
			'image' => 'nullable', // handled below
			'slug' => 'required|string|regex:/^[a-z0-9\-]+$/|unique:pages,slug',
			'meta_description' => 'nullable|string',
			'meta_keywords' => 'nullable|string',
			'status' => 'required|in:ACTIVE,INACTIVE',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$page = new Page();

		// Handle image upload (file or base64)
		if ($request->hasFile('image')) {
			$path = $request->file('image')->store('pages', 'public');
			$page->image = $path;
		} elseif ($request->filled('image') && Str::startsWith($request->image, 'data:image')) {
			$page->image = saveBase64Image($request->image, 'page_' . time());
		}

		$page->author_id = auth('api')->user()->id;
		$page->title = $request->title;
		$page->excerpt = $request->excerpt;
		$page->body = $request->body;
		$page->slug = $request->slug;
		$page->meta_description = $request->meta_description;
		$page->meta_keywords = $request->meta_keywords;
		$page->status = $request->status;
		$page->save();

		return response()->json([
			'message' => 'Page created successfully.',
			'status' => 201,
			'success' => true,
			'data' => $page,
		]);
	}


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
       return new PageDetailCollection(Page::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
      return new PageDetailCollection(Page::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id){
		$page = Page::find($id);

		if (!$page) {
			return response()->json([
				'message' => 'Page not found.',
				'status' => 404,
				'success' => false,
			]);
		}

		$messages = [
			'title.required' => 'Title is required.',
			'slug.required' => 'Slug is required.',
			'slug.regex' => 'Slug can only contain lowercase letters, numbers, and hyphens.',
			'status.in' => 'Status must be either ACTIVE or INACTIVE.',
		];

		$rules = [
			'title' => 'required|string|min:3',
			'excerpt' => 'nullable|string',
			'body' => 'nullable|string',
			'image' => 'nullable',
			'slug' => 'required|string|regex:/^[a-z0-9\-]+$/|unique:pages,slug,' . $page->id,
			'meta_description' => 'nullable|string',
			'meta_keywords' => 'nullable|string',
			'status' => 'required|in:ACTIVE,INACTIVE',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		// Handle image upload (file or base64)
		if ($request->hasFile('image')) {
			$path = $request->file('image')->store('pages', 'public');
			$page->image = $path;
		} elseif ($request->filled('image') && Str::startsWith($request->image, 'data:image')) {
			$page->image = saveBase64Image($request->image, 'page_' . time());
		}

		$page->author_id = auth('api')->user()->id; // Optional: only update if needed
		$page->title = $request->title;
		$page->excerpt = $request->excerpt;
		$page->body = $request->body;
		$page->slug = $request->slug;
		$page->meta_description = $request->meta_description;
		$page->meta_keywords = $request->meta_keywords;
		$page->status = $request->status;
		$page->save();

		return response()->json([
			'message' => 'Page updated successfully.',
			'status' => 200,
			'success' => true,
			'data' => $page,
		]);
	}


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$page = Page::find($id);
		if (!$page) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'page not found.',
			]);
		}
		$page->save();
		$page->delete();   // then delete
		return response()->json([
			'status' => 200,
			'success' => true,
			'message' => 'Page deleted successfully.',
		]);
	}
	
	public function bulk_page_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:pages,id', // table: pages
		], [
			'ids.required' => 'Please select at least one page to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more pages do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = Page::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} page(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
