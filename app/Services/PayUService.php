<?php

namespace App\Services;

use App\Models\Order;

class PayUService
{
    protected string $key;
    protected string $salt;
    protected string $baseUrl;

    public function __construct()
    {
        $this->key     = config('services.payu.key') ?? '';
        $this->salt    = config('services.payu.salt') ?? '';
        $this->baseUrl = rtrim(config('services.payu.base_url') ?? 'https://test.payu.in', '/');
    }

    /**
     * Build the HTML form payload to POST to PayU.
     *
     * @param Order $order
     * @param \App\Models\User|null $user
     * @param string|null $guestToken
     * @return array
     */
    public function generatePaymentRequest(Order $order, $user = null, ?string $guestToken = null): array
    {
        $txnid = 'TXN_' . $order->order_code . '_' . time();

        $amount      = number_format((float)$order->final_amount, 2, '.', '');
        $productinfo = 'Order ' . $order->order_code;

        $firstname = $user?->name ?? $order->guest_name ?? 'Customer';
        $email     = $user?->email ?? $order->guest_email ?? 'customer@example.com';
        $phone     = $user?->phone ?? $order->guest_phone ?? '';

        // Return endpoints
        $surl = route('payu.success');
        $furl = route('payu.failure');

        // Extra fields
        $udf1 = $order->id;
        $udf2 = $order->order_code;
        $udf3 = $guestToken ?? $order->guest_token ?? '';

        $udf4 = $udf5 = $udf6 = $udf7 = $udf8 = $udf9 = $udf10 = '';

        // Hash string as per PayU requirements
        $hashString = implode('|', [
            $this->key, $txnid, $amount, $productinfo, $firstname, $email,
            $udf1, $udf2, $udf3, $udf4, $udf5, $udf6, $udf7, $udf8, $udf9, $udf10, $this->salt
        ]);

        $hash = strtolower(hash('sha512', $hashString));

        return [
            'action' => $this->baseUrl . '/_payment',
            'fields' => [
                'key'         => $this->key,
                'txnid'       => $txnid,
                'amount'      => $amount,
                'productinfo' => $productinfo,
                'firstname'   => $firstname,
                'email'       => $email,
                'phone'       => $phone,
                'surl'        => $surl,
                'furl'        => $furl,
                'hash'        => $hash,

                'udf1' => $udf1,       // order_id
                'udf2' => $udf2,       // order_code
                'udf3' => $udf3,       // guest_token (if guest)
                'udf4' => $udf4,
                'udf5' => $udf5,
                'udf6' => $udf6,
                'udf7' => $udf7,
                'udf8' => $udf8,
                'udf9' => $udf9,
                'udf10'=> $udf10,
            ],
        ];
    }
}
