<?php

namespace Webkul\TabbyPayment\Helpers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Checkout\Facades\Cart;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\TabbyPayment\Services\DataPreparationHandler;

class Tabby
{
    public function __construct(
        protected Cart $cart,
        protected DataPreparationHandler $dataPreparationHandler,
    ) {
    }

    /**
     * Checkout process for tabby gateway
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkoutProcess()
    {
        $cart = Cart::getCart();

        $items = $cart->all_items;

        $orderInformation['reference_id'] = (string) $cart->id;

        foreach ($items as $key => $item) {
            $itemDetail[$key]['title'] = $item->name;

            $itemDetail[$key]['quantity'] = $item->quantity;

            $itemDetail[$key]['unit_price'] = number_format((float) $item->price, 2, '.', '');

            $orderInformation['items'] = $itemDetail;
        }

        $address = $cart->shipping_address;

        $merchantSuccess = route('shop.tabbypayment.success');

        $merchantCancel = route('shop.tabbypayment.cancel');

        $merchantFailure = route('shop.tabbypayment.failure');

        $postData = [
            'payment' => [
                'amount'           => number_format((float) $cart->grand_total, 2, '.', ''),
                'currency'         => core()->getCurrentCurrencyCode(),
                'description'      => "checkout process to initiate payment of cart $cart->id",
                'buyer'            => $this->dataPreparationHandler->prepareCartBuyer(),
                'shipping_address' => $this->dataPreparationHandler->prepareCartShippingAddress(),
                'buyer_history'    => $this->dataPreparationHandler->prepareBuyerHistory(),
                'order'            => $this->dataPreparationHandler->prepareCartOrder(),
                'order_history'    =>  $this->dataPreparationHandler->prepareBuyerOrderHistory(),
            ],

            'lang'          => core()->getCurrentLocale()->code,
            'merchant_code' => $this->getConfigData('merchant_code'),
            'merchant_urls' => [
                'success' => $merchantSuccess,
                'cancel'  => $merchantCancel,
                'failure' => $merchantFailure,
            ],
        ];

        $public = $this->getPublic();
     
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $public,
        ])->post($this->getRequestUrl() . 'checkout', $postData);

        if ($response->body()) {
            return $response->json();
        } else {
            return response()->json(['error' => 'API request failed'], $response->status());
        }
    }

    /**
     * Check the payment staus by using payment id
     *
     * @param  string  $paymentId
     * @return Illuminate\Http\Client\Response
     */
    public function retrievePayment($paymentId)
    {
        $secret = $this->getSecret();

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $secret,
        ])->get($this->getRequestUrl() . 'payments/' . $paymentId);

        if ($response->body()) {
            return $response->json();
        } else {
            return response()->json(['error' => 'API request failed'], $response->status());
        }
    }

    /**
     * Send capture request to gateway
     *
     * @param  string  $paymentId
     * @return void
     */
    public function capturePayment($paymentId, $amount, $id=null)
    {
        $secret = $this->getSecret();

        $postData = ['amount' => $amount , 'reference_id' => $id];
    
        $response = Http::withHeaders(['Authorization' => 'Bearer ' . $secret])
            ->post($this->getRequestUrl() . 'payments/' . $paymentId . '/captures', $postData);

    }

    /**
     * Register webhook
     *
     * @return Illuminate\Http\Client\Response
     */
    public function registerWebhook($data)
    {
        $secret = $this->getSecret();
        
        $response = Http::withHeaders(
            [
                'Authorization'      => 'Bearer ' .$secret,
                'X-Merchant-Code'    => $this->getConfigData('merchant_code'),
            ]
        )
        ->post($this->getWebhookRequestUrl() . 'webhooks', $data);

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
        $secret = $this->getSecret();

        $response = Http::withHeaders(
            [
                'Authorization'      => 'Bearer ' . $secret,
                'X-Merchant-Code'    => $this->getConfigData('merchant_code'),
            ]
        )
            ->get($this->getWebhookRequestUrl() . 'webhooks/' . $id);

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
        $secret = $this->getSecret();

        $response = Http::withHeaders(
            [
                'Authorization'      => 'Bearer ' . $secret,
                'X-Merchant-Code'    => $this->getConfigData('merchant_code'),
            ]
        )
            ->delete($this->getWebhookRequestUrl() . 'webhooks/' . $id);

        return $response->json();
    }

    /**
     * Get all the registered webhook
     *
     * @return Illuminate\Http\Client\Response
     */
    public function webhooks()
    {
        $secret = $this->getSecret();

        $response = Http::withHeaders(
            [
                'Authorization'      => 'Bearer ' . $secret,
                'X-Merchant-Code'    => $this->getConfigData('merchant_code'),
            ]
        )
            ->get($this->getWebhookRequestUrl() . 'webhooks');

        return $response->json();
    }

    /**
     * Update existing webhook
     *
     * @return Illuminate\Http\Client\Response
     */
    public function updateWebhook($data)
    {
        $secret = $this->getSecret();

        $response = Http::withHeaders(
            [
                'Authorization'      => 'Bearer ' . $secret,
                'X-Merchant-Code'    => $this->getConfigData('merchant_code'),
            ]
        )
            ->put($this->getWebhookRequestUrl() . 'webhooks/' . $id, $data);

        return $response;
    }

    /**
     * Process refund
     *
     * @return Illuminate\Http\Client\Response
     */
    public function refund($paymentId, $amount)
    {
        $secret = $this->getSecret();

        $postData = [
            'amount' => $amount,
            'reason' => 'Refund amount',
        ];

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $secret,
        ])->post($this->getRequestUrl() . 'payments/' . $paymentId . '/refunds', $postData);

        if ($response->body()) {
            return $response->json();
        } else {
            return response()->json(['error' => 'API request failed'], $response->status());
        }
    }

    /**
     * Get configuration details by field name
     *
     * @param  string  $field
     * @return array
     */
    public function getConfigData($field)
    {
        return core()->getConfigData('sales.payment_methods.tabbypayment.' . $field);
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
     * Get public key based on live_mode status
     *
     * @return string
     */
    private function getPublic()
    {
        $public = $this->getConfigData('test_public');

        if ($this->getConfigData('live_mode')) {
            $public = $this->getConfigData('public');
        }

        return $public;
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

