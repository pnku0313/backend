<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Order Confirmation - #{{ $order->order_code }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
        }
        table { border-collapse: collapse; width: 100%; }
        td, th { padding: 8px; text-align: left; }
        .container {
            max-width: 600px;
            margin: 20px auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .header {
            background-color: #e74c3c;
            color: #ffffff;
            padding: 20px;
            font-size: 24px;
            font-weight: bold;
        }
        .content { padding: 20px; color: #333333; line-height: 1.6; }
        .order-details-table { width: 100%; margin-top: 20px; border: 1px solid #dddddd; }
        .order-details-table th { background-color: #f2f2f2; border-bottom:1px solid #ddd; border-right:1px solid #ddd; font-weight:bold; }
        .order-details-table td { border-bottom:1px solid #ddd; border-right:1px solid #ddd; }
        .order-details-table tr:last-child td { border-bottom:none; }
        .order-details-table td:last-child, .order-details-table th:last-child { border-right:none; }
        .address-section { margin-top: 30px; display:flex; justify-content:space-between; }
        .address-block { width:48%; vertical-align: top; }
        .address-block h3 { color: #e74c3c; font-size: 18px; margin-bottom: 10px; }
        .address-block p { margin:0; padding:0; }
        .link { color: #e74c3c; text-decoration:none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            New Order: #{{ $order->order_code }}
        </div>
        <div class="content">
            <p>You've received the following order from 
			{{ $order->user->name ?? $order->guest_name ?? 'Customer' }}:</p>
            <p><a href="{{ url('/orders/'.$order->id) }}" class="link">[Order #{{ $order->order_code }}]</a> ({{ $order->order_date->format('F d, Y') }})</p>

            <table class="order-details-table">
                <thead>
                    <tr>
                        <th style="width: 60%;">Product</th>
                        <th style="width: 20%;">Quantity</th>
                        <th style="width: 20%;">Price</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->details as $item)
                        @php
                            $product = $item->product;
                            $totalPrice = $item->sub_total + $item->tax;
                        @endphp
                        <tr>
                            <td>
                                {{ $product->name ?? 'Product' }}<br>
                                Colour: {{ $item->color->name ?? '-' }}<br>
                                Size: {{ $item->size->name ?? '-' }}
                            </td>
                            <td>{{ $item->quantity }}</td>
                            <td>{!! config('app.CURRENCY_CODE') !!}{{ number_format($totalPrice,2) }}</td>
                        </tr>
                    @endforeach

                    <tr>
                        <td>Subtotal:</td>
                        <td></td>
                        <td>{!! config('app.CURRENCY_CODE') !!}{{ number_format($order->total_amount,2) }}</td>
                    </tr>
                    <tr>
                        <td>Shipping:</td>
                        <td></td>
                        <td>{{ $order->shipping_charge ?? 'Free shipping' }}</td>
                    </tr>
                    <tr>
                        <td>Payment method:</td>
                        <td></td>
                        <td>{{ ucfirst($order->payment_type) }}</td>
                    </tr>
                    <tr>
                        <td><strong>Total:</strong></td>
                        <td></td>
                        <td><strong>{!! config('app.CURRENCY_CODE') !!}{{ number_format($order->final_amount,2) }}</strong></td>
                    </tr>
                </tbody>
            </table>

            <table class="address-section">
                <tr>
                    <td class="address-block">
                        <h3>Billing address</h3>
                        
  @if($order->address)
    {{ $order->address->street }},
    @if($order->address->apartment_suite) {{ $order->address->apartment_suite }}, @endif
    {{ $order->address->zipcode }}<br>
    {{ $order->address->city->name ?? '' }}<br>
    {{ $order->address->state->name ?? '' }}<br>
    <a href="tel:{{ $order->address->phone }}" style="color:#007BFF; text-decoration:none;">{{ $order->address->phone }}</a><br>
    <a href="mailto:{{ $order->address->email }}" style="color:#007BFF; text-decoration:none;">{{ $order->address->email }}</a>

@elseif($order->guest_billing_address)
    {{ $order->guest_billing_address }}<br>
    {{ $order->guest_name }}<br>
    <a href="mailto:{{ $order->guest_email }}" style="color:#007BFF; text-decoration:none;">{{ $order->guest_email }}</a><br>
    <a href="tel:{{ $order->guest_phone }}" style="color:#007BFF; text-decoration:none;">{{ $order->guest_phone }}</a>

@else
    N/A
@endif

                    </td>
                    <td class="address-block">
                        <h3>Shipping address</h3>
                        @if($order->address)
							{{ $order->address->street }},
							@if($order->address->apartment_suite) {{ $order->address->apartment_suite }}, @endif
							{{ $order->address->zipcode }}<br>
							{{ $order->address->city->name ?? '' }}<br>
							{{ $order->address->state->name ?? '' }}

						  @elseif($order->guest_shipping_address)
							{{ $order->guest_shipping_address }}<br>
							{{ $order->guest_name }}<br>
							<a href="mailto:{{ $order->guest_email }}" style="color:#007BFF; text-decoration:none;">{{ $order->guest_email }}</a><br>
							<a href="tel:{{ $order->guest_phone }}" style="color:#007BFF; text-decoration:none;">{{ $order->guest_phone }}</a>

						@else
							N/A
						  @endif
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
