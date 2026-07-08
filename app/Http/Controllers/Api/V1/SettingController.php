<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\User;
use App\Models\OrderDetail;
use App\Models\UserAddress;
use App\Models\ProductVariant;
use App\Services\PayUService;
use App\Services\PayPalService;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Mail\OrderStatusUpdatedMail;
use App\Notifications\OrderStatusDatabaseNotification;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;
use App\Http\Resources\AdminOrderListCollection;
use App\Http\Resources\AdminOrderDetailCollection;
use Illuminate\Foundation\Validation\ValidatesRequests;
class SettingController extends Controller
{
	 use ValidatesRequests;
	public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 10 per page

		$query = Setting::query();

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				  ->orWhere('val', 'like', "%{$search}%");
			});
		}

		$settings = $query->orderBy($sortBy, $sortDir)
						  ->paginate($perPage);

		return response()->json([
			'success'  => true,
			'status'   => 200,
			'settings' => $settings,
		]);
	}


	public function store(Request $request){
		try {
			// Validate request
			$rules = Setting::getValidationRules();
			$data = $this->validate($request, $rules);
			$validSettings = array_keys($rules);

			// Handle Logo
			$image = $request->file('logo');
			$logo = Setting::where('name', 'logo')->value('val');
			if ($image) {
				$imagename = time() . '_logo.' . $image->getClientOriginalExtension();

				if (!Storage::disk('public')->exists('logo')) {
					Storage::disk('public')->makeDirectory('logo');
				}

				if (Storage::disk('public')->exists('logo/' . $logo)) {
					Storage::disk('public')->delete('logo/' . $logo);
				}

				$logoImage = Image::make($image)->resize(186, 46)->stream();
				Storage::disk('public')->put('logo/' . $imagename, $logoImage);
			} else {
				$imagename = $logo;
			}
			
			$storeImageFile = $request->file('store_image');
			$storeImage = Setting::where('name', 'store_image')->value('val');

			if ($storeImageFile) {
				$storeImageName = time() . '_store_image.' . $storeImageFile->getClientOriginalExtension();

				// Check if 'store_image' folder exists, else create it
				if (!Storage::disk('public')->exists('store_image')) {
					Storage::disk('public')->makeDirectory('store_image');
				}

				// Delete old image if it exists
				if (Storage::disk('public')->exists('store_image/' . $storeImage)) {
					Storage::disk('public')->delete('store_image/' . $storeImage);
				}

				// ✅ Save image without resizing
				Storage::disk('public')->putFileAs('store_image', $storeImageFile, $storeImageName);
			} else {
				$storeImageName = $storeImage;
			}


			// Handle Favicon
			$fav = $request->file('favicon');
			$favicon = Setting::where('name', 'favicon')->value('val');
			if ($fav) {
				$fav_imagename = time() . '_favicon.' . $fav->getClientOriginalExtension();

				if (!Storage::disk('public')->exists('favicon')) {
					Storage::disk('public')->makeDirectory('favicon');
				}

				if (Storage::disk('public')->exists('favicon/' . $favicon)) {
					Storage::disk('public')->delete('favicon/' . $favicon);
				}

				$FavImage = Image::make($fav)->resize(64, 64)->stream();
				Storage::disk('public')->put('favicon/' . $fav_imagename, $FavImage);
			} else {
				$fav_imagename = $favicon;
			}

			// Save other settings
			foreach ($data as $key => $val) {
				if (in_array($key, $validSettings)) {
					if ($key == 'logo') $val = $imagename;
					if ($key == 'favicon') $val = $fav_imagename;
					if ($key == 'store_image') $val = $storeImageName;

					Setting::add($key, $val, Setting::getDataType($key));
				}
			}

			return response()->json([
				'success' => true,
				'message' => 'Settings have been saved successfully.'
			]);
		} catch (\Exception $e) {
			return response()->json([
				'success' => false,
				'message' => 'Failed to save settings.',
				'error' => $e->getMessage()
			], 500);
		}
	}
	public function bulk_setting_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:settings,id', // table: settings
		], [
			'ids.required' => 'Please select at least one setting to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more settings do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = Setting::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} setting(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}


}