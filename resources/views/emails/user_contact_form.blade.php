<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - #{{ $order->order_code }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background-color: #f5f5f5; padding: 20px; line-height: 1.6; }
        .email-container { max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); }
        .header { background-color: #e53e3e; color: white; padding: 20px; text-align: left; }
        .header h1 { font-size: 24px; font-weight: normal; }
        .content { padding: 30px; background-color: #f8f9fa; }
        .order-info { margin-bottom: 20px; color: #666; }
        .order-link { color: #e53e3e; text-decoration: underline; }
        .order-date { color: #e53e3e; font-weight: bold; }
        .order-table { width: 100%; border-collapse: collapse; margin: 20px 0; background-color: white; border: 1px solid #ddd; }
        .order-table th, .order-table td { padding: 12px; text-align: left; border: 1px solid #ddd; }
        .order-table th { background-color: #f8f9fa; font-weight: bold; color: #333; }
        .product-details { font-size: 14px; color: #666; }
        .product-name { font-weight: bold; color: #333; margin-bottom: 5px; }
        .total-row { font-weight: bold; background-color: #f8f9fa; }
        .addresses-section { display: flex; gap: 20px; margin-top: 30px; }
        .address-block { flex: 1; background-color: white; padding: 20px; border: 1px solid #ddd; border-radius: 4px; }
        .address-title { color: #e53e3e; font-weight: bold; font-size: 16px; margin-bottom: 15px; }
        .address-content { color: #666; line-height: 1.5; }
        .contact-link { color: #007bff; text-decoration: underline; }
        @media screen and (max-width: 600px) { .addresses-section { flex-direction: column; gap: 15px; } }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="header">
            <h1>Order Confirmation: #{{ $order->order_code }}</h1>
        </div>
        
        <div class="content">
            <div class="order-info">
               Hi {{ $order->user->name ?? $order->guest_name ?? 'Customer' }}, Thanks for your order!
            </div>
            
            <div class="order-info">
                <a href="{{ url('/orders/'.$order->id) }}" class="order-link">[Order #{{ $order->order_code }}]</a> 
                <span class="order-date">({{ $order->created_at->format('F d, Y') }})</span>
            </div>
            
            <table class="order-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Qty</th>
                        <th>Price</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->details as $item)
                        @php
                            $product = $item->product;
                            $imageUrl = $product->image ? asset('storage/'.$product->image) : asset('order_image/placeholder.png');
                            $totalPrice = $item->sub_total + $item->tax;
                        @endphp
                        <tr>
                            <td>
                                <div class="product-name">{{ $product->name ?? 'Product' }}</div>
                                <div class="product-details">Colour: {{ $item->color->name ?? '-' }}</div>
                                <div class="product-details">Size: {{ $item->size->name ?? '-' }}</div>
                            </td>
                            <td>{{ $item->quantity }}</td>
                            <td>{!! config('app.CURRENCY_CODE') !!}{{ number_format($totalPrice,2) }}</td>
                        </tr>
                    @endforeach

                    <tr>
                        <td><strong>Subtotal:</strong></td>
                        <td></td>
                        <td>{!! config('app.CURRENCY_CODE') !!}{{ number_format($order->total_amount,2) }}</td>
                    </tr>
                    <tr>
                        <td><strong>Discount:</strong></td>
                        <td></td>
                        <td>- {!! config('app.CURRENCY_CODE') !!}{{ number_format($order->discount_amount,2) }}</td>
                    </tr>
                    <tr>
                        <td><strong>Shipping:</strong></td>
                        <td></td>
                        <td>{{ $order->shipping_charge ?? 'Free' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Payment method:</strong></td>
                        <td></td>
                        <td>{{ ucfirst($order->payment_type) }}</td>
                    </tr>
                    <tr class="total-row">
                        <td><strong>Total:</strong></td>
                        <td></td>
                        <td><strong>{!! config('app.CURRENCY_CODE') !!}{{ number_format($order->final_amount,2) }}</strong></td>
                    </tr>
                </tbody>
            </table>
            
           <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:30px;">
  <tr>
   <td width="50%" valign="top" style="background-color:#ffffff; border:1px solid #ddd; border-radius:4px; padding:20px; font-family:Arial, sans-serif; font-size:14px; line-height:1.5; color:#666;">
  <div style="color:#e53e3e; font-weight:bold; font-size:16px; margin-bottom:15px;">Billing address</div>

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

    <!-- Spacer between boxes -->
    <td width="20" style="font-size:0; line-height:0;">&nbsp;</td>

    <!-- Shipping Address -->
    <td width="50%" valign="top" style="background-color:#ffffff; border:1px solid #ddd; border-radius:4px; padding:20px; font-family:Arial, sans-serif; font-size:14px; line-height:1.5; color:#666;">
      <div style="color:#e53e3e; font-weight:bold; font-size:16px; margin-bottom:15px;">Shipping address</div>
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
