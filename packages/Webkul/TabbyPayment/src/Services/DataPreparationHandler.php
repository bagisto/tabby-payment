<?php

namespace Webkul\TabbyPayment\Services;

use Carbon\Carbon;
use Webkul\Checkout\Facades\Cart;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\TabbyPayment\Helpers\Tabby;

class DataPreparationHandler
{
    /**
     * Status Tabby publishes for an order whose state it cannot be told.
     */
    public const STATUS_UNKNOWN = 'unknown';

    /**
     * Payment method reported for every online payment, as Tabby's enum has only two values.
     */
    public const METHOD_CARD = 'card';

    /**
     * Payment method reported for cash on delivery.
     */
    public const METHOD_COD = 'cod';

    /**
     * Bagisto's cash-on-delivery method code.
     */
    public const CASH_ON_DELIVERY = 'cashondelivery';

    /**
     * Create a new handler instance.
     *
     * @return void
     */
    public function __construct(
        protected CustomerRepository $customerRepository,
        protected OrderRepository $orderRepository,
        protected ProductRepository $productRepository,
    ) {}

    /**
     * Prepare buyer.
     *
     * @return array
     */
    public function prepareCartBuyer()
    {
        $cart = Cart::getCart();

        $customer = $cart->customer_id
            ? $this->customerRepository->find($cart->customer_id)
            : null;

        return [
            'email' => $customer?->email ?? $cart->customer_email,
            'phone' => $this->resolvePhone([
                $customer?->phone,
                $cart->shipping_address?->phone,
                $cart->billing_address?->phone,
            ]),
            'name' => $customer
                ? $customer->first_name.' '.$customer->last_name
                : $cart->customer_first_name.' '.$cart->customer_last_name,
        ];
    }

    /**
     * First usable phone number out of the given candidates.
     *
     * @return string
     */
    private function resolvePhone(array $candidates)
    {
        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);

            if ($candidate === '') {
                continue;
            }

            $digits = preg_replace('/\D/', '', $candidate);

            if ($digits === '') {
                continue;
            }

            return (str_starts_with($candidate, '+') ? '+' : '').$digits;
        }

        return '';
    }

    /**
     * Prepare cart shipping address.
     *
     * @return array
     */
    public function prepareCartShippingAddress()
    {
        $cart = Cart::getCart();

        $address = $cart->shipping_address;

        return [
            'city' => $address->city ?? '',
            'address' => $address->address ?? '',
            'zip' => $address->postcode ?? '',
        ];
    }

    /**
     * Prepare cart order.
     *
     * @return array
     */
    public function prepareCartOrder()
    {
        $cart = Cart::getCart();

        $orderInformation['reference_id'] = (string) $cart->id;

        $items = $cart->items;

        foreach ($items as $key => $item) {
            $itemDetail[$key]['title'] = $item->name;

            $itemDetail[$key]['reference_id'] = (string) $item->id;

            $itemDetail[$key]['quantity'] = $item->quantity;

            $itemDetail[$key]['unit_price'] = app(Tabby::class)->formatAmount($item->price, $cart->cart_currency_code);

            $itemDetail[$key]['category'] = $this->productRepository->find($item->product_id)->categories->first()->name ?? 'root';

            $orderInformation['items'] = $itemDetail;
        }

        return $orderInformation;
    }

    /**
     * Prepare buyer history since registration.
     *
     * @return array
     */
    public function prepareBuyerHistory()
    {
        $cart = Cart::getCart();

        if (! $cart->customer_id) {
            return [
                'registered_since' => Carbon::now()->isoFormat('YYYY-MM-DDTHH:mm:ss[Z]'),
                'loyalty_level' => 0,
                'is_email_verified' => false,
            ];
        }

        $customer = $this->customerRepository->find($cart->customer_id);

        return [
            'registered_since' => Carbon::parse($customer->created_at)->isoFormat('YYYY-MM-DDTHH:mm:ss[Z]'),
            'loyalty_level' => 0,
            'is_email_verified' => (bool) $customer->is_verified,
        ];
    }

    /**
     * Prepare buyer order history for Tabby, falling back to the billing address when an order has no shipping one.
     *
     * @return array
     */
    public function prepareBuyerOrderHistory()
    {
        $cart = Cart::getCart();

        $orderHistory = [];

        if (! $cart->customer_id) {
            return $orderHistory;
        }

        $orders = $this->orderRepository
            ->with(['payment', 'addresses'])
            ->where('customer_id', $cart->customer_id)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $customer = $this->customerRepository->find($cart->customer_id);

        foreach ($orders as $order) {
            $address = $order->shipping_address ?? $order->billing_address;

            if (! $address) {
                continue;
            }

            $orderData = [
                'purchased_at' => Carbon::parse($order->created_at)->isoFormat('YYYY-MM-DDTHH:mm:ss[Z]'),

                'amount' => $order->grand_total,

                'status' => $this->tabbyOrderStatusMapping()[$order->status] ?? self::STATUS_UNKNOWN,

                'buyer' => [
                    'phone' => $this->resolvePhone([
                        $customer->phone,
                        $order->shipping_address?->phone,
                        $order->billing_address?->phone,
                    ]),

                    'name' => $customer->first_name.' '.$customer->last_name,

                    'email' => $customer->email,
                ],

                'shipping_address' => [
                    'city' => $address->city ?? '',
                    'address' => $address->address ?? '',
                    'zip' => $address->postcode ?? '',
                ],
            ];

            if ($method = $order->payment?->method) {
                $orderData['payment_method'] = $method === self::CASH_ON_DELIVERY
                    ? self::METHOD_COD
                    : self::METHOD_CARD;
            }

            $orderHistory[] = $orderData;
        }

        return $orderHistory;
    }

    /**
     * Order statuses Tabby accepts, keyed by Bagisto's own.
     * A status is mapped only where the two genuinely mean the same thing.
     *
     * @return array
     */
    private function tabbyOrderStatusMapping()
    {
        return [
            Order::STATUS_PENDING => 'new',
            Order::STATUS_PENDING_PAYMENT => 'new',
            Order::STATUS_PROCESSING => 'processing',
            Order::STATUS_COMPLETED => 'complete',
            Order::STATUS_CLOSED => 'refunded',
            Order::STATUS_CANCELED => 'canceled',
        ];
    }
}
