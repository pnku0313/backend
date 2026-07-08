<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\ProductCategory;
use App\Models\ProductSubCategory;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\ProductSubCategoryCollection;
use App\Http\Resources\ProductSubCategoryDetailCollection;
class ProductSubCategoryController extends Controller{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 10 per page

		$query = ProductSubCategory::query();

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				  ->orWhere('description', 'like', "%{$search}%");
			});
		}

		$subCategories = $query->orderBy($sortBy, $sortDir)
							   ->paginate($perPage);

		return new ProductSubCategoryCollection($subCategories);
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
			'name.required' => 'Category name is required.',
			'name.regex' => 'Category name can contain only letters, spaces, and hyphens.',
			'product_category_id.exists' => 'Selected parent category does not exist.',
		];

		$rules = [
			'name' => 'bail|required|min:3|max:255|regex:/^[A-Za-z\s\-]+$/',
			'description' => 'nullable|string',
			'product_category_id' => 'nullable|exists:product_categories,id',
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
		while (ProductSubCategory::where('slug', $slug)->exists()) {
			$slug = $originalSlug . '-' . $counter++;
		}

		// Save new category
		$category = new ProductSubCategory();
		$category->name = $request->name;
		$category->description = $request->description;
		$category->slug = $slug;
		$category->product_category_id  = $request->product_category_id;
		$category->save();

		return response()->json([
			'message' => 'Product Sub category created successfully!',
			'status' => 201,
			'success' => true,
			'data' => [
				'id' => $category->id,
				'name' => $category->name,
				'slug' => $category->slug,
				'description' => $category->description,
				'product_category_id' => $category->product_category_id,
			],
		]);
	}


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
       return new ProductSubCategoryDetailCollection(ProductSubCategory::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
       return new ProductSubCategoryDetailCollection(ProductSubCategory::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id){
		$messages = [
			'name.required' => 'Category name is required.',
			'name.regex' => 'Category name can contain only letters, spaces, and hyphens.',
			'product_category_id.exists' => 'Selected parent category does not exist.',
		];

		$rules = [
			'name' => 'bail|required|min:3|max:255|regex:/^[A-Za-z\s\-]+$/',
			'description' => 'nullable|string',
			'product_category_id' => 'nullable|exists:product_categories,id',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$category = ProductSubCategory::find($id);

		if (!$category) {
			return response()->json([
				'message' => 'Product category not found.',
				'status' => 404,
				'success' => false,
			]);
		}

		// Update slug only if name has changed
		if ($category->name !== $request->name) {
			$slug = Str::slug($request->name);
			$originalSlug = $slug;
			$counter = 1;
			while (ProductSubCategory::where('slug', $slug)->where('id', '!=', $id)->exists()) {
				$slug = $originalSlug . '-' . $counter++;
			}
			$category->slug = $slug;
		}

		$category->name = $request->name;
		$category->description = $request->description;
		$category->product_category_id  = $request->product_category_id;
		$category->save();

		return response()->json([
			'message' => 'Product sub category updated successfully!',
			'status' => 200,
			'success' => true,
			'data' => [
				'id' => $category->id,
				'name' => $category->name,
				'slug' => $category->slug,
				'description' => $category->description,
				'category_id' => $category->product_category_id,
			],
		]);
	}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$product_sub_category = ProductSubCategory::find($id);
		if (!$product_sub_category) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'product sub category not found.',
			]);
		}
		$product_sub_category->delete();   // then delete
		return response()->json([
			'status' => 200,
			'success' => true,
			'message' => 'product sub category deleted successfully.',
		]);
	}
	public function bulk_product_subcategory_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:product_sub_categories,id', // table: product_sub_categories
		], [
			'ids.required' => 'Please select at least one sub-category to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more sub-categories do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = ProductSubCategory::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} sub-category(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
