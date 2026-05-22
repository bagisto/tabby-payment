<?php

namespace Webkul\TabbyPayment\Services;

use Carbon\Carbon;
use Webkul\Checkout\Facades\Cart;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Sales\Repositories\OrderRepository;

class DataPreparationHandler
{
    public function __construct(
        protected CustomerRepository $customerRepository,
        protected OrderRepository $orderRepository,
        protected ProductRepository $productRepository,
    ) {}

    /**
     * Prepare buyer
     *
     * @return array
     */
    public function prepareCartBuyer()
    {
        $cart = Cart::getCart();

        if ($cart->customer_id) {
            $customer = $this->customerRepository->find($cart->customer_id);

            return [
                'email' => $customer->email,
                'phone' => $customer->phone,
                'name' => $customer->first_name . ' ' . $customer->last_name,
            ];
        }

        return [
            'email' => $cart->customer_email,
            'phone' => '',
            'name' => $cart->customer_first_name . ' ' . $cart->customer_last_name,
        ];
    }

    /**
     * Prepare cart shipping address
     *
     * @return array
     */
    public function prepareCartShippingAddress()
    {
        $cart = Cart::getCart();

        $address = $cart->shipping_address;

        return [
            'city' => $address->city ?? '',
            'address' => $address->address1 ?? '',
            'zip' => $address->postcode ?? '',
        ];
    }

    /**
     * Prepare cart order
     *
     * @return array
     */
    public function prepareCartOrder()
    {
        $cart = Cart::getCart();

        $orderInformation['reference_id'] = (string) $cart->id;

        $items = $cart->all_items;

        foreach ($items as $key => $item) {
            $itemDetail[$key]['title'] = $item->name;

            $itemDetail[$key]['reference_id'] = (string) $item->id;

            $itemDetail[$key]['quantity'] = $item->quantity;

            $itemDetail[$key]['unit_price'] = $item->price;

            $itemDetail[$key]['category'] = $this->productRepository->find($item->product_id)->categories->first()->name ?? 'root';

            $orderInformation['items'] = $itemDetail;
        }

        return $orderInformation;
    }

    /**
     * Prepare buyer history since registration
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
     * Prepare buyer order history for tabby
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
            ->where('customer_id', $cart->customer_id)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $customer = $this->customerRepository->find($cart->customer_id);

        foreach ($orders as $order) {
            $orderData['purchased_at'] = Carbon::parse($order->created_at)->isoFormat('YYYY-MM-DDTHH:mm:ss[Z]');

            $orderData['amount'] = $order->grand_total;

            $orderData['payment_method'] = $order->payment->method_title;

            $orderData['status'] = $this->tabbyOrderStatusMapping()[$order->status];

            // Buyer information
            $orderData['buyer']['phone'] = $customer->phone;

            $orderData['buyer']['name'] = $customer->first_name . ' ' . $customer->last_name;

            $orderData['buyer']['email'] = $customer->email;

            // Shipping information
            $shippingAddress = $order->shipping_address;

            $orderData['shipping_address']['city'] = $shippingAddress->city;

            $orderData['shipping_address']['address'] = $shippingAddress->address1;

            $orderData['shipping_address']['zip'] = $shippingAddress->postcode;

            $orderHistory[] = $orderData;
        }

        return $orderHistory;
    }

    /**
     * Status mapping
     *
     * @return array
     */
    private function tabbyOrderStatusMapping()
    {
        return [
            'closed' => 'complete',
            'canceled' => 'canceled',
            'processing' => 'processing',
            'completed' => 'complete',
            'pending' => 'new',
        ];
    }
}
