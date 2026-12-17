<?php

namespace Webkul\TabbyPayment\Services;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Log;
use Webkul\CartRule\Exceptions\CouponUsageLimitExceededException;
use Webkul\Checkout\Facades\Cart;
use Webkul\Sales\Contracts\Invoice;
use Webkul\Sales\Contracts\Order;
use Webkul\Sales\Exceptions\InsufficientInventoryException;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\OrderTransactionRepository;
use Webkul\Sales\Transformers\OrderResource;
use Webkul\TabbyPayment\Helpers\Tabby;

class OrderManager
{
    /**
     * Status an order is put into once Tabby has the money.
     */
    public const STATUS_PROCESSING = 'processing';

    /**
     * Cache key prefix for the once-per-cart order lock.
     */
    public const ORDER_LOCK = 'tabby_order_';

    /**
     * Seconds the order lock is held at most.
     */
    public const LOCK_SECONDS = 60;

    /**
     * Seconds a waiter blocks for the order lock.
     */
    public const WAIT_SECONDS = 10;

    /**
     * Key Tabby's payment id is recorded under in `order_payment.additional`.
     */
    public const PAYMENT_ID = 'tabby_payment_id';

    /**
     * Key Tabby's payment status is recorded under.
     */
    public const PAYMENT_STATUS = 'tabby_status';

    /**
     * Payment status Tabby reports once the payment is captured.
     */
    public const CLOSED = 'CLOSED';

    /**
     * Create a manager instance.
     *
     * @return void
     */
    public function __construct(
        protected OrderRepository $orderRepository,
        protected InvoiceRepository $invoiceRepository,
        protected OrderTransactionRepository $orderTransactionRepository,
        protected Tabby $tabbyHelper,
    ) {}

    /**
     * Whether a cart can still become an order: the shopper's active basket or an isolated Buy Now cart.
     *
     * @param  \Webkul\Checkout\Contracts\Cart|null  $cart
     */
    public function isOrderable($cart): bool
    {
        return $cart
            && (
                $cart->is_active
                || $cart->is_buy_now
            );
    }

    /**
     * Make the cart current in its own currency and recollect its totals, so checks run on fresh figures.
     *
     * @param  \Webkul\Checkout\Contracts\Cart  $cart
     * @return \Webkul\Checkout\Contracts\Cart|null
     */
    public function prepareCart($cart)
    {
        Cart::setCart($cart);

        core()->setCurrentCurrency($cart->cart_currency_code);

        Cart::collectTotals();

        return Cart::getCart();
    }

    /**
     * Whether the payment Tabby reports settles this cart: same cart, currency and amount, paid with Tabby.
     *
     * @param  array  $payment
     * @param  \Webkul\Checkout\Contracts\Cart  $cart
     */
    public function paymentSettlesCart($payment, $cart): bool
    {
        $tabbyHelper = $this->tabbyHelper;

        return (string) ($payment['order']['reference_id'] ?? '') === (string) $cart->id
            && ($payment['currency'] ?? null) === $cart->cart_currency_code
            && $cart->payment?->method === 'tabbypayment'
            && $cart->items->isNotEmpty()
            && $tabbyHelper->formatAmount($payment['amount'] ?? 0, $cart->cart_currency_code) === $tabbyHelper->formatAmount($cart->grand_total, $cart->cart_currency_code);
    }

    /**
     * Place the order for a captured payment, or hand back the one already placed.
     * When the order cannot be placed, the captured payment is refunded so the shopper is never charged for nothing.
     *
     * @param  \Webkul\Checkout\Contracts\Cart  $cart
     * @param  string  $paymentId
     * @param  string  $status  the status Tabby reported for the payment
     * @param  array  $payment  the payment as Tabby reported it before the capture
     * @return Order|null
     */
    public function place($cart, $paymentId, $status, array $payment)
    {
        if ($order = $this->existingOrder($cart)) {
            return $order;
        }

        $cartId = $cart->id;

        try {
            $order = Tabby::cache()
                ->lock(self::ORDER_LOCK.$cartId, self::LOCK_SECONDS)
                ->block(self::WAIT_SECONDS, fn () => $this->createOrder($cart, $paymentId, $status, $payment));
        } catch (LockTimeoutException) {
            return $this->existingOrder($cart);
        } catch (CouponUsageLimitExceededException|InsufficientInventoryException $e) {
            report($e);

            $order = null;
        }

        if (! $order) {
            $this->refundUnplaced($cartId, $paymentId, $payment);
        }

        return $order;
    }

    /**
     * The order already placed against this cart, if there is one.
     *
     * @param  \Webkul\Checkout\Contracts\Cart  $cart
     * @return Order|null
     */
    public function existingOrder($cart)
    {
        return $this->orderRepository->findOneWhere(['cart_id' => $cart->id]);
    }

    /**
     * Tabby's payment id for an order, falling back to the cart for orders placed before it was kept on the payment.
     *
     * @param  Order  $order
     * @return string|null
     */
    public function paymentIdOf($order)
    {
        return $order->payment?->additional[self::PAYMENT_ID]
            ?? $order->cart?->tabby_payment_txn;
    }

    /**
     * Create the order and its invoice under the cart lock, re-checking that the cart still matches the captured payment.
     *
     * @param  \Webkul\Checkout\Contracts\Cart  $cart
     * @param  string  $paymentId
     * @param  string  $status
     * @param  array  $payment
     * @return Order|null
     */
    protected function createOrder($cart, $paymentId, $status, $payment)
    {
        if ($order = $this->existingOrder($cart)) {
            return $order;
        }

        $cart = $this->prepareCart($cart);

        if (
            ! $cart
            || Cart::hasError()
            || ! $this->paymentSettlesCart($payment, $cart)
        ) {
            Log::error('Tabby: the cart no longer matches the captured payment, no order was placed', [
                'payment_id' => $paymentId,
                'cart_id' => $payment['order']['reference_id'] ?? null,
            ]);

            return null;
        }

        $orderData = (new OrderResource($cart))->jsonSerialize();

        $orderData['payment']['additional'] = [
            self::PAYMENT_ID => $paymentId,
            self::PAYMENT_STATUS => $status,
        ];

        $order = $this->orderRepository->create($orderData);

        $order = $this->orderRepository->update(['status' => self::STATUS_PROCESSING], $order->id);

        if ($order->canInvoice()) {
            $invoice = $this->invoiceRepository->create($this->prepareInvoiceData($order));

            $this->recordTransaction($order, $invoice, $paymentId, $status);
        }

        $cart->tabby_payment_txn = $paymentId;

        $cart->tabby_payment = true;

        $cart->save();

        Cart::deActivateCart();

        return $order;
    }

    /**
     * Refund a captured payment no order could be placed for, logging it as critical when Tabby refuses the refund.
     *
     * @param  int|string  $cartId
     * @param  string  $paymentId
     * @param  array  $payment
     * @return void
     */
    protected function refundUnplaced($cartId, $paymentId, $payment)
    {
        $context = [
            'payment_id' => $paymentId,
            'cart_id' => $cartId,
            'amount' => $payment['amount'] ?? null,
            'currency' => $payment['currency'] ?? null,
        ];

        try {
            $response = $this->tabbyHelper->refund(
                $paymentId,
                $payment['amount'] ?? 0,
                'refund_unplaced_'.$cartId,
                $payment['currency'] ?? null
            );
        } catch (\Throwable $e) {
            report($e);

            $response = ['status' => Tabby::STATUS_ERROR];
        }

        if ($this->tabbyHelper->isErrorResponse($response)) {
            Log::critical('Tabby: the payment is captured but no order was placed, and the refund failed. Refund it from the Tabby dashboard.', $context + ['response' => $response]);

            return;
        }

        Log::warning('Tabby: the payment was refunded because no order could be placed', $context);
    }

    /**
     * Record Tabby's payment as a transaction, once per payment id.
     *
     * @param  Order  $order
     * @param  Invoice  $invoice
     * @param  string  $paymentId
     * @param  string  $status
     * @return void
     */
    protected function recordTransaction($order, $invoice, $paymentId, $status)
    {
        if ($this->orderTransactionRepository->findOneWhere(['transaction_id' => $paymentId])) {
            return;
        }

        $this->orderTransactionRepository->create([
            'transaction_id' => $paymentId,
            'status' => $status === self::CLOSED ? 'paid' : 'pending',
            'type' => $order->payment->method,
            'payment_method' => $order->payment->method,
            'order_id' => $order->id,
            'invoice_id' => $invoice->id,
            'amount' => $order->base_grand_total,
            'data' => json_encode([
                self::PAYMENT_ID => $paymentId,
                self::PAYMENT_STATUS => $status,
            ]),
        ]);
    }

    /**
     * Prepares order's invoice data for creation.
     *
     * @param  Order  $order
     * @return array
     */
    protected function prepareInvoiceData($order)
    {
        $invoiceData = ['order_id' => $order->id];

        foreach ($order->items as $item) {
            $invoiceData['invoice']['items'][$item->id] = $item->qty_to_invoice;
        }

        return $invoiceData;
    }
}
