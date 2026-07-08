<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TopProductCollection;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use Carbon\Carbon;
use App\Exports\ReportExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;

class ReportController extends Controller{
 
	public function index(Request $request){
    $filter = $request->get('filter', 'last_30_days');
    $from   = $request->get('from');
    $to     = $request->get('to');
	 $export = $request->get('export', false);

    // Base query
    $ordersQuery = Order::with('user', 'details.product');

    // Date filter handling
    switch ($filter) {
        case 'today':
            $startDate = Carbon::today();
            $endDate   = Carbon::now();
            break;
        case 'last_7_days':
            $startDate = Carbon::now()->subDays(7);
            $endDate   = Carbon::now();
            break;
        case 'last_30_days':
            $startDate = Carbon::now()->subDays(30);
            $endDate   = Carbon::now();
            break;
        case 'custom':
            $startDate = Carbon::parse($from);
            $endDate   = Carbon::parse($to);
            break;
        default:
            $startDate = Order::min('created_at') ?? Carbon::now();
            $endDate   = Carbon::now();
    }

    // Apply date filter
    $ordersQuery->whereBetween('created_at', [$startDate, $endDate]);

    // Extra filters from dropdown
    switch ($filter) {
        case 'pending_orders':
            $ordersQuery->where('order_status', 'pending');
            break;
		case 'unfulfilled_orders':
		$ordersQuery->where('order_status', 'cancelled');
		break;
        case 'paid_orders':
            $ordersQuery->where('payment_status', 'paid');
            break;
        case 'unpaid_orders':
            $ordersQuery->where('payment_status', 'unpaid');
            break;
        case 'high_value_orders':
            $ordersQuery->where('total_amount', '>', 1000);
            break;
        case 'low_value_orders':
            $ordersQuery->where('total_amount', '<', 100);
            break;
    }
	        if ($export) {
            return Excel::download(new ReportExport($startDate, $endDate, $filter), 'orders_report.xlsx');
        }

    // Final orders
    $orders = $ordersQuery->get();

    // Stats
    $totalRevenue  = $orders->sum('total_amount');
    $totalOrders   = $orders->count();
    $avgOrderValue = $totalOrders > 0 ? round($totalRevenue / $totalOrders, 2) : 0;

    // Top products
    $topProducts = OrderDetail::with('product')
        ->selectRaw('product_id, SUM(quantity) as total_qty, SUM(price * quantity) as total_sales')
        ->whereBetween('created_at', [$startDate, $endDate])
        ->groupBy('product_id')
        ->orderByDesc('total_qty')
        ->take(5)
        ->get();

    /**
     * 🔹 Customer Segments
     */
    // New customers: first order falls in this period
    $newCustomersCount = User::whereHas('orders', function ($q) use ($startDate, $endDate) {
            $q->whereBetween('created_at', [$startDate, $endDate]);
        })
        ->whereDoesntHave('orders', function ($q) use ($startDate) {
            $q->where('created_at', '<', $startDate);
        })
        ->count();

    // Returning customers: have an order before AND in this range
    $returningCustomersCount = User::whereHas('orders', function ($q) use ($startDate, $endDate) {
            $q->whereBetween('created_at', [$startDate, $endDate]);
        })
        ->whereHas('orders', function ($q) use ($startDate) {
            $q->where('created_at', '<', $startDate);
        })
        ->count();

    // VIP customers (active in this period)
    $vipCustomersCount = User::where('status', 1)
        ->whereHas('orders', function ($q) use ($startDate, $endDate) {
            $q->whereBetween('created_at', [$startDate, $endDate]);
        })
        ->count();

    // Total customers in this period
    $totalCustomers = $newCustomersCount + $returningCustomersCount;

    return response()->json([
        'filters' => [
			'from' => $startDate ? Carbon::parse($startDate)->toDateString() : null,
			'to'   => $endDate ? Carbon::parse($endDate)->toDateString() : null,
		],
        'stats' => [
            'total_revenue'   => round($totalRevenue, 2),
            'total_orders'    => (int) $totalOrders,
            'new_customers'   => $totalCustomers > 0 ? round(($newCustomersCount / $totalCustomers) * 100, 2) : 0,
            'avg_order_value' => round($avgOrderValue, 2),
        ],
        'top_products' => new TopProductCollection($topProducts),
        'customer_segments' => [
            'new_customers' => [
                'count' => $newCustomersCount,
                'percentage' => $totalCustomers > 0 ? round(($newCustomersCount / $totalCustomers) * 100, 2) : 0,
            ],
            'returning_customers' => [
                'count' => $returningCustomersCount,
                'percentage' => $totalCustomers > 0 ? round(($returningCustomersCount / $totalCustomers) * 100, 2) : 0,
            ],
            'vip_customers' => [
                'count' => $vipCustomersCount,
                'percentage' => $totalCustomers > 0 ? round(($vipCustomersCount / $totalCustomers) * 100, 2) : 0,
            ],
        ],
    ]);
}


}
