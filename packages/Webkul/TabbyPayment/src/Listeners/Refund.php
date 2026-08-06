<?php

namespace Webkul\TabbyPayment\Listeners;

use Illuminate\Support\Facades\Log;
use Webkul\TabbyPayment\Helpers\Tabby;
use Webkul\TabbyPayment\Services\OrderManager;

class Refund
{
    /**
     * Create a listener instance.
     *
     * @return void
     */
    public function __construct(
        protected Tabby $tabbyHelper,
        protected OrderManager $orderManager,
    ) {}

    /**
     * Refund the payment at Tabby once Bagisto has recorded the refund.
     *
     * @param  \Webkul\Sales\Contracts\Refund  $refund
     * @return void
     */
    public function afterCreated($refund)
    {
        $order = $refund->order;

        if ($order->payment?->method !== 'tabbypayment') {
            return;
        }

        $paymentId = $this->orderManager->paymentIdOf($order);

        if (! $paymentId) {
            Log::error('Tabby refund skipped, payment id missing', [
                'order_id' => $order->id,
                'refund_id' => $refund->id,
            ]);

            return;
        }

        try {

            $payment = $this->tabbyHelper->retrievePayment($paymentId);

            if ($this->tabbyHelper->isErrorResponse($payment)) {
                Log::error('Tabby refund skipped, the payment could not be retrieved', [
                    'order_id' => $order->id,
                    'refund_id' => $refund->id,
                    'payment_id' => $paymentId,
                    'response' => $payment,
                ]);

                return;
            }

            $status = $payment['status'] ?? null;

            if ($status !== Tabby::STATUS_CLOSED) {

                Log::error('Tabby refund skipped, payment is not CLOSED', [
                    'order_id' => $order->id,
                    'refund_id' => $refund->id,
                    'payment_id' => $paymentId,
                    'status' => $status,
                    'hint' => $status === 'AUTHORIZED'
                        ? 'The payment was never captured. Capture it, or close it in the Tabby dashboard to return the full amount.'
                        : 'Only a CLOSED (captured) payment can be refunded.',
                ]);

                return;
            }

            $response = $this->tabbyHelper->refund(
                $paymentId,
                $refund->grand_total,
                'refund_'.$refund->id,
                $order->order_currency_code
            );
        } catch (\Exception $e) {
            report($e);

            return;
        }

        if ($this->tabbyHelper->isErrorResponse($response)) {
            Log::error('Tabby refund was rejected by the gateway', [
                'order_id' => $order->id,
                'refund_id' => $refund->id,
                'payment_id' => $paymentId,
                'response' => $response,
            ]);
        }
    }
}
