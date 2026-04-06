<?php

namespace Webkul\TabbyPayment\Payment;

use Illuminate\Support\Facades\Storage;

class TabbyPayment extends Tabby
{
    /**
     * Payment method code
     *
     * @var string
     */
    protected $code = 'tabbypayment';

    public function __construct(
    ) {}

    /**
     * Return payment redirect url
     *
     * @return string
     */
    public function getRedirectUrl()
    {
        return route('shop.tabbypayment.redirect');
    }

    /**
     * Checks if payment method is available
     *
     * @return array
     */
    public function isAvailable()
    {
        if (core()->getCurrentCurrencyCode() !== 'AED') {
            return false;
        }

        return $this->getConfigData('active');
    }

    public function getImage()
    {
        $url = $this->getConfigData('image');

        return $url
        ? Storage::url($url)
        : Storage::url('tabby-payment/tabby-payment.png');
    }
}
