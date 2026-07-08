<?php

namespace App\Exports;

use App\Models\Order;
use App\Models\OrderDetail;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Collection;

class ReportExport implements FromCollection, WithHeadings, WithMapping
{
    protected $startDate;
    protected $endDate;
    protected $filter;

    public function __construct($startDate = null, $endDate = null, $filter = null)
    {
        $this->startDate = $startDate;
        $this->endDate   = $endDate;
        $this->filter    = $filter;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        $query = Order::with(['user', 'details.product']);

        if ($this->startDate && $this->endDate) {
            $query->whereBetween('created_at', [$this->startDate, $this->endDate]);
        }

        // Extra filters
        if ($this->filter) {
            switch ($this->filter) {
                case 'pending_orders':
                    $query->where('order_status', 'pending');
                    break;
                case 'unfulfilled_orders':
                    $query->where('order_status', 'cancelled');
                    break;
                case 'paid_orders':
                    $query->where('payment_status', 'paid');
                    break;
                case 'unpaid_orders':
                    $query->where('payment_status', 'unpaid');
                    break;
                case 'high_value_orders':
                    $query->where('total_amount', '>', 1000);
                    break;
                case 'low_value_orders':
                    $query->where('total_amount', '<', 100);
                    break;
            }
        }

        return $query->get();
    }

    /**
     * Map data for each row
     */
    public function map($order): array
    {
        $nameOrGuest = $order->user ? $order->user->name : $order->guest_name;
        $emailOrPhone = $order->user ? $order->user->email : $order->guest_email ?? $order->guest_phone;

        $products = $order->details->map(function ($item) {
            return $item->product->name . ' ×' . $item->quantity;
        })->implode(', ');

        return [
            $order->id,
            $order->order_code,
            $nameOrGuest,
            $emailOrPhone,
            ucfirst($order->order_status),
            ucfirst($order->payment_status),
            $order->total_amount,
            $order->discount_amount,
            $order->final_amount,
            $order->shipping_charge,
            strtoupper($order->payment_type),
            $order->created_at->format('Y-m-d'),
            $products,
        ];
    }

    /**
     * Column headings
     */
    public function headings(): array
    {
        return [
            'Order ID',
            'Order Code',
            'Name / Guest',
            'Email / Phone',
            'Order Status',
            'Payment Status',
            'Total Amount',
            'Discount Amount',
            'Final Amount',
            'Shipping Charge',
            'Payment Type',
            'Order Date',
            'Products',
        ];
    }
}
