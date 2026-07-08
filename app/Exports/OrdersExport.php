<?php

namespace App\Exports;

use App\Models\Order;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Collection;

class OrdersExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    public function collection()
    {
        $orders = Order::with(['user', 'details.product', 'details.color', 'details.size'])->get();
        $rows = new Collection();

        foreach ($orders as $order) {
            foreach ($order->details as $d) {
                $rows->push([
                    'order_id'                => $order->id,
					'order_code'                => $order->order_code,
                    'customer_name'           => optional($order->user)->name ?? $order->guest_name ?? 'Guest',
                    'customer_email'          => optional($order->user)->email ?? $order->guest_email ?? '',
                    'customer_phone'          => optional($order->user)->phone ?? $order->guest_phone ?? '',
                    'status'                  => ucfirst($order->order_status),
					'payment_type'                  => ucfirst($order->payment_type),
                    'order_total'             => number_format($order->total_amount, 2),
                    'order_date'              => $order->created_at->format('d-m-Y H:i'),
                    'product_name'            => $d->product->name ?? 'N/A',
                    'color'                   => $d->color->name ?? 'N/A',
                    'size'                    => $d->size->name ?? 'N/A',
                    'qty'                     => $d->quantity,
                    'price'                   => number_format($d->price, 2),
                   /*  'subtotal'                => number_format($order->final_amount, 2), */
                ]);
            }
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            'Order ID',
			'Order Code',
            'Customer Name',
            'Customer Email',
            'Customer Phone',
            'Status',
			'Payment Type',
            'Order Total',
            'Order Date',
            'Product Name',
            'Color',
            'Size',
            'Quantity',
            'Price',
          /*   'Subtotal', */
            
        ];
    }

    public function map($row): array
    {
        return array_values($row);
    }

    // Make the first row (headings) bold
    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]], // first row
        ];
    }
}
