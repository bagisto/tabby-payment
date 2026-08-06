<?php

namespace Webkul\TabbyPayment\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Webkul\TabbyPayment\Http\Controllers\PaymentNotificationController;

class MockWebhookDispatcher
{
    /**
     * Call the notification controller directly. Exercises the whole handler
     * without an HTTP round trip, which is the only mode that works under a
     * single-worker `php artisan serve`. Routing, middleware and request
     * headers are not exercised.
     */
    public const MODE_INLINE = 'inline';

    /**
     * POST to the registered URL for real. Exercises routing and middleware as
     * well, and needs a server that can answer a second request while the first
     * is still open (php-fpm, or `PHP_CLI_SERVER_WORKERS` above 1).
     */
    public const MODE_HTTP = 'http';

    /**
     * Deliver nothing, leaving the browser return as the only path — which is
     * how the package behaved before webhooks were simulated at all.
     */
    public const MODE_OFF = 'off';

    /**
     * Tabby gives a webhook one minute to answer.
     */
    public const TIMEOUT_SECONDS = 60;

    /**
     * Deliveries waiting for the one in flight to finish.
     */
    protected static array $pending = [];

    /**
     * Whether a delivery is currently in flight.
     */
    protected static bool $delivering = false;

    /**
     * Create a dispatcher instance.
     *
     * @return void
     */
    public function __construct(
        protected MockGatewayHandler $mockGatewayHandler,
    ) {}

    /**
     * Deliver the notification for an event, `$times` over.
     *
     * @param  array  $payment  the simulated payment the event happened to
     */
    public function deliver(array $payment, string $event, int $times = 1): void
    {
        for ($i = 0; $i < $times; $i++) {
            self::$pending[] = ['payment' => $payment, 'event' => $event];
        }

        if (self::$delivering) {
            return;
        }

        self::$delivering = true;

        try {
            while (self::$pending) {
                $delivery = array_shift(self::$pending);

                $this->send($delivery['payment'], $delivery['event']);
            }
        } finally {
            self::$delivering = false;

            self::$pending = [];
        }
    }

    /**
     * Send one notification to every registered webhook.
     */
    protected function send(array $payment, string $event): void
    {
        $mode = $this->mode();

        if ($mode === self::MODE_OFF) {
            Log::info('Tabby mock: webhook delivery is switched off', [
                'event' => $event,
                'payment_id' => $payment['id'] ?? null,
            ]);

            return;
        }

        $webhooks = $this->mockGatewayHandler->webhooks();

        if (! $webhooks) {
            Log::warning('Tabby mock: no webhook is registered, so nothing was notified. Register one from Admin -> Tabby -> Webhooks.', [
                'event' => $event,
                'payment_id' => $payment['id'] ?? null,
            ]);

            return;
        }

        $payload = $this->payload($payment, $event);

        foreach ($webhooks as $webhook) {
            $mode === self::MODE_HTTP
                ? $this->sendOverHttp($webhook, $payload, $event)
                : $this->sendInline($webhook, $payload, $event);
        }
    }

    /**
     * Hand the payload straight to the controller Tabby would have reached.
     */
    protected function sendInline(array $webhook, array $payload, string $event): void
    {
        try {
            $response = app(PaymentNotificationController::class)->notify($payload);

            $this->report($webhook, $payload, $event, $response->getStatusCode());
        } catch (\Throwable $e) {
            report($e);

            Log::error('Tabby mock: the notification handler threw, so Tabby would have retried this delivery', [
                'event' => $event,
                'payment_id' => $payload['id'] ?? null,
                'exception' => $e->getMessage(),
            ]);
        }
    }

    /**
     * POST the payload the way Tabby posts it, signing header included.
     */
    protected function sendOverHttp(array $webhook, array $payload, string $event): void
    {
        $headers = [];

        if (! empty($webhook['header']['title'])) {
            $headers[$webhook['header']['title']] = $webhook['header']['value'] ?? '';
        }

        try {
            $response = Http::withHeaders($headers)
                ->timeout(self::TIMEOUT_SECONDS)
                ->post($webhook['url'], $payload);

            $this->report($webhook, $payload, $event, $response->status());
        } catch (\Throwable $e) {
            report($e);

            Log::error('Tabby mock: the notification could not be delivered, so Tabby would have retried it', [
                'event' => $event,
                'url' => $webhook['url'] ?? null,
                'payment_id' => $payload['id'] ?? null,
                'exception' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Record the outcome, and say what Tabby would do about it.
     *
     * Anything other than a 200 is retried up to four more times at growing
     * intervals, so a handler that answers 500 is not a silent failure in
     * production — it is the same delivery arriving five times.
     */
    protected function report(array $webhook, array $payload, string $event, int $status): void
    {
        $context = [
            'event' => $event,
            'status' => $payload['status'] ?? null,
            'payment_id' => $payload['id'] ?? null,
            'reference_id' => $payload['order']['reference_id'] ?? null,
            'url' => $webhook['url'] ?? null,
            'response' => $status,
        ];

        if ($status === 200) {
            Log::info('Tabby mock: webhook delivered', $context);

            return;
        }

        Log::error('Tabby mock: webhook was not acknowledged with 200, Tabby would resend it up to 4 more times', $context);
    }

    /**
     * The body Tabby POSTs.
     *
     * Deliberately narrower than the API's payment object — a notification
     * carries the reference id and nothing else of the order, so a handler that
     * reads more than this from a webhook is a handler that breaks in
     * production.
     */
    protected function payload(array $payment, string $event): array
    {
        $status = $this->statusFor($payment, $event);

        return [
            'id' => $payment['id'] ?? null,
            'created_at' => $payment['created_at'] ?? null,
            'expires_at' => $payment['expires_at'] ?? null,
            'closed_at' => $payment['closed_at'] ?? null,
            'status' => $status,
            'is_test' => true,
            'is_expired' => $status === 'expired',
            'amount' => $payment['amount'] ?? null,
            'currency' => $payment['currency'] ?? null,
            'order' => [
                'reference_id' => $payment['order']['reference_id'] ?? null,
            ],
            'captures' => $payment['captures'] ?? [],
            'refunds' => $payment['refunds'] ?? [],
            'meta' => $payment['meta'] ?? null,
            'token' => null,
        ];
    }

    /**
     * The status a notification reports, in Tabby's lower case.
     *
     * A notification carries the payment as it stood when the event happened,
     * not as it stands when it is delivered — so an authorization that reaches
     * the store late still says `authorized`, even though the payment has since
     * been captured and closed. For captures and refunds the payment itself is
     * the answer: a full capture closes it, a partial one leaves it authorized.
     */
    protected function statusFor(array $payment, string $event): string
    {
        return match ($event) {
            MockGatewayHandler::EVENT_AUTHORIZE => 'authorized',
            MockGatewayHandler::EVENT_REJECT => 'rejected',
            MockGatewayHandler::EVENT_EXPIRE => 'expired',
            default => strtolower((string) ($payment['status'] ?? '')),
        };
    }

    /**
     * How deliveries should be made, defaulting to the mode that works
     * everywhere.
     */
    protected function mode(): string
    {
        $mode = core()->getConfigData('sales.payment_methods.tabbypayment.mock_webhook_delivery');

        return in_array($mode, [self::MODE_INLINE, self::MODE_HTTP, self::MODE_OFF], true)
            ? $mode
            : self::MODE_INLINE;
    }
}
