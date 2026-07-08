<?php

namespace App\Http\Controllers\Site\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class PayuWebhookController extends Controller
{
    protected $salt;

    public function __construct()
    {
        $this->salt = env('PAYU_SALT'); // from .env
    }

    /**
     * Success Callback from PayU
     */
    public function success(Request $request)
    {
        if (!$this->isHashValid($request)) {
            return response()->json(['error' => 'Invalid hash'], 400);
        }

        $orderId = $request->udf1 ?? null;
        if ($orderId && ($order = Order::find($orderId))) {
            $order->update([
                'payment_status' => 'paid',
                'transaction_id' => $request->mihpayid ?? $request->txnid ?? null,
                'order_status'   => 'processing',
            ]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Failure Callback from PayU
     */
    public function failure(Request $request)
    {
        if (!$this->isHashValid($request)) {
            return response()->json(['error' => 'Invalid hash'], 400);
        }

        $orderId = $request->udf1 ?? null;
        if ($orderId && ($order = Order::find($orderId))) {
            $order->update([
                'payment_status' => 'failed',
                'transaction_id' => $request->mihpayid ?? $request->txnid ?? null,
                'order_status'   => 'pending',
            ]);
        }

        return response()->json(['success' => false]);
    }

    /**
     * Validate PayU hash
     */
    private function isHashValid(Request $request): bool
    {
        $posted_hash = $request->hash;
        $status      = $request->status;

        // Build the hash sequence PayU expects (reverse order with salt at start)
        $hashSeq = $this->salt
            . '|' . $status
            . '|' . $request->udf10
            . '|' . $request->udf9
            . '|' . $request->udf8
            . '|' . $request->udf7
            . '|' . $request->udf6
            . '|' . $request->udf5
            . '|' . $request->udf4
            . '|' . $request->udf3
            . '|' . $request->udf2
            . '|' . $request->udf1
            . '|' . $request->email
            . '|' . $request->firstname
            . '|' . $request->productinfo
            . '|' . $request->amount
            . '|' . $request->txnid
            . '|' . $request->key;

        $calculated_hash = strtolower(hash('sha512', $hashSeq));

        return $calculated_hash === $posted_hash;
    }
}
