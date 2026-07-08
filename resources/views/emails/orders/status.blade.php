@component('mail::message')
# Hello {{ $order->user->name ?? 'Customer' }},

Your order **#{{ $order->id }}** status has been updated.

**Current Status:** {{ $status }}

@component('mail::button', ['url' => url('/orders/'.$order->id)])
View Order
@endcomponent

Thanks for shopping with us!  
{{ config('app.name') }}
@endcomponent
