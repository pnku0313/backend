<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\ChildCategory;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\ProductChildCategoryCollection;
use App\Http\Resources\ProductChildCategoryDetailCollection;
class ProductChildCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
     public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 10 per page

		$query = ChildCategory::query();

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				  ->orWhere('description', 'like', "%{$search}%");
			});
		}

		$childCategories = $query->orderBy($sortBy, $sortDir)
								 ->paginate($perPage);

		return new ProductChildCategoryCollection($childCategories);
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
    // public function store(Request $request){
	// 	$messages = [
	// 		'name.required' => 'Category name is required.',
	// 		'name.regex' => 'Category name can contain only letters, spaces, and hyphens.',
	// 		'product_category_id.exists' => 'Selected parent category does not exist.',
	// 		'product_subcategory_id.exists' => 'Selected child category does not exist.',
	// 	];

	// 	$rules = [
	// 		'name' => 'bail|required|min:3|max:255|regex:/^[A-Za-z\s\-]+$/',
	// 		'description' => 'nullable|string',
	// 		'product_category_id' => 'nullable|exists:product_categories,id',
	// 		'product_subcategory_id' => 'nullable|exists:product_sub_categories,id',
	// 	];

	// 	$validator = Validator::make($request->all(), $rules, $messages);

	// 	if ($validator->fails()) {
	// 		return response()->json([
	// 			'message' => implode(' ', $validator->errors()->all()),
	// 			'status' => 422,
	// 			'success' => false,
	// 		]);
	// 	}

	// 	// Generate unique slug
	// 	$slug = Str::slug($request->name);
	// 	$originalSlug = $slug;
	// 	$counter = 1;
	// 	while (ChildCategory::where('slug', $slug)->exists()) {
	// 		$slug = $originalSlug . '-' . $counter++;
	// 	}

	// 	// Save new category
	// 	$category = new ChildCategory();
	// 	$category->name = $request->name;
	// 	$category->description = $request->description;
	// 	$category->slug = $slug;
	// 	$category->product_category_id  = $request->product_category_id;
	// 	$category->product_subcategory_id = $request->product_subcategory_id;
		
	// 	$category->save();

	// 	return response()->json([
	// 		'message' => 'Product Child category created successfully!',
	// 		'status' => 201,
	// 		'success' => true,
	// 		'data' => [
	// 			'id' => $category->id,
	// 			'name' => $category->name,
	// 			'slug' => $category->slug,
	// 			'description' => $category->description,
	// 			'product_category_id' => $category->product_category_id,
	// 			'product_subcategory_id' => $category->product_subcategory_id,
	// 		],
	// 	]);
	// }
    public function store(Request $request){
		$messages = [
			'name.required' => 'Category name is required.',
			'name.regex' => 'Category name can contain only letters, spaces, and hyphens.',
			'product_category_id.exists' => 'Selected parent category does not exist.',
			'product_subcategory_id.exists' => 'Selected child category does not exist.',
		];

		$rules = [
			'name' => 'bail|required|min:3|max:255|regex:/^[A-Za-z\s\-]+$/',
			'description' => 'nullable|string',
			'product_category_id' => 'nullable|exists:product_categories,id',
			'product_subcategory_id' => 'nullable|exists:product_sub_categories,id',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		// Generate unique slug
		$slug = Str::slug($request->name);
		$originalSlug = $slug;
		$counter = 1;
		while (ChildCategory::where('slug', $slug)->exists()) {
			$slug = $originalSlug . '-' . $counter++;
		}

		// Save new category
		$category = new ChildCategory();
		$category->name = $request->name;
		$category->description = $request->description;
		$category->slug = $slug;
		$category->product_category_id  = $request->product_category_id;
		$category->product_subcategory_id = $request->product_subcategory_id;
		$category->save();

		return response()->json([
			'message' => 'Product Child category created successfully!',
			'status' => 201,
			'success' => true,
			'data' => [
				'id' => $category->id,
				'name' => $category->name,
				'slug' => $category->slug,
				'description' => $category->description,
				'product_category_id' => $category->product_category_id,
				'product_subcategory_id' => $category->product_subcategory_id,
			],
		]);
	}

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
       return new ProductChildCategoryDetailCollection(ChildCategory::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
       return new ProductChildCategoryDetailCollection(ChildCategory::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
    // public function update(Request $request, $id){
	// 	$category = ChildCategory::find($id);
	// 	if (!$category) {
	// 		return response()->json([
	// 			'message' => 'Child category not found.',
	// 			'status' => 404,
	// 			'success' => false,
	// 		]);
	// 	}

	// 	$messages = [
	// 		'name.required' => 'Category name is required.',
	// 		'name.regex' => 'Category name can contain only letters, spaces, and hyphens.',
	// 		'product_category_id.exists' => 'Selected parent category does not exist.',
	// 		'product_subcategory_id.exists' => 'Selected subcategory does not exist.',
	// 	];

	// 	$rules = [
	// 		'name' => 'bail|required|min:3|max:255|regex:/^[A-Za-z\s\-]+$/',
	// 		'description' => 'nullable|string',
	// 		'product_category_id' => 'nullable|exists:product_categories,id',
	// 		'product_subcategory_id' => 'nullable|exists:product_sub_categories,id',
	// 	];

	// 	$validator = Validator::make($request->all(), $rules, $messages);

	// 	if ($validator->fails()) {
	// 		return response()->json([
	// 			'message' => implode(' ', $validator->errors()->all()),
	// 			'status' => 422,
	// 			'success' => false,
	// 		]);
	// 	}

	// 	// Generate unique slug (only if name changed)
	// 	if ($request->name !== $category->name) {
	// 		$slug = Str::slug($request->name);
	// 		$originalSlug = $slug;
	// 		$counter = 1;
	// 		while (ChildCategory::where('slug', $slug)->where('id', '!=', $id)->exists()) {
	// 			$slug = $originalSlug . '-' . $counter++;
	// 		}
	// 		$category->slug = $slug;
	// 	}

	// 	// Update category data
	// 	$category->name = $request->name;
	// 	$category->description = $request->description;
	// 	$category->product_category_id  = $request->product_category_id;
	// 	$category->product_subcategory_id = $request->product_subcategory_id;
	// 	$category->save();

	// 	return response()->json([
	// 		'message' => 'Product child category updated successfully!',
	// 		'status' => 200,
	// 		'success' => true,
	// 		'data' => [
	// 			'id' => $category->id,
	// 			'name' => $category->name,
	// 			'slug' => $category->slug,
	// 			'description' => $category->description,
	// 			'product_category_id' => $category->product_category_id,
	// 			'product_subcategory_id' => $category->product_subcategory_id,
	// 		],
	// 	]);
	// }
	public function update(Request $request, $id)
	{
		$category = ChildCategory::find($id);
		if (!$category) {
			return response()->json([
				'message' => 'Child category not found.',
				'status' => 404,
				'success' => false,
			]);
		}

		$messages = [
			'name.required' => 'Category name is required.',
			'name.regex' => 'Category name can contain only letters, spaces, and hyphens.',
			'product_category_id.exists' => 'Selected parent category does not exist.',
			'product_subcategory_id.exists' => 'Selected subcategory does not exist.',
			'banner_image.image' => 'Banner must be an image.',
			'banner_image.mimes' => 'Banner must be jpg, jpeg, png or webp format.',
		];

		$rules = [
			'name' => 'bail|required|min:3|max:255|regex:/^[A-Za-z\s\-]+$/',
			'description' => 'nullable|string',
			'product_category_id' => 'nullable|exists:product_categories,id',
			'product_subcategory_id' => 'nullable|exists:product_sub_categories,id',

			// Banner Image Validation
			'banner_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
		];
		$validator = Validator::make($request->all(), $rules, $messages);
		// dd($request->all());
		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		// Generate unique slug only if name changed
		if ($request->name !== $category->name) {

			$slug = Str::slug($request->name);
			$originalSlug = $slug;
			$counter = 1;

			while (
				ChildCategory::where('slug', $slug)
					->where('id', '!=', $id)
					->exists()
			) {
				$slug = $originalSlug . '-' . $counter++;
			}

			$category->slug = $slug;
		}

		// Update category data
		$category->name = $request->name;
		$category->description = $request->description;
		$category->product_category_id = $request->product_category_id;
		$category->product_subcategory_id = $request->product_subcategory_id;

		// Banner Upload Logic
		if ($request->hasFile('banner_image')) {
			// dd("here");
			if (
				!empty($category->banner_image) &&
				file_exists(public_path($category->banner_image))
			) {
				unlink(public_path($category->banner_image));
			}

			$file = $request->file('banner_image');
			$filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
			$destinationPath = public_path('uploads/child-category-banners');

			if (!file_exists($destinationPath)) {
				mkdir($destinationPath, 0777, true);
			}

			$file->move($destinationPath, $filename);

			$category->banner_image = 'uploads/child-category-banners/' . $filename;
		}

		$category->save();

		return response()->json([
			'message' => 'Product child category updated successfully!',
			'status' => 200,
			'success' => true,
			'data' => [
				'id' => $category->id,
				'name' => $category->name,
				'slug' => $category->slug,
				'description' => $category->description,
				'product_category_id' => $category->product_category_id,
				'product_subcategory_id' => $category->product_subcategory_id,

				'banner_image' => $category->banner_image
					? asset($category->banner_image)
					: null,
			],
		]);

	}
    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$product_child_category = ChildCategory::find($id);
		if (!$product_child_category) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'product sub category not found.',
			]);
		}
		$product_child_category->delete();   // then delete
		return response()->json([
			'status' => 200,
			'success' => true,
			'message' => 'product child category deleted successfully.',
		]);
	}
	public function bulk_child_category_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:child_categories,id', // table: child_categories
		], [
			'ids.required' => 'Please select at least one child category to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more child categories do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = ChildCategory::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} child category(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
