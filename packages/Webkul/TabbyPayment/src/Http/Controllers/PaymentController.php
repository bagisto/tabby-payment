<?php

namespace Webkul\TabbyPayment\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\Sales\Contracts\Order;
use Webkul\TabbyPayment\Helpers\Tabby;
use Webkul\TabbyPayment\Payment\TabbyPayment;
use Webkul\TabbyPayment\Services\CaptureManager;
use Webkul\TabbyPayment\Services\OrderManager;

class PaymentController extends Controller
{
    /**
     * Session key prefix holding the Tabby payment id created for each cart, keyed by cart id.
     */
    public const PAYMENT_SESSION_KEY = 'tabby_payment_id_';

    /**
     * Rejection reason Tabby gives when installments are not available to the shopper.
     */
    public const STATUS_REJECTED_NOT_AVAILABLE = 'not_available';

    /**
     * Rejection reason Tabby gives when the order amount is above the limit.
     */
    public const STATUS_REJECTED_AMOUNT_HIGHT = 'order_amount_too_high';

    /**
     * Rejection reason Tabby gives when the order amount is below the limit.
     */
    public const STATUS_REJECTED_AMOUNT_LOW = 'order_amount_too_low';

    /**
     * Payment status Tabby reports once the shopper has authorised the payment.
     */
    public const AUTHORIZED = 'AUTHORIZED';

    /**
     * Payment status Tabby reports once the payment is captured.
     */
    public const CLOSED = 'CLOSED';

    /**
     * Marker Tabby puts on every error envelope.
     */
    public const STATUS_ERROR = 'error';

    /**
     * Create a controller instance.
     *
     * @return void
     */
    public function __construct(
        protected Tabby $tabbyHelper,
        protected CartRepository $cartRepository,
        protected OrderManager $orderManager,
        protected CaptureManager $captureManager,
    ) {}

    /**
     * Check the cart, then create a Tabby session for it and send the shopper to Tabby's hosted page.
     */
    public function redirect(): RedirectResponse
    {
        $cart = Cart::getCart();

        if (
            ! $cart
            || Cart::hasError()
        ) {
            return redirect()->route('shop.checkout.cart.index');
        }

        if (Cart::requiresSignInToCheckout()) {
            return redirect()->route('shop.checkout.onepage.index', request()->only('buy_now'));
        }

        if ($cart->payment?->method !== app(TabbyPayment::class)->getCode()) {
            session()->flash('error', trans('tabbypayment::app.shop.error'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $cart = $this->orderManager->prepareCart($cart);

        if (! $this->tabbyHelper->isCurrencySupported()) {
            session()->flash('error', trans('tabbypayment::app.shop.currency-not-supported', [
                'currencies' => implode(', ', app(TabbyPayment::class)->getAcceptedCurrencies()),
            ]));

            return redirect()->route('shop.checkout.cart.index');
        }

        $response = $this->tabbyHelper->checkoutProcess();

        if (
            ! empty($response['status'])
            && $response['status'] == self::STATUS_ERROR
        ) {
            session()->flash('error', $response['errors'][0]['message'] ?? trans('tabbypayment::app.shop.error'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $rejectionReason = $response['configuration']['products']['installments']['rejection_reason'] ?? null;

        switch ($rejectionReason) {
            case self::STATUS_REJECTED_AMOUNT_HIGHT:
                session()->flash('error', trans('tabbypayment::app.shop.order-amount-too-high'));

                return redirect()->route('shop.checkout.cart.index');

            case self::STATUS_REJECTED_AMOUNT_LOW:
                session()->flash('error', trans('tabbypayment::app.shop.order-amount-low'));

                return redirect()->route('shop.checkout.cart.index');

            case self::STATUS_REJECTED_NOT_AVAILABLE:
                session()->flash('error', trans('tabbypayment::app.shop.not-available'));

                return redirect()->route('shop.checkout.cart.index');
        }

        if (empty($response['configuration']['available_products']['installments'][0]['web_url'])) {
            session()->flash('error', trans('tabbypayment::app.shop.error'));

            return redirect()->route('shop.checkout.cart.index');
        }

        if (! empty($response['payment']['id'])) {
            session()->put(self::PAYMENT_SESSION_KEY.$cart->id, (string) $response['payment']['id']);
        }

        return redirect()->to($response['configuration']['available_products']['installments'][0]['web_url']);
    }

    /**
     * Confirm the returning payment with Tabby, check it settles this shopper's cart, then capture it and place the order.
     */
    public function success(): RedirectResponse
    {
        $paymentId = (string) request('payment_id');

        $data = $paymentId !== '' ? $this->tabbyHelper->retrievePayment($paymentId) : [];

        if (! empty($data['status']) && $data['status'] == self::STATUS_ERROR) {
            session()->flash('error', $data['errors'][0]['message'] ?? trans('tabbypayment::app.shop.error'));

            return redirect()->route('shop.checkout.cart.index');
        }

        if (! in_array($data['status'] ?? null, [self::AUTHORIZED, self::CLOSED], true)) {
            Log::warning('Tabby: refused a return to the success page, the payment is not paid for', [
                'payment_id' => $paymentId,
                'status' => $data['status'] ?? null,
            ]);

            session()->flash('error', trans('tabbypayment::app.shop.failure'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $cartId = $data['order']['reference_id'] ?? null;

        $cart = $cartId ? $this->cartRepository->find($cartId) : null;

        if (
            ! $cart
            || session(self::PAYMENT_SESSION_KEY.$cart->id) !== $paymentId
        ) {
            Log::warning('Tabby: refused a return to the success page, the payment was not started from this session', [
                'payment_id' => $paymentId,
                'cart_id' => $cartId,
            ]);

            session()->flash('error', trans('tabbypayment::app.shop.error'));

            return redirect()->route('shop.checkout.cart.index');
        }

        if ($order = $this->orderManager->existingOrder($cart)) {
            return $this->redirectToOrder($order);
        }

        if (! $this->orderManager->isOrderable($cart)) {
            session()->flash('error', trans('tabbypayment::app.shop.error'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $cart = $this->orderManager->prepareCart($cart);

        if (
            Cart::hasError()
            || ! $this->orderManager->paymentSettlesCart($data, $cart)
        ) {
            Log::warning('Tabby: the payment does not settle the cart, it was not captured', [
                'payment_id' => $paymentId,
                'cart_id' => $cartId,
                'payment_amount' => $data['amount'] ?? null,
                'payment_currency' => $data['currency'] ?? null,
                'cart_total' => $cart?->grand_total,
                'cart_currency' => $cart?->cart_currency_code,
            ]);

            session()->flash('error', trans('tabbypayment::app.shop.error'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $status = $data['status'];

        if ($status == self::AUTHORIZED) {
            if (! $this->captureManager->capture($paymentId, $cart->id)) {
                session()->flash('error', trans('tabbypayment::app.shop.error'));

                return redirect()->route('shop.checkout.cart.index');
            }

            $status = self::CLOSED;
        }

        $order = $this->orderManager->place($cart, $paymentId, $status, $data);

        if (! $order) {
            session()->forget(self::PAYMENT_SESSION_KEY.$cart->id);

            session()->flash('error', trans('tabbypayment::app.shop.error'));

            return redirect()->route('shop.checkout.cart.index');
        }

        return $this->redirectToOrder($order);
    }

    /**
     * Shopper returned after Tabby refused or failed the payment.
     */
    public function failure(): RedirectResponse
    {
        $this->forgetPayment();

        session()->flash('error', trans('tabbypayment::app.shop.failure'));

        return redirect()->route('shop.checkout.cart.index');
    }

    /**
     * Shopper cancelled the payment on Tabby's page.
     */
    public function cancel(): RedirectResponse
    {
        $this->forgetPayment();

        session()->flash('error', trans('tabbypayment::app.shop.cancel'));

        return redirect()->route('shop.checkout.cart.index');
    }

    /**
     * Forget the payment id remembered for the cart being paid for.
     */
    protected function forgetPayment(): void
    {
        if ($cart = Cart::getCart()) {
            session()->forget(self::PAYMENT_SESSION_KEY.$cart->id);
        }
    }

    /**
     * Send the shopper to the success page of their order, keeping the payment id so a reload lands here again.
     *
     * @param  Order  $order
     */
    protected function redirectToOrder($order): RedirectResponse
    {
        session()->flash('order_id', $order->id);

        return redirect()->route('shop.checkout.onepage.success');
    }
}
