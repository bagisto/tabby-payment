<?php

namespace Webkul\TabbyPayment\Services;

use Illuminate\Support\Str;
use Webkul\TabbyPayment\Helpers\Tabby;

class MockGatewayHandler
{
    /**
     * Cache key prefix for a simulated payment record.
     */
    public const CACHE_PREFIX = 'tabby_mock_payment_';

    /**
     * Cache key holding the webhooks registered against the simulated gateway.
     */
    public const WEBHOOK_CACHE_KEY = 'tabby_mock_webhooks';

    /**
     * How long a simulated payment stays retrievable, in minutes. Long enough
     * to place an order today and refund it from the admin panel next week.
     */
    public const RETENTION_MINUTES = 43200;

    /**
     * Payment statuses, as published in Tabby's PaymentStatus enum. The API
     * reports these in upper case; webhook payloads use lower case.
     */
    public const STATUS_CREATED = 'CREATED';

    public const STATUS_AUTHORIZED = 'AUTHORIZED';

    public const STATUS_CLOSED = 'CLOSED';

    public const STATUS_REJECTED = 'REJECTED';

    public const STATUS_EXPIRED = 'EXPIRED';

    /**
     * Checkout session statuses, as published in Tabby's CheckoutSession enum.
     */
    public const SESSION_CREATED = 'created';

    public const SESSION_REJECTED = 'rejected';

    /**
     * Events Tabby raises a webhook for. `update` and `dispute` are not
     * simulated because the package subscribes to neither.
     */
    public const EVENT_AUTHORIZE = 'authorize';

    public const EVENT_CAPTURE = 'capture';

    public const EVENT_REJECT = 'reject';

    public const EVENT_EXPIRE = 'expire';

    public const EVENT_REFUND = 'refund';

    /**
     * Tabby allows four webhooks per `merchant_code` + secret key pair.
     */
    public const MAX_WEBHOOKS = 4;

    /**
     * Value of the "Mock Rejection Reason" setting that approves the checkout.
     */
    public const REJECTION_NONE = 'none';

    /**
     * Rejection reasons Tabby can report on an unavailable product.
     */
    public const REJECTION_REASONS = [
        'order_amount_too_high',
        'order_amount_too_low',
        'not_available',
    ];

    /**
     * Outcomes the mock hosted page offers.
     *
     * `status`   the status the payment is left in;
     * `webhooks` how many times the resulting event is delivered — 0 stands for
     *            a webhook that is lost or has not arrived yet, 2 for Tabby's
     *            documented "the same event may occasionally be delivered
     *            twice";
     * `return`   the merchant URL the shopper comes back through, or null for
     *            a shopper who never comes back at all.
     */
    public const OUTCOME_APPROVE = 'approve';

    public const OUTCOME_APPROVE_TAB_CLOSED = 'approve-tab-closed';

    public const OUTCOME_APPROVE_NO_WEBHOOK = 'approve-no-webhook';

    public const OUTCOME_APPROVE_DUPLICATE_WEBHOOK = 'approve-duplicate-webhook';

    public const OUTCOME_REJECT = 'reject';

    public const OUTCOME_CANCEL = 'cancel';

    public const OUTCOME_UNAUTHORIZED_RETURN = 'unauthorized-return';

    public const OUTCOMES = [
        self::OUTCOME_APPROVE => [
            'status' => self::STATUS_AUTHORIZED,
            'event' => self::EVENT_AUTHORIZE,
            'webhooks' => 1,
            'return' => 'success',
        ],

        self::OUTCOME_APPROVE_TAB_CLOSED => [
            'status' => self::STATUS_AUTHORIZED,
            'event' => self::EVENT_AUTHORIZE,
            'webhooks' => 1,
            'return' => null,
        ],

        self::OUTCOME_APPROVE_NO_WEBHOOK => [
            'status' => self::STATUS_AUTHORIZED,
            'event' => self::EVENT_AUTHORIZE,
            'webhooks' => 0,
            'return' => 'success',
        ],

        self::OUTCOME_APPROVE_DUPLICATE_WEBHOOK => [
            'status' => self::STATUS_AUTHORIZED,
            'event' => self::EVENT_AUTHORIZE,
            'webhooks' => 2,
            'return' => 'success',
        ],

        self::OUTCOME_REJECT => [
            'status' => self::STATUS_REJECTED,
            'event' => self::EVENT_REJECT,
            'webhooks' => 1,
            'return' => 'failure',
        ],

        self::OUTCOME_CANCEL => [
            'status' => self::STATUS_EXPIRED,
            'event' => self::EVENT_EXPIRE,
            'webhooks' => 1,
            'return' => 'cancel',
        ],

        self::OUTCOME_UNAUTHORIZED_RETURN => [
            'status' => self::STATUS_REJECTED,
            'event' => self::EVENT_REJECT,
            'webhooks' => 0,
            'return' => 'success',
        ],
    ];

    /**
     * Simulated response of `POST /api/v2/checkout`.
     *
     * Mirrors Tabby's CheckoutSession. When a rejection reason is configured
     * the session comes back exactly as a real refusal does: status `rejected`,
     * no available product, and the reason on the installments product.
     *
     * @param  array  $postData  the payload that would have been sent to Tabby
     */
    public function checkout(array $postData, ?string $rejectionReason = null): array
    {
        $isApproved = ! in_array($rejectionReason, self::REJECTION_REASONS, true);

        $payment = $this->buildPayment($postData['payment'] ?? []);

        $session = [
            'id' => (string) Str::uuid(),

            'status' => $isApproved ? self::SESSION_CREATED : self::SESSION_REJECTED,

            'token' => null,

            'payment' => $payment,

            'merchant_urls' => $postData['merchant_urls'] ?? [],

            'configuration' => [
                'available_products' => [
                    'installments' => $isApproved
                        ? [
                            [
                                'web_url' => route('shop.tabbypayment.mock.checkout', [
                                    'payment_id' => $payment['id'],
                                ]),
                                'qr_code' => null,
                            ],
                        ]
                        : [],
                ],

                'products' => [
                    'installments' => [
                        'type' => 'installments',
                        'is_available' => $isApproved,
                        'rejection_reason' => $isApproved ? null : $rejectionReason,
                    ],
                ],
            ],
        ];

        /**
         * A refused session never sends anybody anywhere, so there is nothing
         * worth remembering about it.
         */
        if ($isApproved) {
            $this->store($payment, $session['merchant_urls']);
        }

        return $session;
    }

    /**
     * Simulated response of `GET /api/v2/payments/{id}`.
     */
    public function payment(?string $paymentId): array
    {
        $record = $this->find($paymentId);

        if (! $record) {
            return $this->error('not_found', 'no such payment');
        }

        return $record['payment'];
    }

    /**
     * Simulated response of `POST /api/v2/payments/{id}/captures`.
     *
     * @param  array  $postData  the request body that would have been sent
     */
    public function capture(string $paymentId, array $postData): array
    {
        $record = $this->find($paymentId);

        if (! $record) {
            return $this->error('not_found', 'no such payment');
        }

        if (! $this->hasRequired($postData, ['amount', 'reference_id'])) {
            return $this->badRequest();
        }

        $reference = (string) $postData['reference_id'];

        $existing = $this->findByReference($record['payment']['captures'], $reference);

        if ($existing) {
            return $record['payment'];
        }

        if ($record['payment']['status'] !== self::STATUS_AUTHORIZED) {
            return $this->error('bad_data', 'could not capture not authorized payments');
        }

        $record['payment']['captures'][] = [
            'id' => (string) Str::uuid(),
            'created_at' => now()->toIso8601String(),
            'amount' => $this->amount($postData['amount']),
            'tax_amount' => (string) ($postData['tax_amount'] ?? '0.00'),
            'shipping_amount' => (string) ($postData['shipping_amount'] ?? '0.00'),
            'discount_amount' => (string) ($postData['discount_amount'] ?? '0.00'),
            'items' => $postData['items'] ?? ($record['payment']['order']['items'] ?? []),
            'reference_id' => $reference,
        ];

        if ($this->sumOf($record['payment']['captures']) >= (float) $record['payment']['amount']) {
            $record['payment']['status'] = self::STATUS_CLOSED;

            $record['payment']['closed_at'] = now()->toIso8601String();
        }

        $this->put($record);

        $this->raise($record['payment'], self::EVENT_CAPTURE);

        return $record['payment'];
    }

    /**
     * Simulated response of `POST /api/v2/payments/{id}/refunds`.
     *
     * Tabby refunds CLOSED payments only, and dedupes on `reference_id` the
     * same way captures do.
     *
     * @param  array  $postData  the request body that would have been sent
     */
    public function refund(string $paymentId, array $postData): array
    {
        $record = $this->find($paymentId);

        if (! $record) {
            return $this->error('not_found', 'no such payment');
        }

        if (! $this->hasRequired($postData, ['amount', 'reference_id'])) {
            return $this->badRequest();
        }

        $reference = (string) $postData['reference_id'];

        if ($this->findByReference($record['payment']['refunds'], $reference)) {
            return $record['payment'];
        }

        if ($record['payment']['status'] !== self::STATUS_CLOSED) {
            return $this->error('bad_data', 'can not refund payment that has no captures and not closed');
        }

        $record['payment']['refunds'][] = [
            'id' => (string) Str::uuid(),
            'created_at' => now()->toIso8601String(),
            'amount' => $this->amount($postData['amount']),
            'reason' => $postData['reason'] ?? null,
            'items' => $postData['items'] ?? [],
            'reference_id' => $reference,
        ];

        $this->put($record);

        $this->raise($record['payment'], self::EVENT_REFUND);

        return $record['payment'];
    }

    /**
     * Move a simulated payment into the status the mock hosted page asked for
     * and deliver the webhook Tabby would have raised.
     *
     * @return array|null the stored record, or null if there is no such payment
     */
    public function applyOutcome(?string $paymentId, string $outcome): ?array
    {
        $record = $this->find($paymentId);

        $definition = self::OUTCOMES[$outcome] ?? null;

        if (
            ! $record
            || ! $definition
        ) {
            return null;
        }

        $record['payment']['status'] = $definition['status'];

        $this->put($record);

        if ($definition['webhooks']) {
            $this->raise($record['payment'], $definition['event'], $definition['webhooks']);
        }

        return $record;
    }

    /**
     * The merchant URL Tabby would return the shopper through, with the payment
     * id appended the way Tabby appends it.
     */
    public function returnUrl(array $record, ?string $key): ?string
    {
        if (! $key) {
            return null;
        }

        $url = $record['merchant_urls'][$key] ?? null;

        if (! $url) {
            return null;
        }

        return $url.(str_contains($url, '?') ? '&' : '?').'payment_id='.$record['payment']['id'];
    }

    /**
     * Simulated response of `POST /api/v1/webhooks`.
     *
     * The environment is not taken from the request: Tabby derives it from the
     * secret key, and a simulated gateway is only ever reachable while live
     * mode is off, so every simulated webhook is a test webhook.
     */
    public function registerWebhook(array $data): array
    {
        $webhooks = $this->webhooks();

        if (count($webhooks) >= self::MAX_WEBHOOKS) {
            return $this->badRequest('bad_request');
        }

        if (empty($data['url'])) {
            return $this->badRequest('bad_request');
        }

        $webhook = [
            'id' => (string) Str::uuid(),
            'url' => $data['url'],
            'is_test' => true,
            'header' => $data['header'] ?? null,
        ];

        $webhooks[] = $webhook;

        Tabby::cache()->put(self::WEBHOOK_CACHE_KEY, $webhooks, now()->addMinutes(self::RETENTION_MINUTES));

        return $webhook;
    }

    /**
     * Simulated response of `GET /api/v1/webhooks/{id}`.
     */
    public function retrieveWebhook($id): array
    {
        foreach ($this->webhooks() as $webhook) {
            if ($webhook['id'] === (string) $id) {
                return $webhook;
            }
        }

        return $this->error('not_found', 'no such webhook');
    }

    /**
     * Simulated response of `DELETE /api/v1/webhooks/{id}`.
     */
    public function removeWebhook($id): array
    {
        $webhooks = $this->webhooks();

        $remaining = array_values(array_filter(
            $webhooks,
            fn ($webhook) => $webhook['id'] !== (string) $id
        ));

        if (count($remaining) === count($webhooks)) {
            return $this->error('not_found', 'no such webhook');
        }

        Tabby::cache()->put(self::WEBHOOK_CACHE_KEY, $remaining, now()->addMinutes(self::RETENTION_MINUTES));

        return ['status' => 'ok'];
    }

    /**
     * Simulated response of `GET /api/v1/webhooks`.
     */
    public function webhooks(): array
    {
        $webhooks = Tabby::cache()->get(self::WEBHOOK_CACHE_KEY);

        return is_array($webhooks) ? $webhooks : [];
    }

    /**
     * Look a simulated payment record up by its id.
     */
    public function find(?string $paymentId): ?array
    {
        if (! $paymentId) {
            return null;
        }

        $record = Tabby::cache()->get(self::CACHE_PREFIX.$paymentId);

        return is_array($record) ? $record : null;
    }

    /**
     * Hand the resulting event to the dispatcher.
     *
     * Resolved on demand rather than injected: the dispatcher reads simulated
     * payments back out of this class, and constructor injection in both
     * directions would be a cycle the container cannot build.
     */
    protected function raise(array $payment, string $event, int $times = 1): void
    {
        app(MockWebhookDispatcher::class)->deliver($payment, $event, $times);
    }

    /**
     * Build the payment object Tabby echoes back, from the payload the helper
     * prepared for the checkout call.
     */
    protected function buildPayment(array $payload): array
    {
        return [
            'id' => (string) Str::uuid(),
            'created_at' => now()->toIso8601String(),
            'expires_at' => now()->addMinutes(self::RETENTION_MINUTES)->toIso8601String(),
            'closed_at' => null,
            'status' => self::STATUS_CREATED,
            'is_test' => true,
            'amount' => $this->amount($payload['amount'] ?? 0),
            'currency' => $payload['currency'] ?? core()->getCurrentCurrencyCode(),
            'description' => $payload['description'] ?? null,
            'buyer' => $payload['buyer'] ?? null,
            'shipping_address' => $payload['shipping_address'] ?? null,
            'order' => $payload['order'] ?? null,
            'buyer_history' => $payload['buyer_history'] ?? null,
            'order_history' => $payload['order_history'] ?? [],
            'captures' => [],
            'refunds' => [],
            'meta' => null,
        ];
    }

    /**
     * Remember a simulated payment along with the merchant URLs it must return
     * the shopper through.
     */
    protected function store(array $payment, array $merchantUrls): void
    {
        $this->put([
            'payment' => $payment,
            'merchant_urls' => $merchantUrls,
        ]);
    }

    /**
     * Persist a record under its payment id.
     */
    protected function put(array $record): void
    {
        Tabby::cache()->put(
            self::CACHE_PREFIX.$record['payment']['id'],
            $record,
            now()->addMinutes(self::RETENTION_MINUTES)
        );
    }

    /**
     * Whether every field Tabby marks as required is present and not blank.
     */
    protected function hasRequired(array $postData, array $fields): bool
    {
        foreach ($fields as $field) {
            if (
                ! array_key_exists($field, $postData)
                || $postData[$field] === null
                || $postData[$field] === ''
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * The capture or refund carrying an idempotency key, if it was already
     * accepted.
     */
    protected function findByReference(array $entries, string $reference): ?array
    {
        if ($reference === '') {
            return null;
        }

        foreach ($entries as $entry) {
            if ((string) ($entry['reference_id'] ?? '') === $reference) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * Tabby's error envelope: a status, a machine-readable type and a single
     * message string. There is no `errors` array anywhere in the specification.
     */
    protected function error(string $errorType, string $error): array
    {
        return [
            'status' => 'error',
            'errorType' => $errorType,
            'error' => $error,
        ];
    }

    /**
     * Tabby's generic 400, used where the specification publishes the status
     * code but not the wording.
     */
    protected function badRequest(string $error = 'could not decode request'): array
    {
        return $this->error('bad_data', $error);
    }

    /**
     * Total of the amounts in a captures or refunds list.
     */
    protected function sumOf(array $entries): float
    {
        return array_sum(array_map(fn ($entry) => (float) ($entry['amount'] ?? 0), $entries));
    }

    /**
     * Amounts are strings in Tabby's API, with two decimals for AED and SAR and
     * three for KWD.
     *
     * A string is echoed back untouched, exactly as Tabby stores what it was
     * sent — reformatting here would paper over a caller that sends a raw float
     * or the wrong number of decimals.
     */
    protected function amount($amount): string
    {
        if (is_string($amount)) {
            return $amount;
        }

        return number_format((float) $amount, 2, '.', '');
    }
}
