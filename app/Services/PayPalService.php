<?php

namespace App\Services;

use PayPalCheckoutSdk\Orders\OrdersCreateRequest;
use PayPalCheckoutSdk\Core\PayPalHttpClient;
use PayPalCheckoutSdk\Core\SandboxEnvironment;
use PayPalCheckoutSdk\Core\ProductionEnvironment;

class PayPalService
{
    protected $client;

    public function __construct()
    {
        $clientId     = config('paypal.client_id');
        $clientSecret = config('paypal.secret');
        $mode         = config('paypal.mode', 'sandbox'); // sandbox or live

        $environment = $mode === 'sandbox'
            ? new SandboxEnvironment($clientId, $clientSecret)
            : new ProductionEnvironment($clientId, $clientSecret);

        $this->client = new PayPalHttpClient($environment);
    }

    public function generatePaymentRequest($order, $user)
    {
        $request = new OrdersCreateRequest();
        $request->prefer('return=representation');

        $request->body = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $order->order_code,
                'amount' => [
                    'currency_code' => 'USD', // change as per project
                    'value' => (string) $order->final_amount,
                ],
            ]],
            'application_context' => [
                'brand_name'          => config('app.name'),
                'landing_page'        => 'LOGIN',
                'user_action'         => 'PAY_NOW',
                'return_url'          => route('paypal.success', ['order_id' => $order->id]),
                'cancel_url'          => route('paypal.cancel', ['order_id' => $order->id]),
            ]
        ];

        $response = $this->client->execute($request);

        $approvalUrl = collect($response->result->links)
            ->firstWhere('rel', 'approve')->href ?? null;

        return [
            'approval_url' => $approvalUrl,
            'paypal_order_id' => $response->result->id,
        ];
    }
}
