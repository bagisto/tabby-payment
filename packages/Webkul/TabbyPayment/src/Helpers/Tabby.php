<?php

namespace Webkul\TabbyPayment\Helpers;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Webkul\Checkout\Facades\Cart;
use Webkul\Product\Contracts\Product;
use Webkul\Product\Helpers\BundleOption;
use Webkul\Product\Helpers\ConfigurableOption;
use Webkul\TabbyPayment\Payment\TabbyPayment;
use Webkul\TabbyPayment\Services\DataPreparationHandler;
use Webkul\TabbyPayment\Services\MockGatewayHandler;

class Tabby
{
    /**
     * Marker Tabby puts on every error envelope.
     */
    public const STATUS_ERROR = 'error';

    /**
     * Payment status required before Tabby will accept a refund.
     *
     * The retrieve endpoint reports statuses in upper case — `CREATED`,
     * `AUTHORIZED`, `CLOSED`, `REJECTED`, `EXPIRED`. Webhook payloads use lower
     * case for the same values, so never compare the two interchangeably.
     */
    public const STATUS_CLOSED = 'CLOSED';

    /**
     * Currency Tabby quotes to three decimals rather than two.
     */
    public const THREE_DECIMAL_CURRENCY = 'KWD';

    public function __construct(
        protected DataPreparationHandler $dataPreparationHandler,
        protected MockGatewayHandler $mockGatewayHandler,
    ) {}

    /**
     * Cache store that outlives the request.
     *
     **/
    public static function cache(): Repository
    {
        $default = config('cache.default');

        if (in_array(config("cache.stores.$default.driver"), ['array', 'null'], true)) {
            return Cache::store('file');
        }

        return Cache::store($default);
    }

    /**
     * Whether the shopper's currency can be sent to Tabby.
     *
     * Delegates so the accepted list has a single definition, on the payment
     * method class, rather than one copy here and one in each Blade widget.
     *
     * @return bool
     */
    public function isCurrencySupported()
    {
        return app(TabbyPayment::class)->isCurrencySupported();
    }

    /**
     * Format an amount the way Tabby's API expects it — a string, with the
     * number of decimals the currency uses.
     *
     * @param  float|string  $amount
     * @return string
     */
    public function formatAmount($amount, ?string $currency = null)
    {
        $currency ??= core()->getCurrentCurrencyCode();

        return number_format(
            (float) $amount,
            $currency === self::THREE_DECIMAL_CURRENCY ? 3 : 2,
            '.',
            ''
        );
    }

    /**
     * Checkout process for tabby gateway
     *
     * @return array
     */
    public function checkoutProcess()
    {
        $cart = Cart::getCart();

        $merchantSuccess = route('shop.tabbypayment.success');

        $merchantCancel = route('shop.tabbypayment.cancel');

        $merchantFailure = route('shop.tabbypayment.failure');

        /**
         * Formatted against the same currency that is declared below, so the
         * decimals in `amount` always match the currency in the payload.
         */
        $currency = core()->getCurrentCurrencyCode();

        $postData = [
            'payment' => [
                'amount' => $this->formatAmount($cart->grand_total, $currency),
                'currency' => $currency,
                'description' => "checkout process to initiate payment of cart $cart->id",
                'buyer' => $this->dataPreparationHandler->prepareCartBuyer(),
                'shipping_address' => $this->dataPreparationHandler->prepareCartShippingAddress(),
                'buyer_history' => $this->dataPreparationHandler->prepareBuyerHistory(),
                'order' => $this->dataPreparationHandler->prepareCartOrder(),
                'order_history' => $this->dataPreparationHandler->prepareBuyerOrderHistory(),
            ],

            'lang' => $this->getLanguageCode(),
            'merchant_code' => $this->getConfigData('merchant_code'),
            'merchant_urls' => [
                'success' => $merchantSuccess,
                'cancel' => $merchantCancel,
                'failure' => $merchantFailure,
            ],
        ];

        /**
         * Simulated after the payload is built, not before, so the whole
         * data-preparation path is still exercised in mock mode.
         */
        if ($this->isMockMode()) {
            return $this->mockGatewayHandler->checkout($postData, $this->getMockRejectionReason());
        }

        $secret = $this->getSecret();

        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.$secret,
        ])->post($this->getRequestUrl().'checkout', $postData);

        return $this->formatResponse($response);
    }

    /**
     * Check the payment staus by using payment id
     *
     * @param  string  $paymentId
     * @return Illuminate\Http\Client\Response
     */
    public function retrievePayment($paymentId)
    {
        if ($this->isMockMode()) {
            return $this->mockGatewayHandler->payment($paymentId);
        }

        $secret = $this->getSecret();

        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.$secret,
        ])->get($this->getRequestUrl().'payments/'.$paymentId);

        return $this->formatResponse($response);
    }

    /**
     * Idempotency key for capturing the payment behind a cart.
     *
     * The browser return and the webhook both capture the same payment, so they
     * have to present the *same* key or Tabby treats them as two captures. This
     * is the single source of that value; never build it inline.
     *
     * @param  int|string  $cartId
     * @return string
     */
    public function captureReference($cartId)
    {
        return 'capture_'.$cartId;
    }

    /**
     * Send capture request to gateway
     *
     * Tabby requires `amount` and `reference_id`, and accepts captures on
     * AUTHORIZED payments only. Capturing the full amount closes the payment.
     *
     * `amount` is passed through as Tabby reported it — re-rounding here would
     * corrupt the three-decimal amounts the API uses for KWD.
     *
     * @param  string  $paymentId
     * @param  string  $amount
     * @param  string  $referenceId
     * @return array
     */
    public function capturePayment($paymentId, $amount, $referenceId)
    {
        $postData = [
            'amount' => (string) $amount,
            'reference_id' => (string) $referenceId,
        ];

        /**
         * Simulated after the body is built, not before, so the payload the
         * package would have put on the wire is the payload the simulator
         * validates — a missing idempotency key has to fail in mock mode too.
         */
        if ($this->isMockMode()) {
            return $this->mockGatewayHandler->capture($paymentId, $postData);
        }

        $secret = $this->getSecret();

        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.$secret,
        ])->post($this->getRequestUrl().'payments/'.$paymentId.'/captures', $postData);

        return $this->formatResponse($response);
    }

    /**
     * Register webhook
     *
     * @return Illuminate\Http\Client\Response
     */
    public function registerWebhook($data)
    {
        if ($this->isMockMode()) {
            return $this->mockGatewayHandler->registerWebhook($data);
        }

        $secret = $this->getSecret();

        $response = Http::withHeaders(
            [
                'Authorization' => 'Bearer '.$secret,
                'X-Merchant-Code' => $this->getConfigData('merchant_code'),
            ]
        )
            ->post($this->getWebhookRequestUrl().'webhooks', $data);

        return $response->json();
    }

    /**
     * Get webhook by id
     *
     * @param  int  $id
     * @return Illuminate\Http\Client\Response
     */
    public function retrieveWebhook($id)
    {
        if ($this->isMockMode()) {
            return $this->mockGatewayHandler->retrieveWebhook($id);
        }

        $secret = $this->getSecret();

        $response = Http::withHeaders(
            [
                'Authorization' => 'Bearer '.$secret,
                'X-Merchant-Code' => $this->getConfigData('merchant_code'),
            ]
        )
            ->get($this->getWebhookRequestUrl().'webhooks/'.$id);

        return $response->json();
    }

    /**
     * Remove webhook by id
     *
     * @param  int  $id
     * @return Illuminate\Http\Client\Response
     */
    public function removeWebhook($id)
    {
        if ($this->isMockMode()) {
            return $this->mockGatewayHandler->removeWebhook($id);
        }

        $secret = $this->getSecret();

        $response = Http::withHeaders(
            [
                'Authorization' => 'Bearer '.$secret,
                'X-Merchant-Code' => $this->getConfigData('merchant_code'),
            ]
        )
            ->delete($this->getWebhookRequestUrl().'webhooks/'.$id);

        return $response->json();
    }

    /**
     * Get all the registered webhook
     *
     * @return Illuminate\Http\Client\Response
     */
    public function webhooks()
    {
        if ($this->isMockMode()) {
            return $this->mockGatewayHandler->webhooks();
        }

        $secret = $this->getSecret();

        $response = Http::withHeaders(
            [
                'Authorization' => 'Bearer '.$secret,
                'X-Merchant-Code' => $this->getConfigData('merchant_code'),
            ]
        )
            ->get($this->getWebhookRequestUrl().'webhooks');

        return $response->json();
    }

    /**
     * Process refund
     *
     * Tabby requires both `amount` and `reference_id`; `reason` is optional.
     * `amount` is declared as a string, so it is formatted rather than sent as
     * a raw float. `reference_id` is the idempotency key — replaying the same
     * value returns the original refund instead of issuing a second one.
     *
     * @param  string  $paymentId
     * @param  float|string  $amount
     * @param  string  $referenceId
     * @param  string|null  $currency  the order's currency, so a KWD refund keeps its third decimal
     * @return array
     */
    public function refund($paymentId, $amount, $referenceId, ?string $currency = null)
    {
        $postData = [
            'amount' => $this->formatAmount($amount, $currency),
            'reference_id' => (string) $referenceId,
            'reason' => 'Refund amount',
        ];

        /**
         * Simulated after the body is built, for the same reason captures are:
         * the amount formatting and the idempotency key are part of what needs
         * testing, and a mock branch placed above them would skip both.
         */
        if ($this->isMockMode()) {
            return $this->mockGatewayHandler->refund($paymentId, $postData);
        }

        $secret = $this->getSecret();

        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.$secret,
        ])->post($this->getRequestUrl().'payments/'.$paymentId.'/refunds', $postData);

        return $this->formatResponse($response);
    }

    /**
     * Whether a normalised Tabby response represents a failure.
     *
     * @param  mixed  $response
     * @return bool
     */
    public function isErrorResponse($response)
    {
        if (! is_array($response)) {
            return true;
        }

        return ($response['status'] ?? null) === self::STATUS_ERROR
            || ! empty($response['error'])
            || ! empty($response['errors']);
    }

    /**
     * Normalize Tabby API responses so callers always receive an array.
     *
     * @return array
     */
    private function formatResponse(Response $response)
    {
        $payload = $response->json();

        if (is_array($payload)) {
            return $payload;
        }

        return [
            'status' => 'error',
            'error' => trans('tabbypayment::app.sales.refunds.create.sendbox-error'),
            'errors' => [
                [
                    'message' => $response->body() ?: trans('tabbypayment::app.sales.refunds.create.sendbox-error'),
                ],
            ],
            'http_status' => $response->status(),
        ];
    }

    /**
     * Get configuration details by field name
     *
     * @param  string  $field
     * @return array
     */
    public function getConfigData($field)
    {
        return core()->getConfigData('sales.payment_methods.tabbypayment.'.$field);
    }

    /**
     * Whether the gateway is being simulated locally instead of called.
     *
     * Mock mode is deliberately ignored while live mode is on, so a production
     * store can never place an order against a payment that was never made.
     *
     * @return bool
     */
    public function isMockMode()
    {
        if ($this->getConfigData('live_mode')) {
            return false;
        }

        return (bool) $this->getConfigData('mock_mode');
    }

    /**
     * Rejection reason the simulated checkout call should report, if any.
     *
     * @return string|null
     */
    private function getMockRejectionReason()
    {
        $reason = $this->getConfigData('mock_rejection_reason');

        if (
            empty($reason)
            || $reason === MockGatewayHandler::REJECTION_NONE
        ) {
            return null;
        }

        return $reason;
    }

    /**
     * Get secret key based on live_mode status
     *
     * @return string
     */
    private function getSecret()
    {
        $secret = $this->getConfigData('test_secret');

        if ($this->getConfigData('live_mode')) {
            $secret = $this->getConfigData('secret');
        }

        return $secret;
    }

    /**
     * Language for the API `lang` field and the on-site messaging widgets.
     *
     * Tabby accepts Arabic or English only, so any other storefront locale has
     * to fall back to English. Resolved from the database-backed current locale
     * rather than `getRequestedLocaleCode()`, which reads the `locale` query
     * parameter and is therefore caller-controlled.
     *
     * @return string
     */
    public function getLanguageCode()
    {
        $code = (string) (core()->getCurrentLocale()->code ?? '');

        return str_starts_with(strtolower($code), 'ar') ? 'ar' : 'en';
    }

    /**
     * Get public key based on live_mode status
     *
     * Public because the shop-side promo and instalment-card widgets need it:
     * Tabby's on-site messaging SDK requires `publicKey` alongside
     * `merchantCode`. It is safe in page source — unlike the secret key.
     *
     * @return string
     */
    public function getPublic()
    {
        $public = $this->getConfigData('test_public');

        if ($this->getConfigData('live_mode')) {
            $public = $this->getConfigData('public');
        }

        return $public;
    }

    /**
     * Price the instalment promo quotes on a product page.
     *
     * Tabby's snippet takes a single figure, so each product type has to be
     * reduced to one: the display price for the types that have one outright,
     * the sum of the default selections for a bundle, and the cheapest option
     * for the types that are a choice between several.
     *
     * Any type not listed here — booking among them — has no single price to
     * quote and returns zero, which the widget treats as nothing to show.
     *
     * @param  Product  $product
     * @return float
     */
    public function getPromoPrice($product)
    {
        return match ($product->type) {
            'simple', 'downloadable', 'virtual' => $product->getTypeInstance()->getProductPrices()['regular']['price'],
            'bundle' => $this->getBundlePrice($product),
            'grouped' => $this->getGroupedPrice($product),
            'configurable' => $this->getConfigurablePrice($product),
            default => 0,
        };
    }

    /**
     * Sum of the first option in every bundle group.
     *
     * @param  Product  $product
     * @return float
     */
    private function getBundlePrice($product)
    {
        $price = 0;

        $options = app(BundleOption::class)->getBundleConfig($product)['options'];

        foreach ($options as $option) {
            $price += $option['products'][0]['price']['regular']['price'];
        }

        return $price;
    }

    /**
     * Cheapest saleable member of a grouped product.
     *
     * @param  Product  $product
     * @return float
     */
    private function getGroupedPrice($product)
    {
        $prices = [];

        foreach ($product->grouped_products()->orderBy('sort_order')->get() as $groupedProduct) {
            if ($groupedProduct->associated_product->getTypeInstance()->isSaleable()) {
                $prices[] = $product->getTypeInstance()->getProductPrices()['final']['price'];
            }
        }

        return empty($prices) ? 0 : min($prices);
    }

    /**
     * Cheapest variant of a configurable product.
     *
     * @param  Product  $product
     * @return float
     */
    private function getConfigurablePrice($product)
    {
        $prices = collect(
            app(ConfigurableOption::class)->getConfigurationConfig($product)['variant_prices']
        )->pluck('regular.price')->toArray();

        return empty($prices) ? 0 : min($prices);
    }

    /**
     * Return request URL of Tabby
     *
     * @return string
     */
    private function getRequestUrl()
    {
        return 'https://api.tabby.ai/api/v2/';
    }

    /**
     * Return request URL for webhooks
     *
     * @return string
     */
    private function getWebhookRequestUrl()
    {
        return 'https://api.tabby.ai/api/v1/';
    }
}
