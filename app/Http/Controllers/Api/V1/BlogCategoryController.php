<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Category;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\BlogCategoryCollection;
use App\Http\Resources\BlogCategoryDetailCollection;
class BlogCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 20 per page

		$query = Category::query();

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				  ->orWhere('created_at', 'like', "%{$search}%");
			});
		}

		$categories = $query->orderBy($sortBy, $sortDir)
							->paginate($perPage);

		return new BlogCategoryCollection($categories);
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
       $messages = [
			'name.regex' => "Category name can contain only letters, spaces, and hyphens.",
		];

		$rules = [
			'name' => 'bail|required|min:3|max:191|regex:/^[A-Za-z\s\-]+$/',
			'parent_id' => 'nullable|exists:categories,id',
			'order' => 'nullable|integer|min:1',
		];
		  $validator = Validator::make($request->all(), $rules, $messages);

			if ($validator->fails()) {
				return response()->json([
					'message' => implode(' ', $validator->errors()->all()),
					'status' => 422,
					'success' => false,
				]);
			}
			$slug = Str::slug($request->name);
			$originalSlug = $slug;
			$counter = 1;
			while (Category::where('slug', $slug)->exists()) {
				$slug = $originalSlug . '-' . $counter++;
			}
			 $category = new Category();
			 $category->name = $request->name;
			$category->slug = $slug;
			$category->parent_id = $request->parent_id;
			$category->order = $request->order ?? 1;
			$category->save();
			return response()->json([
				'message' => 'Category created successfully!',
				'status' => 200,
				'success' => true,
				'data' => [
					'id' => $category->id,
					'name' => $category->name,
					'slug' => $category->slug,
					'parent_id' => $category->parent_id,
				],
			]);

    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return new BlogCategoryDetailCollection(Category::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
      return new BlogCategoryDetailCollection(Category::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id){
		$category = Category::find($id);

		if (!$category) {
			return response()->json([
				'message' => 'Category not found.',
				'status' => 404,
				'success' => false,
			]);
		}

		$messages = [
			'name.regex' => "Category name can contain only letters, spaces, and hyphens.",
		];

		$rules = [
			'name' => 'bail|required|min:3|max:191|regex:/^[A-Za-z\s\-]+$/',
			'parent_id' => 'nullable|exists:categories,id|not_in:' . $id, // prevent self-reference
			'order' => 'nullable|integer|min:1',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		// Update name and regenerate slug if name changed
		if ($category->name !== $request->name) {
			$slug = Str::slug($request->name);
			$originalSlug = $slug;
			$counter = 1;

			while (Category::where('slug', $slug)->where('id', '!=', $id)->exists()){
				$slug = $originalSlug . '-' . $counter++;
			}

			$category->slug = $slug;
			$category->name = $request->name;
		}

		$category->parent_id = $request->parent_id;
		$category->order = $request->order ?? $category->order;
		$category->save();

		return response()->json([
			'message' => 'Category updated successfully!',
			'status' => 200,
			'success' => true,
			'data' => [
				'id' => $category->id,
				'name' => $category->name,
				'slug' => $category->slug,
				'parent_id' => $category->parent_id,
			],
		]);
	}


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$customer = Category::find($id);
		if (!$customer) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'Category not found.',
			]);
		}
		$customer->delete();   // then delete
		return response()->json([
			'status' => 200,
			'success' => true,
			'message' => 'Category deleted successfully.',
		]);
	}
	public function bulk_category_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:categories,id', // table: categories
		], [
			'ids.required' => 'Please select at least one category to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more categories do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = Category::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success' => true,
			'status'  => 200,
			'message' => "{$count} category(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
