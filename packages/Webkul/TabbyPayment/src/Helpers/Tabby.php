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
     * Payment status required before a refund; retrieve reports upper case, webhooks lower case.
     */
    public const STATUS_CLOSED = 'CLOSED';

    /**
     * Currency Tabby quotes to three decimals rather than two.
     */
    public const THREE_DECIMAL_CURRENCY = 'KWD';

    /**
     * Create a new Tabby helper instance.
     */
    public function __construct(
        protected DataPreparationHandler $dataPreparationHandler,
        protected MockGatewayHandler $mockGatewayHandler,
    ) {}

    /**
     * Cache store that outlives the request.
     */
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
     * Delegates to the payment method class so the accepted list has a single definition.
     *
     * @return bool
     */
    public function isCurrencySupported()
    {
        return app(TabbyPayment::class)->isCurrencySupported();
    }

    /**
     * Format an amount as a string with the currency's decimals (three for KWD, else two).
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
     * Create a checkout session for the current cart in the cart's own currency.
     * A Buy Now cart's token is carried on every merchant URL.
     *
     * @return array
     */
    public function checkoutProcess()
    {
        $cart = Cart::getCart();

        $returnQuery = $cart->is_buy_now ? ['buy_now' => Cart::buyNowToken($cart->id)] : [];

        $merchantSuccess = route('shop.tabbypayment.success', $returnQuery);

        $merchantCancel = route('shop.tabbypayment.cancel', $returnQuery);

        $merchantFailure = route('shop.tabbypayment.failure', $returnQuery);

        $currency = $cart->cart_currency_code;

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
     * Retrieve a payment by its id.
     *
     * @param  string  $paymentId
     * @return array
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
     * Idempotency reference_id for capturing a cart's payment.
     * The browser return and the webhook must send the same key, so build it only here.
     *
     * @param  int|string  $cartId
     * @return string
     */
    public function captureReference($cartId)
    {
        return 'capture_'.$cartId;
    }

    /**
     * Send a capture request for an AUTHORIZED payment to the gateway.
     * The amount is passed through unrounded so KWD keeps its three decimals.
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
     * Register a webhook.
     *
     * @return array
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
     * Get a webhook by id.
     *
     * @param  int  $id
     * @return array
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
     * Remove a webhook by id.
     *
     * @param  int  $id
     * @return array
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
     * Get all registered webhooks.
     *
     * @return array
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
     * Process a refund with the amount formatted as a string.
     * The reference_id is the idempotency key, so replaying it returns the original refund.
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
     * Get configuration details by field name.
     *
     * @param  string  $field
     * @return array
     */
    public function getConfigData($field)
    {
        return core()->getConfigData('sales.payment_methods.tabbypayment.'.$field);
    }

    /**
     * Whether the gateway is simulated locally instead of called.
     * Mock mode is ignored while live mode is on, so production never uses a fake payment.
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
     * Get the secret key based on live_mode status.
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
     * Language for the API `lang` field and widgets; Arabic or English only, defaulting to English.
     * Uses the current locale, not the caller-controlled `locale` query parameter.
     *
     * @return string
     */
    public function getLanguageCode()
    {
        $code = (string) (core()->getCurrentLocale()->code ?? '');

        return str_starts_with(strtolower($code), 'ar') ? 'ar' : 'en';
    }

    /**
     * Get the public key based on live_mode status.
     * Public because the on-site messaging widgets need it; unlike the secret it is safe in page source.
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
     * Reduce a product to the single price the instalment promo quotes.
     * Unlisted types, such as booking, return zero and the widget shows nothing.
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
     * Return the request URL of Tabby.
     *
     * @return string
     */
    private function getRequestUrl()
    {
        return 'https://api.tabby.ai/api/v2/';
    }

    /**
     * Return the request URL for webhooks.
     *
     * @return string
     */
    private function getWebhookRequestUrl()
    {
        return 'https://api.tabby.ai/api/v1/';
    }
}
