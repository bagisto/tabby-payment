<?php

namespace Webkul\TabbyPayment\Services;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Log;
use Webkul\TabbyPayment\Helpers\Tabby;

class CaptureManager
{
    /**
     * Cache key prefix for the per-payment capture lock.
     */
    public const CAPTURE_LOCK = 'tabby_capture_';

    /**
     * Seconds the capture lock is held at most.
     */
    public const LOCK_SECONDS = 30;

    /**
     * Seconds a waiter blocks for the capture lock.
     */
    public const WAIT_SECONDS = 10;

    /**
     * Statuses the API reports for a payment.
     */
    public const AUTHORIZED = 'AUTHORIZED';

    /**
     * Payment status Tabby reports once the payment is captured.
     */
    public const CLOSED = 'CLOSED';

    /**
     * Create a manager instance.
     *
     * @return void
     */
    public function __construct(protected Tabby $tabbyHelper) {}

    /**
     * Capture the payment unless it is already captured, re-reading the status inside the lock so a second caller sends nothing.
     *
     * @param  string  $paymentId
     * @param  int|string  $cartId
     * @return bool whether the payment is now captured
     */
    public function capture($paymentId, $cartId): bool
    {
        try {
            return Tabby::cache()
                ->lock(self::CAPTURE_LOCK.$paymentId, self::LOCK_SECONDS)
                ->block(self::WAIT_SECONDS, fn () => $this->captureOnce($paymentId, $cartId));
        } catch (LockTimeoutException) {
            Log::warning('Tabby capture: timed out waiting for the capture lock', ['payment_id' => $paymentId]);

            return false;
        }
    }

    /**
     * Read the current status and capture only an authorised payment.
     *
     * @param  string  $paymentId
     * @param  int|string  $cartId
     */
    protected function captureOnce($paymentId, $cartId): bool
    {
        $payment = $this->tabbyHelper->retrievePayment($paymentId);

        if ($this->tabbyHelper->isErrorResponse($payment)) {
            Log::error('Tabby capture: the payment could not be read', [
                'payment_id' => $paymentId,
                'response' => $payment,
            ]);

            return false;
        }

        $status = $payment['status'] ?? null;

        if ($status === self::CLOSED) {
            return true;
        }

        if ($status !== self::AUTHORIZED) {
            return false;
        }

        $capture = $this->tabbyHelper->capturePayment(
            $paymentId,
            $payment['amount'],
            $this->tabbyHelper->captureReference($cartId)
        );

        if ($this->tabbyHelper->isErrorResponse($capture)) {
            Log::error('Tabby capture failed', [
                'payment_id' => $paymentId,
                'cart_id' => $cartId,
                'response' => $capture,
            ]);

            return false;
        }

        return true;
    }
}
