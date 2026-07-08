<?php

namespace App\Http\Controllers\Site\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\User;
use App\Models\OrderDetail;
use App\Models\UserAddress;
use App\Models\ProductVariant;
use App\Services\PayUService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Mail\OrderStatusUpdatedMail;
use App\Notifications\OrderStatusDatabaseNotification;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use App\Http\Resources\AdminOrderListCollection;
use App\Http\Resources\AdminOrderDetailCollection;

class PlacedOrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search = $request->get('search');
		$sort   = $request->get('sort', 'desc');

		$userId = auth('api')->id(); // authenticated user id

		$shop_query = Order::where('user_id', $userId);

		if (!empty($search)) {
			$shop_query->where(function ($query) use ($search) {
				$query->where('name', 'like', "%{$search}%")
					  ->orWhere('price', 'like', "%{$search}%");
			});
		}

		return new AdminOrderListCollection(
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
