<?php

namespace Webkul\TabbyPayment\Payment;

use Illuminate\Support\Facades\Storage;
use Webkul\Payment\Payment\Payment;

class TabbyPayment extends Payment
{
    /**
     * Currencies Tabby's checkout API accepts.
     * BHD and QAR are not in the API enum, so a session created with them would be rejected.
     *
     * @var string[]
     */
    public const SUPPORTED_CURRENCIES = ['AED', 'SAR', 'KWD'];

    /**
     * Payment method code.
     *
     * @var string
     */
    protected $code = 'tabbypayment';

    /**
     * Return payment redirect url.
     *
     * @return string
     */
    public function getRedirectUrl()
    {
        return route('shop.tabbypayment.redirect');
    }

    /**
     * Currencies this store offers Tabby in.
     * The `accepted_currencies` list is intersected with the supported ones, so a typo is never offered.
     *
     * @return string[]
     */
    public function getAcceptedCurrencies()
    {
        $configured = array_filter(array_map(
            'trim',
            explode(',', (string) $this->getConfigData('accepted_currencies'))
        ));

        if (empty($configured)) {
            return self::SUPPORTED_CURRENCIES;
        }

        return array_values(array_intersect($configured, self::SUPPORTED_CURRENCIES));
    }

    /**
     * Whether the currency the shopper is browsing in can be sent to Tabby.
     *
     * @return bool
     */
    public function isCurrencySupported()
    {
        return in_array(core()->getCurrentCurrencyCode(), $this->getAcceptedCurrencies(), true);
    }

    /**
     * Checks if payment method is available.
     *
     * @return array
     */
    public function isAvailable()
    {
        return $this->getConfigData('active');
    }

    /**
     * Logo shown against the method at checkout.
     *
     * @return string
     */
    public function getImage()
    {
        $url = $this->getConfigData('image');

        return $url ? Storage::url($url) : bagisto_asset('images/tabby-payment.png', $this->getCode());
    }
}
