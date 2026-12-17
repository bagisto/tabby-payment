<?php

namespace Webkul\TabbyPayment\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Webkul\Checkout\Contracts\Cart as CartContract;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\TabbyPayment\Helpers\Tabby;
use Webkul\TabbyPayment\Repositories\TabbyWebhookRepository;
use Webkul\TabbyPayment\Services\CaptureManager;
use Webkul\TabbyPayment\Services\OrderManager;

class PaymentNotificationController extends Controller
{
    /**
     * The notification status this endpoint acts on; webhooks report it in lower case, unlike the API.
     */
    const EVENT_AUTHORIZED = 'authorized';

    /**
     * Payment status the API reports once the shopper has authorised the payment.
     */
    const AUTHORIZED = 'AUTHORIZED';

    /**
     * Payment status the API reports once the payment is captured.
     */
    const CLOSED = 'CLOSED';

    /**
     * Create a controller instance.
     *
     * @return void
     */
    public function __construct(
        protected Tabby $tabbyHelper,
        protected CartRepository $cartRepository,
        protected TabbyWebhookRepository $tabbyWebhookRepository,
        protected OrderManager $orderManager,
        protected CaptureManager $captureManager,
    ) {}

    /**
     * Production notification
     *
     * @return JsonResponse
     */
    public function productionNotification()
    {
        return $this->receive();
    }

    /**
     * Sandbox notification
     *
     * @return JsonResponse
     */
    public function sandboxNotification()
    {
        return $this->receive();
    }

    /**
     * Check the caller before handing the payload on.
     *
     * @return JsonResponse
     */
    protected function receive()
    {
        if (! $this->isFromTabby()) {
            Log::warning('Tabby webhook: rejected a request that did not present the registered token', [
                'ip' => request()->ip(),
            ]);

            return response()->json([
                'status' => 'unauthorized',
            ], 401);
        }

        return $this->notify(request()->all());
    }

    /**
     * Whether the request carries the header token this store registered with Tabby; with none registered, nothing passes.
     *
     * @return bool
     */
    protected function isFromTabby()
    {
        $registered = $this->tabbyWebhookRepository->get()
            ->filter(fn ($webhook) => ! empty($webhook->header_title) && ! empty($webhook->header_value));

        if ($registered->isEmpty()) {
            Log::warning('Tabby webhook: no registered token to check against. Re-generate the webhook from the admin panel to accept notifications.');

            return false;
        }

        foreach ($registered as $webhook) {
            $presented = (string) request()->header($webhook->header_title);

            if (
                $presented !== ''
                && hash_equals((string) $webhook->header_value, $presented)
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Handle a decoded notification payload, so the simulated gateway can deliver one without an HTTP round trip.
     *
     * @param  array  $gatewayResponse
     * @return JsonResponse
     */
    public function notify($gatewayResponse)
    {
        if (($gatewayResponse['status'] ?? null) !== self::EVENT_AUTHORIZED) {
            return $this->acknowledge();
        }

        $paymentId = $gatewayResponse['id'] ?? null;

        if (! $paymentId) {
            Log::error('Tabby webhook: the notification carried no payment id');

            return $this->acknowledge();
        }

        $payment = $this->confirmPaidFor($paymentId);

        if (! $payment) {
            return $this->acknowledge();
        }

        $cartId = $payment['order']['reference_id'] ?? null;

        $cart = $this->findCart($cartId, $paymentId);

        if (
            ! $cart
            || $this->orderManager->existingOrder($cart)
        ) {
            return $this->acknowledge();
        }

        if (! $this->cartSettledBy($cart, $payment)) {
            Log::error('Tabby webhook: the payment does not settle its cart, it was not captured', [
                'payment_id' => $paymentId,
                'cart_id' => $cartId,
            ]);

            return $this->acknowledge();
        }

        $status = $payment['status'];

        if ($status === self::AUTHORIZED) {
            if (! $this->captureManager->capture($paymentId, $cartId)) {
                return $this->acknowledge();
            }

            $status = self::CLOSED;
        }

        $cart->tabby_payment_txn = $paymentId;

        $cart->tabby_payment = true;

        $cart->save();

        $this->placeOrder($cart, $paymentId, $status, $payment);

        return $this->acknowledge();
    }

    /**
     * Confirm the payment the notification names with Tabby's API, handing it back only when Tabby reports it as paid for.
     *
     * @param  string  $paymentId
     * @return array|null
     */
    protected function confirmPaidFor($paymentId)
    {
        $payment = $this->tabbyHelper->retrievePayment($paymentId);

        if ($this->tabbyHelper->isErrorResponse($payment)) {
            Log::error('Tabby webhook: the payment could not be confirmed with Tabby', [
                'payment_id' => $paymentId,
                'response' => $payment,
            ]);

            return null;
        }

        $status = $payment['status'] ?? null;

        if (! in_array($status, [self::AUTHORIZED, self::CLOSED], true)) {
            Log::warning('Tabby webhook: ignored, Tabby does not report this payment as paid for', [
                'payment_id' => $paymentId,
                'status' => $status,
            ]);

            return null;
        }

        return $payment;
    }

    /**
     * The cart the payment was raised against.
     *
     * @param  int|string|null  $cartId
     * @param  string  $paymentId
     * @return CartContract|null
     */
    protected function findCart($cartId, $paymentId)
    {
        $cart = $cartId ? $this->cartRepository->find($cartId) : null;

        if (! $cart) {
            Log::error('Tabby webhook: no cart for the reference Tabby reported', [
                'payment_id' => $paymentId,
                'cart_id' => $cartId,
            ]);

            return null;
        }

        return $cart;
    }

    /**
     * Whether the cart can still be ordered and the payment settles it, checked on freshly collected totals.
     *
     * @param  CartContract  $cart
     * @param  array  $payment
     */
    protected function cartSettledBy($cart, $payment): bool
    {
        if (! $this->orderManager->isOrderable($cart)) {
            return false;
        }

        $cart = $this->orderManager->prepareCart($cart);

        return $cart
            && ! Cart::hasError()
            && $this->orderManager->paymentSettlesCart($payment, $cart);
    }

    /**
     * Place the order for a captured payment, so a shopper who never returns is not left charged with no order.
     *
     * @param  CartContract  $cart
     * @param  string  $paymentId
     * @param  string  $status
     * @param  array  $payment
     * @return void
     */
    protected function placeOrder($cart, $paymentId, $status, $payment)
    {
        if ($this->orderManager->place($cart, $paymentId, $status, $payment)) {
            return;
        }

        Log::error('Tabby webhook: the payment is captured but no order could be placed', [
            'payment_id' => $paymentId,
            'cart_id' => $cart->id,
        ]);
    }

    /**
     * Tabby retries on any non-200, so every handled path answers 200.
     *
     * @return JsonResponse
     */
    private function acknowledge()
    {
        return response()->json([
            'status' => 'Webhook response received!',
        ], 200);
    }
}
