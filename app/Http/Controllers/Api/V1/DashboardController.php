<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\OrderDetail;
use App\Models\User;
use Illuminate\Http\Request;
use DB;

class DashboardController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // ------- Summary Cards -------
        //$totalRevenue = Order::where('order_status', 'delivered')->sum('final_amount');
		$totalRevenue = Order::sum('final_amount');
        $totalOrders = Order::count();
        $totalProducts = Product::count();
        $activeCustomers = User::where('status', 1)->count();

        // ------- Growth (this month vs last month) -------
        $lastMonthRevenue = Order::whereMonth('created_at', now()->subMonth())->sum('total_amount');
        $growthRevenue = $lastMonthRevenue > 0 ? (($totalRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100 : 0;

        $lastMonthOrders = Order::whereMonth('created_at', now()->subMonth())->count();
        $growthOrders = $lastMonthOrders > 0 ? (($totalOrders - $lastMonthOrders) / $lastMonthOrders) * 100 : 0;

        $lastMonthProducts = Product::whereMonth('created_at', now()->subMonth())->count();
        $growthProducts = $lastMonthProducts > 0 ? (($totalProducts - $lastMonthProducts) / $lastMonthProducts) * 100 : 0;

        $lastMonthCustomers = User::whereMonth('created_at', now()->subMonth())->count();
        $growthCustomers = $lastMonthCustomers > 0 ? (($activeCustomers - $lastMonthCustomers) / $lastMonthCustomers) * 100 : 0;

        // ------- Order Status Breakdown -------
        $orderStatus = [
            'pending'    => Order::where('order_status', 'pending')->count(),
            'processing' => Order::where('order_status', 'processing')->count(),
            'shipped'    => Order::where('order_status', 'shipped')->count(),
            'delivered'  => Order::where('order_status', 'delivered')->count(),
            'returned'   => Order::where('order_status', 'cancelled')->count(),
        ];

        // ------- Top Products (with Product + Color + Size) -------
        $topProducts = OrderDetail::with(['product:id,name', 'color:id,name', 'size:id,name'])
            ->select(
                'product_id',
                'color_id',
                'size_id',
                DB::raw('SUM(quantity) as total_sales'),
                DB::raw('SUM(price) as revenue')
            )
            ->groupBy('product_id', 'color_id', 'size_id')
            ->orderByDesc('total_sales')
            ->take(5)
            ->get()
            ->map(function ($item) {
                return [
                    'product_id'   => $item->product_id,
                    'product_name' => $item->product?->name,
                    'color'        => $item->color?->name,
                    'size'         => $item->size?->name,
                    'sales'        => $item->total_sales,
                    'revenue'      => $item->revenue,
                ];
            });

        // ------- Final Response -------
        return response()->json([
            'total_revenue'   => $totalRevenue,
            'total_orders'    => $totalOrders,
            'products'        => $totalProducts,
            'active_customers'=> $activeCustomers,
            'growth' => [
                'revenue'   => round($growthRevenue, 2),
                'orders'    => round($growthOrders, 2),
                'products'  => round($growthProducts, 2),
                'customers' => round($growthCustomers, 2),
            ],
            'order_status' => $orderStatus,
            'top_products' => $topProducts,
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
