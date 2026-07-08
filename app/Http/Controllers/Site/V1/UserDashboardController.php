<?php

namespace App\Http\Controllers\Site\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\ProductWishlist;
use App\Http\Resources\AdminOrderListCollection;
class UserDashboardController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search = $request->get('search');
		$sort   = $request->get('sort', 'desc');

		// ✅ Authenticated user ID
		$userId = auth('api')->id();

		// ✅ Orders base query
		$shop_query = Order::where('user_id', $userId);

		// ✅ Search filter
		if (!empty($search)) {
			$shop_query->where(function ($query) use ($search) {
				$query->where('name', 'like', "%{$search}%")
					  ->orWhere('price', 'like', "%{$search}%");
			});
		}

		// ✅ Get stats
		$completedOrders = Order::where('user_id', $userId)
								->where('order_status', 'delivered')
								->count();

		$pendingOrders = Order::where('user_id', $userId)
							  ->where('order_status', 'pending')
							  ->count();

		$wishlistCount = ProductWishlist::where('user_id', $userId)->count();

		// ✅ Return both stats + paginated orders
		return response()->json([
			'stats' => [
				'completed_orders' => $completedOrders,
				'pending_orders'   => $pendingOrders,
				'wishlist'         => $wishlistCount,
			],
			'orders' => new AdminOrderListCollection(
				$shop_query->orderBy('created_at', $sort)->paginate(20)
			)
		]);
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
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
