<?php

namespace Webkul\TabbyPayment\Services;

use Webkul\Checkout\Facades\Cart;
use Webkul\Sales\Contracts\Order;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Transformers\OrderResource;
use Webkul\TabbyPayment\Helpers\Tabby;

/**
 * Turns a paid-for cart into an order, once.
 */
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
     * Keys Tabby's payment is recorded under in `order_payment.additional`.
     */
    public const PAYMENT_ID = 'tabby_payment_id';

    public const PAYMENT_STATUS = 'tabby_status';

    /**
     * Create a manager instance.
     *
     * @return void
     */
    public function __construct(
        protected OrderRepository $orderRepository,
        protected InvoiceRepository $invoiceRepository,
    ) {}

    /**
     * Place the order for a cart, or hand back the one already placed.
     *
     * @param  \Webkul\Checkout\Contracts\Cart  $cart
     * @param  string  $paymentId
     * @param  string  $status  the status Tabby reported for the payment
     * @return Order|null
     */
    public function place($cart, $paymentId, $status)
    {
        if ($order = $this->existingOrder($cart)) {
            return $order;
        }

        $lock = self::ORDER_LOCK.$cart->id;

        if (! Tabby::cache()->add($lock, 1, now()->addMinutes(5))) {
            return $this->existingOrder($cart);
        }

        try {
            if ($order = $this->existingOrder($cart)) {
                return $order;
            }

            Cart::setCart($cart);

            Cart::collectTotals();

            $orderData = (new OrderResource($cart))->jsonSerialize();

            $orderData['payment']['additional'] = [
                self::PAYMENT_ID => $paymentId,
                self::PAYMENT_STATUS => $status,
            ];

            $order = $this->orderRepository->create($orderData);

            $order = $this->orderRepository->update(['status' => self::STATUS_PROCESSING], $order->id);

            if ($order->canInvoice()) {
                $this->invoiceRepository->create($this->prepareInvoiceData($order));
            }

            $cart->tabby_payment_txn = $paymentId;

            $cart->tabby_payment = true;

            $cart->save();

            Cart::deActivateCart();

            return $order;
        } finally {
            Tabby::cache()->forget($lock);
        }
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
     * Tabby's payment id for an order.
     *
     * Orders placed before this version kept it on the cart, which is pruned
     * with age, so that is a fallback rather than a second home.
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
