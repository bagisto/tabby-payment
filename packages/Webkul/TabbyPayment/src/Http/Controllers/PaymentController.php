<?php

namespace Webkul\TabbyPayment\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\TabbyPayment\Helpers\Tabby;
use Webkul\TabbyPayment\Payment\TabbyPayment;
use Webkul\TabbyPayment\Services\OrderManager;

class PaymentController extends Controller
{
    public const STATUS_REJECTED = 'rejected';

    public const STATUS_REJECTED_NOT_AVAILABLE = 'not_available';

    public const STATUS_REJECTED_AMOUNT_HIGHT = 'order_amount_too_high';

    public const STATUS_REJECTED_AMOUNT_LOW = 'order_amount_too_low';

    public const AUTHORIZED = 'AUTHORIZED';

    public const CLOSED = 'CLOSED';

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
    ) {}

    /**
     * Send to payment hosted page
     */
    public function redirect(): RedirectResponse
    {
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

        return redirect()->to($response['configuration']['available_products']['installments'][0]['web_url']);
    }

    /**
     * Payment captured
     */
    public function success(): RedirectResponse
    {
        $paymentId = request('payment_id');

        $data = $this->tabbyHelper->retrievePayment($paymentId);

        if (! empty($data['status']) && $data['status'] == self::STATUS_ERROR) {
            session()->flash('error', $data['errors'][0]['message'] ?? trans('tabbypayment::app.shop.error'));

            return redirect()->route('shop.checkout.cart.index');
        }

        if (! in_array($data['status'] ?? null, [self::AUTHORIZED, self::CLOSED], true)) {
            \Log::warning('Tabby: refused a return to the success page, the payment is not paid for', [
                'payment_id' => $paymentId,
                'status' => $data['status'] ?? null,
            ]);

            session()->flash('error', trans('tabbypayment::app.shop.failure'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $cartId = $data['order']['reference_id'];

        $cart = $this->cartRepository->find($cartId);

        if (! $cart) {
            session()->flash('error', trans('tabbypayment::app.shop.error'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $status = $data['status'];

        if ($status == self::AUTHORIZED) {
            $capture = $this->tabbyHelper->capturePayment(
                $paymentId,
                $data['amount'],
                $this->tabbyHelper->captureReference($cartId)
            );

            if ($this->tabbyHelper->isErrorResponse($capture)) {
                \Log::error('Tabby capture failed on browser return', [
                    'payment_id' => $paymentId,
                    'cart_id' => $cartId,
                    'response' => $capture,
                ]);
            } else {
                $status = self::CLOSED;
            }
        }

        $order = $this->orderManager->place($cart, $paymentId, $status);

        if (! $order) {
            session()->flash('error', trans('tabbypayment::app.shop.error'));

            return redirect()->route('shop.checkout.cart.index');
        }

        session()->flash('order_id', $order->id);

        return redirect()->route('shop.checkout.onepage.success');
    }

    /**
     * Payment failed due to some invalid request data
     */
    public function failure(): RedirectResponse
    {
        session()->flash('error', trans('tabbypayment::app.shop.failure'));

        return redirect()->route('shop.checkout.cart.index');
    }

    /**
     * Payment cancelled by customer
     */
    public function cancel(): RedirectResponse
    {
        session()->flash('error', trans('tabbypayment::app.shop.cancel'));

        return redirect()->route('shop.checkout.cart.index');
    }
}
