<?php

namespace Webkul\TabbyPayment\Http\Controllers;

use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\RefundRepository;
use Webkul\TabbyPayment\Helpers\Tabby;

class RefundController extends Controller
{
    /**
     * Create a controller instance.
     *
     * @return void
     */
    public function __construct(
        protected Tabby $tabbyHelper,
        protected OrderRepository $orderRepository,
        protected RefundRepository $refundRepository,
    ) {
    }

    /**
     * Refund
     *
     * @return response
     */
    public function store($orderId)
    {
        $order = $this->orderRepository->findOneByField(['id' => $orderId]);

        $cart = $order->cart;

        if (
            ! $order->canRefund()
            && $order->cart->tabby_payment
        ) {
            session()->flash('error', trans('tabbypayment::app.sales.refunds.creation-error'));

            return redirect()->back();
        }

        $paymentId = $cart->tabby_payment_txn;

        $grandTotal = $cart->grand_total;

        $refund = $this->tabbyHelper->refund($paymentId, $grandTotal);

        if (! empty($refund['error'])) {
            session()->flash('error', trans('tabbypayment::app.shop.error'));

            return redirect()->back();
        }

        $refundData = [
            'refund' => [
                'items'             => [],
                'shipping'          => $order->base_shipping_amount,
                'adjustment_refund' => 0,
                'adjustment_fee'    => 0,
            ],
        ];

        foreach ($order->items as $item) {
            $refundData['refund']['items'] = $refundData['refund']['items'] + [
                $item->id => $item->qty_ordered,
            ];
        }

        $totals = $this->refundRepository->getOrderItemsRefundSummary($refundData['refund']['items'], $orderId);

        if (! $totals) {
            session()->flash('error', trans('admin::app.sales.refunds.create.invalid-qty'));

            return redirect()->back();
        }

        $maxRefundAmount = $totals['grand_total']['price'] - $order->refunds()->sum('base_adjustment_refund');

        $refundAmount = $totals['grand_total']['price'] - $totals['shipping']['price'] + $refundData['refund']['shipping'] + $refundData['refund']['adjustment_refund'] - $refundData['refund']['adjustment_fee'];

        if (! $refundAmount) {
            session()->flash('error', trans('admin::app.sales.refunds.create.invalid-refund-amount-error'));

            return redirect()->back();
        }

        if ($refundAmount > $maxRefundAmount) {
            session()->flash('error', trans('admin::app.sales.refunds.create.refund-limit-error', ['amount' => core()->formatBasePrice($maxRefundAmount)]));

            return redirect()->back();
        }

        $this->refundRepository->create(array_merge($refundData, ['order_id' => $orderId]));

        session()->flash('success', trans('admin::app.sales.refunds.create.create-success'));

        return redirect()->route('admin.sales.refunds.index');
    }
}
