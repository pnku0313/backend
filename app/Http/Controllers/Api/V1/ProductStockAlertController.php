<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductStockAlertCollection;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductStockAlertController extends Controller
{
    public function index(Request $request)
    {
        $search   = $request->get('search');
        $sortBy   = $request->get('sortBy', 'id');       // default sort column
        $sortDir  = $request->get('sortDir', 'desc');    // default sort direction
        $perPage  = (int) $request->get('perPage', 10);  // default 10 per page

        $query = Product::with([
            'variants' => fn($q) => $q->where('stock', 0),
            'brand:id,brand_name',
            'season:id,name',
            'fabric:id,name',
            'images:id,product_id,image_path',
        ])
        ->where(function ($q) {
            $q->where('stock', 0)
              ->orWhereHas('variants', fn($q) => $q->where('stock', 0));
        });

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%")
                  ->orWhereHas('variants', fn($v) => 
                      $v->where('sku', 'like', "%{$search}%")
                  );
            });
        }

        $products = $query->orderBy($sortBy, $sortDir)
                          ->paginate($perPage);

        return new ProductStockAlertCollection($products);
    }
	
	public function bulk_out_of_stock_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:products,id', // table: products
		], [
			'ids.required' => 'Please select at least one product to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more products do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Only delete products that match the "out of stock" condition
		$count = Product::whereIn('id', $request->ids)
			->where(function ($q) {
				$q->where('stock', 0)
				  ->orWhereHas('variants', fn($v) => $v->where('stock', 0));
			})
			->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} out-of-stock product(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
