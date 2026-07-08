<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Banner;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\BannerCollection;
use App\Http\Resources\BannerDetailCollection;
class BannerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sort     = $request->get('sort', 'desc');
		$perPage  = (int) $request->get('perPage', 10); // 👈 default 20 if not provided

		$shop_query = Banner::query();

		if (!empty($search)) {
			$shop_query->where(function ($query) use ($search) {
				$query->where('banner_placement', 'like', "%{$search}%")
					  ->orWhere('target_url', 'like', "%{$search}%");
			});
		}

		return new BannerCollection(
			$shop_query->orderBy('created_at', $sort)->paginate($perPage)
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
			'banner_placement.regex' => 'Placement can contain only letters, spaces, and hyphens.',
			'target_url.url' => 'The target URL must be a valid URL.',
		];

		$rules = [
			'banner_placement' => 'nullable|min:3|regex:/^[A-Za-z\s\-]+$/',
			'target_url' => 'nullable|url',
			'banner_image' => 'nullable', // Will validate in code
			'is_active' => 'nullable|boolean',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$banner = new Banner();

		// Handle banner image
		if ($request->hasFile('banner_image')) {
			$path = $request->file('banner_image')->store('banners', 'public');
			$banner->banner_image = $path;
		} elseif ($request->filled('banner_image') && Str::startsWith($request->banner_image, 'data:image')) {
			$banner->banner_image = $this->saveBase64Image($request->banner_image, 'banner_' . time());
		}

		$banner->banner_placement = $request->banner_placement;
		$banner->target_url = $request->target_url;
		$banner->is_active = $request->is_active ?? 0;
		$banner->position = $request->position;
		$banner->save();

		return response()->json([
			'message' => 'Banner created successfully.',
			'status' => 201,
			'success' => true,
			'data' => $banner,
		]);
	}
	
	private function saveBase64Image($base64Image, $prefix = 'banner'){
		
		[$type, $data] = explode(';', $base64Image);
		[, $encoded] = explode(',', $data);

		preg_match('/data:image\/(.*)/', $type, $matches);
		$extension = $matches[1] ?? 'png';

		$filename = 'banners/' . Str::slug($prefix) . '_' . time() . '.' . $extension;

		\Storage::disk('public')->put($filename, base64_decode($encoded));

		return $filename;
	}


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
      return new BannerDetailCollection(Banner::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
      return new BannerDetailCollection(Banner::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
   	public function update(Request $request, $id){
	   
		$banner = Banner::findOrFail($id);

		$messages = [
			'banner_placement.regex' => 'Placement can contain only letters, spaces, and hyphens.',
			'target_url.url' => 'The target URL must be a valid URL.',
		];

		$rules = [
			'banner_placement' => 'nullable|min:3|regex:/^[A-Za-z\s\-]+$/',
			'target_url' => 'nullable|url',
			'banner_image' => 'nullable', // We'll handle validation in code
			'is_active' => 'nullable|boolean',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		// Handle banner image
		if ($request->hasFile('banner_image')) {
			// Save the uploaded file
			$path = $request->file('banner_image')->store('banners', 'public');
			$banner->banner_image = $path;
		} elseif ($request->filled('banner_image') && Str::startsWith($request->banner_image, 'data:image')) {
			// Handle base64 image
			$banner->banner_image = $this->saveBase64Image($request->banner_image, 'banner_' . $id);
		}

		// Update other fields
		$banner->banner_placement = $request->banner_placement;
		$banner->target_url = $request->target_url;
		$banner->is_active = $request->is_active ?? 0;
		$banner->position = $request->position;
		$banner->save();

		return response()->json([
			'message' => 'Banner updated successfully.',
			'status' => 200,
			'success' => true,
			'data' => $banner,
		]);
	}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$banner = Banner::find($id);
		if (!$banner) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'banner not found.',
			]);
		}
		$banner->save();
		$banner->delete();   // then delete
		return response()->json([
			'status' => 200,
			'success' => true,
			'message' => 'Banner deleted successfully.',
		]);
	}
	public function bulk_banner_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:banners,id', // table: banners
		], [
			'ids.required' => 'Please select at least one banner to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more banners do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = Banner::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success' => true,
			'status'  => 200,
			'message' => "{$count} banner(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
