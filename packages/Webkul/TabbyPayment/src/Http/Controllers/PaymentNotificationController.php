<?php

namespace Webkul\TabbyPayment\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Webkul\Checkout\Contracts\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\TabbyPayment\Helpers\Tabby;
use Webkul\TabbyPayment\Repositories\TabbyWebhookRepository;
use Webkul\TabbyPayment\Services\OrderManager;

class PaymentNotificationController extends Controller
{
    /**
     * Cache key prefix for the once-per-payment capture lock.
     */
    const CAPTURE_LOCK = 'tabby_capture_';

    /**
     * The notification this endpoint acts on.
     *
     * Webhook payloads report statuses in **lower case**; the API reports the
     * same values in upper case. The two are never interchangeable.
     */
    const EVENT_AUTHORIZED = 'authorized';

    /**
     * Statuses the API reports for a payment that has been paid for.
     */
    const AUTHORIZED = 'AUTHORIZED';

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
            \Log::warning('Tabby webhook: rejected a request that did not present the registered token', [
                'ip' => request()->ip(),
            ]);

            return response()->json([
                'status' => 'unauthorized',
            ], 401);
        }

        return $this->notify(request()->all());
    }

    /**
     * Whether the request carries the token this store registered with Tabby.
     *
     * Tabby signs deliveries with a header the merchant chooses at registration
     * and nothing else — there is no signature scheme to verify.
     *
     * @return bool
     */
    protected function isFromTabby()
    {
        $registered = $this->tabbyWebhookRepository->get()
            ->filter(fn ($webhook) => ! empty($webhook->header_title) && ! empty($webhook->header_value));

        if ($registered->isEmpty()) {
            \Log::warning('Tabby webhook: no registered token to check against. Re-generate the webhook from the admin panel to turn authentication on.');

            return true;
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
     * Handle a notification from the gateway.
     *
     * Takes the decoded payload rather than reading the request, so the
     * handling is separate from the transport that delivered it — which is what
     * lets the simulated gateway deliver a notification in mock mode without an
     * HTTP round trip.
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
            \Log::error('Tabby webhook: the notification carried no payment id');

            return $this->acknowledge();
        }

        $payment = $this->confirmPaidFor($paymentId);

        if (! $payment) {
            return $this->acknowledge();
        }

        $cartId = $payment['order']['reference_id'] ?? null;

        $cart = $this->findCart($cartId, $paymentId);

        if (! $cart) {
            return $this->acknowledge();
        }

        $status = $payment['status'];

        if ($status === self::AUTHORIZED) {
            if (! $this->capture($paymentId, $payment['amount'], $cartId)) {
                return $this->acknowledge();
            }

            $status = self::CLOSED;
        }

        $cart->tabby_payment_txn = $paymentId;

        $cart->tabby_payment = true;

        $cart->save();

        $this->placeOrder($cart, $paymentId, $status);

        return $this->acknowledge();
    }

    /**
     * Ask Tabby about the payment the notification names, and hand it back only
     * if Tabby itself reports it as paid for.
     *
     * The notification is never trusted on its own — whatever reached this
     * endpoint is confirmed against the API before any money is taken.
     *
     * @param  string  $paymentId
     * @return array|null
     */
    protected function confirmPaidFor($paymentId)
    {
        $payment = $this->tabbyHelper->retrievePayment($paymentId);

        if ($this->tabbyHelper->isErrorResponse($payment)) {
            \Log::error('Tabby webhook: the payment could not be confirmed with Tabby', [
                'payment_id' => $paymentId,
                'response' => $payment,
            ]);

            return null;
        }

        $status = $payment['status'] ?? null;

        if (! in_array($status, [self::AUTHORIZED, self::CLOSED], true)) {
            \Log::warning('Tabby webhook: ignored, Tabby does not report this payment as paid for', [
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
     * @return Cart|null
     */
    protected function findCart($cartId, $paymentId)
    {
        $cart = $cartId ? $this->cartRepository->find($cartId) : null;

        if (! $cart) {
            \Log::error('Tabby webhook: no cart for the reference Tabby reported', [
                'payment_id' => $paymentId,
                'cart_id' => $cartId,
            ]);

            return null;
        }

        return $cart;
    }

    /**
     * Take the money for an authorised payment, once and only once.
     *
     * The lock is claimed before the call and released only if it fails, so a
     * retried delivery cannot capture a second time. `reference_id` makes the
     * capture idempotent on Tabby's side as well.
     *
     * @param  string  $paymentId
     * @param  mixed  $amount
     * @param  int|string  $cartId
     * @return bool whether the payment is now captured
     */
    protected function capture($paymentId, $amount, $cartId)
    {
        $lock = self::CAPTURE_LOCK.$paymentId;

        if (! Tabby::cache()->add($lock, 1, now()->addDay())) {
            \Log::info('Tabby webhook: duplicate authorisation ignored', ['payment_id' => $paymentId]);

            return false;
        }

        $capture = $this->tabbyHelper->capturePayment(
            $paymentId,
            $amount,
            $this->tabbyHelper->captureReference($cartId)
        );

        if ($this->tabbyHelper->isErrorResponse($capture)) {
            Tabby::cache()->forget($lock);

            \Log::error('Tabby capture failed on webhook', [
                'payment_id' => $paymentId,
                'cart_id' => $cartId,
                'response' => $capture,
            ]);

            return false;
        }

        \Log::info('Capture confirmed', ['payment_id' => $paymentId]);

        return true;
    }

    /**
     * Place the order for a payment that has been captured.
     *
     * The shopper may never come back — Tabby lists closing the tab on their
     * page as a required test case, and the payment is captured either way.
     * Placing the order here is what stops that from leaving a charged customer
     * with nothing. If the browser already got back, this hands over the order
     * it placed rather than making a second one.
     *
     * @param  Cart  $cart
     * @param  string  $paymentId
     * @param  string  $status
     * @return void
     */
    protected function placeOrder($cart, $paymentId, $status)
    {
        if ($this->orderManager->place($cart, $paymentId, $status)) {
            return;
        }

        \Log::error('Tabby webhook: the payment is captured but no order could be placed', [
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
