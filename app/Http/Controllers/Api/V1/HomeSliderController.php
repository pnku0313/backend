<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\HomeSlider;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\HomeSliderCollection;
use App\Http\Resources\HomeSliderDetailCollection;
use Illuminate\Support\Facades\Storage;

class HomeSliderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 20 per page

		$query = HomeSlider::query();

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('best_price', 'like', "%{$search}%")
				  ->orWhere('tyre_heading', 'like', "%{$search}%");
			});
		}

		$sliders = $query->orderBy($sortBy, $sortDir)
						 ->paginate($perPage);

		return new HomeSliderCollection($sliders);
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
			'best_price.required' => 'Best price is required.',
			'tyka_heading.required' => 'Tyre heading is required.',
			'off.required' => 'Offer text is required.',
			'target_url.required' => 'Target URL is required.',
			'target_url.url' => 'The target URL must be a valid URL.',
			'background_image.required' => 'Background image is required.',
		];

		$rules = [
			'best_price' => 'nullable|string|max:255',
			'tyka_heading' => 'nullable|string|max:255',
			'off' => 'nullable|string|max:255',
			'button_name' => 'nullable|string|max:255',
			'target_url' => 'nullable|url',
			'is_active' => 'nullable|boolean',
			'background_image' => 'required', // File or base64 image
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$slider = new HomeSlider();

		// Handle image (file or base64)
		if ($request->hasFile('background_image')) {
			$path = $request->file('background_image')->store('home_sliders', 'public');
			$slider->background_image = $path;
		} elseif ($request->filled('background_image') && Str::startsWith($request->background_image, 'data:image')) {
			$slider->background_image = saveBase64Image($request->background_image, 'home_sliders', 'slider');
		}

		$slider->best_price = $request->best_price;
		$slider->tyka_heading = $request->tyka_heading;
		$slider->off = $request->off;
		$slider->button_name = $request->button_name;
		$slider->target_url = $request->target_url;
		$slider->is_active = $request->is_active ?? 0;

		$slider->save();

		return response()->json([
			'message' => 'Home slider created successfully.',
			'status' => 201,
			'success' => true,
			'data' => $slider,
		]);
	}


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
       return new HomeSliderDetailCollection(HomeSlider::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
      return new HomeSliderDetailCollection(HomeSlider::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id){
		$slider = HomeSlider::find($id);

		if (!$slider) {
			return response()->json([
				'message' => 'Home slider not found.',
				'status' => 404,
				'success' => false,
			]);
		}

		$messages = [
			'best_price.required' => 'Best price is required.',
			'tyka_heading.required' => 'Tyre heading is required.',
			'off.required' => 'Offer text is required.',
			'button_name.required' => 'Button name is required.',
			'target_url.required' => 'Target URL is required.',
			'target_url.url' => 'The target URL must be a valid URL.',
		];

		$rules = [
			'best_price' => 'sometimes|nullable|string|max:255',
			'tyka_heading' => 'sometimes|nullable|string|max:255',
			'off' => 'sometimes|nullable|string|max:255',
			'button_name' => 'sometimes|nullable|string|max:255',
			'target_url' => 'sometimes|nullable|url',
			'is_active' => 'nullable|boolean',
			'background_image' => 'nullable', // optional for update
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		// Handle new image (file or base64)
		if ($request->hasFile('background_image')) {
			// Delete old image if exists
			if ($slider->background_image && Storage::disk('public')->exists($slider->background_image)) {
				Storage::disk('public')->delete($slider->background_image);
			}

			$path = $request->file('background_image')->store('home_sliders', 'public');
			$slider->background_image = $path;

		} elseif ($request->filled('background_image') && Str::startsWith($request->background_image, 'data:image')) {
			if ($slider->background_image && Storage::disk('public')->exists($slider->background_image)) {
				Storage::disk('public')->delete($slider->background_image);
			}

			$path = saveBase64Image($request->background_image, 'home_sliders', 'slider');
			if (!$path) {
				return response()->json([
					'message' => 'Failed to upload base64 image.',
					'status' => 500,
					'success' => false,
				]);
			}

			$slider->background_image = $path;
		}

		// Update other fields (only if present)
		if ($request->filled('best_price')) $slider->best_price = $request->best_price;
		if ($request->filled('tyka_heading')) $slider->tyka_heading = $request->tyka_heading;
		if ($request->filled('off')) $slider->off = $request->off;
		if ($request->filled('button_name')) $slider->button_name = $request->button_name;
		if ($request->filled('target_url')) $slider->target_url = $request->target_url;
		if (!is_null($request->is_active)) $slider->is_active = $request->is_active;

		$slider->save();

		return response()->json([
			'message' => 'Home slider updated successfully.',
			'status' => 200,
			'success' => true,
			'data' => $slider,
		]);
	}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$banner = HomeSlider::find($id);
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
			'message' => 'Slider deleted successfully.',
		]);
	}
	public function bulk_home_slider_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:home_sliders,id', // table: home_sliders
		], [
			'ids.required' => 'Please select at least one home slider to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more home sliders do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = HomeSlider::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} home slider(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
