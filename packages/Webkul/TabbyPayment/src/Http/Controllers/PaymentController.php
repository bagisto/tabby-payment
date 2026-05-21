<?php

namespace Webkul\TabbyPayment\Http\Controllers;

use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\TabbyPayment\Helpers\Tabby;

class PaymentController extends Controller
{
    public const STATUS_REJECTED = 'rejected';

    public const STATUS_REJECTED_NOT_AVAILABLE = 'not_available';

    public const STATUS_REJECTED_AMOUNT_HIGHT = 'order_amount_too_high';

    public const STATUS_REJECTED_AMOUNT_LOW = 'order_amount_too_low';

    public const AUTHORIZED = 'AUTHORIZED';

    public const ORDER_STATUS = 'processing';

    public const STATUS_ERROR = 'error';

    /**
     * Create a controller instance.
     *
     * @return void
     */
    public function __construct(
        protected Tabby $tabbyHelper,
        protected OrderRepository $orderRepository,
        protected CartRepository $cartRepository,
        protected InvoiceRepository $invoiceRepository,
    ) {}

    /**
     * Send to payment hosted page
     *
     * @return void
     */
    public function redirect()
    {
        $response = $this->tabbyHelper->checkoutProcess();

        if (
            ! empty($response['status'])
            && $response['status'] == self::STATUS_ERROR
        ) {
            session()->flash('error', $response['errors'][0]['message'] ?? trans('tabbypayment::app.shop.error'));

            return redirect()->route('shop.checkout.cart.index');
        }

        if (empty($response['configuration']['available_products']['installments'][0]['web_url'])) {
            session()->flash('error', trans('tabbypayment::app.shop.error'));

            return redirect()->route('shop.checkout.cart.index');
        }

        switch ($response['configuration']['products']['installments']['rejection_reason']) {
            case self::STATUS_REJECTED_AMOUNT_HIGHT:
                session()->flash('error', trans('tabbypayment::app.shop.order-amount-too-high'));

                return redirect()->route('shop.checkout.cart.index');

                break;

            case self::STATUS_REJECTED_AMOUNT_LOW:
                session()->flash('error', trans('tabbypayment::app.shop.order-amount-low'));

                return redirect()->route('shop.checkout.cart.index');

                break;

            case self::STATUS_REJECTED_NOT_AVAILABLE:
                session()->flash('error', trans('tabbypayment::app.shop.not-available'));

                return redirect()->route('shop.checkout.cart.index');

                break;
        }

        return redirect()->to($response['configuration']['available_products']['installments'][0]['web_url']);
    }

    /**
     * Payement captured
     *
     * @return void
     */
    public function success()
    {
        $paymentId = request('payment_id');

        $data = $this->tabbyHelper->retrievePayment($paymentId);

        if (! empty($data['status']) && $data['status'] == self::STATUS_ERROR) {
            session()->flash('error', $data['errors'][0]['message'] ?? trans('tabbypayment::app.shop.error'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $cartId = $data['order']['reference_id'];

        if ($data['status'] == self::AUTHORIZED) {
            $this->tabbyHelper->capturePayment($paymentId, $data['amount']);
        }

        $order = $this->orderRepository->create(Cart::prepareDataForOrder());

        $order = $this->orderRepository->update(['status' => self::ORDER_STATUS], $order->id);

        $cart = $this->cartRepository->find($cartId);

        $cart->tabby_payment_txn = $paymentId;

        $cart->tabby_payment = true;

        $cart->save();

        if ($order->canInvoice()) {
            $invoice = $this->invoiceRepository->create($this->prepareInvoiceData($order));
        }

        Cart::deActivateCart();

        session()->flash('order', $order);

        return redirect()->route('shop.checkout.onepage.success');
    }

    /**
     * Payment failed due to some invalid request data
     *
     * @return void
     */
    public function failure()
    {
        session()->flash('error', trans('tabbypayment::app.shop.failure'));

        return redirect()->route('shop.checkout.cart.index');
    }

    /**
     * Payment cancelled by customer
     *
     * @return void
     */
    public function cancel()
    {
        session()->flash('error', trans('tabbypayment::app.shop.cancel'));

        return redirect()->route('shop.checkout.cart.index');
    }

    /**
     * Prepares order's invoice data for creation
     *
     * @return array
     */
    protected function prepareInvoiceData($order)
    {
        try {
            $invoiceData = ['order_id' => $order->id];

            foreach ($order->items as $item) {
                $invoiceData['invoice']['items'][$item->id] = $item->qty_to_invoice;
            }

            return $invoiceData;
        } catch (\Exception $e) {
            \Log::error('prepareInvoiceData captured log: '.$e->getMessage());
        }
    }
}
