<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Brand;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\BrandCollection;
use Intervention\Image\Facades\Image;
use App\Http\Resources\BrandDetailCollection;
class ProductBrandController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 10 per page

		$query = Brand::query();

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				  ->orWhere('status', 'like', "%{$search}%");
			});
		}

		$categories = $query->orderBy($sortBy, $sortDir)
							->paginate($perPage);

		return new BrandCollection($categories);
	}



    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }
	protected function resizeAndSaveImage($file, $folder){
		$filename = $folder . '/' . Str::uuid() . '.jpg';
		$image = Image::make($file)->resize(600, 600, function ($constraint) {
			$constraint->aspectRatio();
			$constraint->upsize();
		})->encode('jpg', 85);

		Storage::disk('public')->put($filename, $image);
		return $filename;
	}

	protected function resizeAndSaveBase64($base64Image, $folder)
	{
		$filename = $folder . '/' . Str::uuid() . '.jpg';
		$imageData = preg_replace('/^data:image\/\w+;base64,/', '', $base64Image);
		$image = Image::make(base64_decode($imageData))->resize(600, 600, function ($constraint) {
			$constraint->aspectRatio();
			$constraint->upsize();
		})->encode('jpg', 85);

		Storage::disk('public')->put($filename, $image);
		return $filename;
	}
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request){
		$messages = [
			'brand_name.required' => 'Brand name is required.',
			'brand_name.max' => 'Brand name must not exceed 150 characters.',
			'brand_description.max' => 'Description must not exceed 150 characters.',
			'slug.max' => 'Slug must not exceed 100 characters.',
			'logo.image' => 'Logo must be an image.',
			'logo.mimes' => 'Logo must be a file of type: jpeg, png, jpg, gif, svg.',
			'logo.max' => 'Logo size must not exceed 2MB.',
			'meta_title.max' => 'Meta title must not exceed 100 characters.',
			'meta_description.max' => 'Meta description must not exceed 100 characters.',
			'sort_order.max' => 'Sort order must not exceed 100 characters.',
			'is_active.boolean' => 'Active must be true or false.',
			'menu_status.boolean' => 'Menu status must be true or false.',
		];

		$rules = [
			'brand_name' => 'required|string|max:150',
			'brand_description' => 'nullable|string|max:150',
			'slug' => 'nullable|string|max:100',
			'logo' => 'nullable', // validation will happen inside methods
			'meta_title' => 'nullable|string|max:100',
			'meta_description' => 'nullable|string|max:100',
			'sort_order' => 'nullable|string|max:100',
			'is_active' => 'nullable|boolean',
			'menu_status' => 'nullable|boolean',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$brand = new Brand();

		$brand->brand_name = $request->brand_name;
		$brand->brand_description = $request->brand_description;
		$brand->slug = $request->slug;
		$brand->meta_title = $request->meta_title;
		$brand->meta_description = $request->meta_description;
		$brand->sort_order = $request->sort_order;
		$brand->is_active = $request->is_active ?? true;
		$brand->menu_status = $request->menu_status ?? false;

		// Handle logo like default_image
		// Handle logo like HomeSlider's background_image
		
		if ($request->hasFile('logo')) {
			$brand->logo = $this->resizeAndSaveImage($request->file('logo'), 'brands');
		} elseif ($request->filled('logo') && Str::startsWith($request->logo, 'data:image')) {
			$brand->logo = $this->resizeAndSaveBase64($request->logo, 'brands');
		}
		


		$brand->save();

		return response()->json([
			'message' => 'Brand created successfully.',
			'status' => 201,
			'success' => true,
			'data' => $brand,
		]);
	}


    /**
     * Display the specified resource.
     */
     public function show(string $id){
       return new BrandDetailCollection(Brand::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
       return new BrandDetailCollection(Brand::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id){
    $messages = [
        'brand_name.required' => 'Brand name is required.',
        'brand_name.max' => 'Brand name must not exceed 150 characters.',
        'brand_description.max' => 'Description must not exceed 150 characters.',
        'slug.max' => 'Slug must not exceed 100 characters.',
        'logo.image' => 'Logo must be an image.',
        'logo.mimes' => 'Logo must be a file of type: jpeg, png, jpg, gif, svg.',
        'logo.max' => 'Logo size must not exceed 2MB.',
        'meta_title.max' => 'Meta title must not exceed 100 characters.',
        'meta_description.max' => 'Meta description must not exceed 100 characters.',
        'sort_order.max' => 'Sort order must not exceed 100 characters.',
        'is_active.boolean' => 'Active must be true or false.',
        'menu_status.boolean' => 'Menu status must be true or false.',
    ];

    $rules = [
        'brand_name' => 'required|string|max:150',
        'brand_description' => 'nullable|string|max:150',
        'slug' => 'nullable|string|max:100',
        'logo' => 'nullable', // handled separately
        'meta_title' => 'nullable|string|max:100',
        'meta_description' => 'nullable|string|max:100',
        'sort_order' => 'nullable|string|max:100',
        'is_active' => 'nullable|boolean',
        'menu_status' => 'nullable|boolean',
    ];

    $validator = Validator::make($request->all(), $rules, $messages);

    if ($validator->fails()) {
        return response()->json([
            'message' => implode(' ', $validator->errors()->all()),
            'status' => 422,
            'success' => false,
        ]);
    }

    $brand = Brand::findOrFail($id);

    $brand->brand_name = $request->brand_name;
    $brand->brand_description = $request->brand_description;
    $brand->slug = $request->slug;
    $brand->meta_title = $request->meta_title;
    $brand->meta_description = $request->meta_description;
    $brand->sort_order = $request->sort_order;
    $brand->is_active = $request->is_active ?? $brand->is_active;
    $brand->menu_status = $request->menu_status ?? $brand->menu_status;

    // Handle logo update like HomeSlider's background_image
    if ($request->hasFile('logo')) {
			$brand->logo = $this->resizeAndSaveImage($request->file('logo'), 'brands');
		} elseif ($request->filled('logo') && Str::startsWith($request->logo, 'data:image')) {
			$brand->logo = $this->resizeAndSaveBase64($request->logo, 'brands');
		}

    $brand->save();

    return response()->json([
        'message' => 'Brand updated successfully.',
        'status' => 200,
        'success' => true,
        'data' => $brand,
    ]);
}


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$brand = Brand::find($id);
		if (!$brand) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'brand not found.',
			]);
		}
		$brand->save();
		$brand->delete();   // then delete
		return response()->json([
			'status' => 200,
			'success' => true,
			'message' => 'brand deleted successfully.',
		]);
	}
	public function bulk_brand_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:brands,id', // table: brands
		], [
			'ids.required' => 'Please select at least one brand to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more brands do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = Brand::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} brand(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
