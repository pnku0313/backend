<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\ProductCategory;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\ProductCategoryCollection;
use App\Http\Resources\ProductCategoryDetailCollection;
class ProductCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search = $request->get('search');
		$sort = $request->get('sort', 'desc');
		$shop_query = ProductCategory::query();

		if (!empty($search)) {
			$shop_query->where(function ($query) use ($search) {
				$query->where('name', 'like', "%{$search}%")
					  ->orWhere('status', 'like', "%{$search}%");
					  
			});
		}

		return new ProductCategoryCollection(
			$shop_query->orderBy('created_at', $sort)->paginate(20)
		);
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
			'category_id.exists' => 'Selected parent category does not exist.',
		];

		$rules = [
			'name' => 'bail|required|min:3|max:255|regex:/^[A-Za-z\s\-]+$/',
			'description' => 'nullable|string',
			'category_id' => 'nullable|exists:product_categories,id',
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
		while (ProductCategory::where('slug', $slug)->exists()) {
			$slug = $originalSlug . '-' . $counter++;
		}

		// Save new category
		$category = new ProductCategory();
		$category->name = $request->name;
		$category->description = $request->description;
		$category->slug = $slug;
		$category->category_id = $request->category_id;
		$category->save();

		return response()->json([
			'message' => 'Product category created successfully!',
			'status' => 201,
			'success' => true,
			'data' => [
				'id' => $category->id,
				'name' => $category->name,
				'slug' => $category->slug,
				'description' => $category->description,
				'category_id' => $category->category_id,
			],
		]);
	}

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
       return new ProductCategoryDetailCollection(ProductCategory::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return new ProductCategoryDetailCollection(ProductCategory::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
	public function update(Request $request, $id){
		$messages = [
			'name.required' => 'Category name is required.',
			'name.regex' => 'Category name can contain only letters, spaces, and hyphens.',
			'category_id.exists' => 'Selected parent category does not exist.',
		];

		$rules = [
			'name' => 'bail|required|min:3|max:255|regex:/^[A-Za-z\s\-]+$/',
			'description' => 'nullable|string',
			'category_id' => 'nullable|exists:product_categories,id',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$category = ProductCategory::find($id);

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
			while (ProductCategory::where('slug', $slug)->where('id', '!=', $id)->exists()) {
				$slug = $originalSlug . '-' . $counter++;
			}
			$category->slug = $slug;
		}

		$category->name = $request->name;
		$category->description = $request->description;
		$category->category_id = $request->category_id;
		$category->save();

		return response()->json([
			'message' => 'Product category updated successfully!',
			'status' => 200,
			'success' => true,
			'data' => [
				'id' => $category->id,
				'name' => $category->name,
				'slug' => $category->slug,
				'description' => $category->description,
				'category_id' => $category->category_id,
			],
		]);
	}


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$product_coupon = ProductCategory::find($id);
		if (!$product_coupon) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'product category not found.',
			]);
		}
		$product_coupon->delete();   // then delete
		return response()->json([
			'status' => 200,
			'success' => true,
			'message' => 'product category deleted successfully.',
		]);
	}
	public function bulk_product_category_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:product_categories,id', // table: product_categories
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
		$count = ProductCategory::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} category(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
