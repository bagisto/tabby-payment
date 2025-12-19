<?php

namespace Webkul\TabbyPayment\Http\Controllers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\TabbyPayment\Helpers\Tabby;

class PaymentNotificationController extends Controller
{

    const CUSTOMER_TYPE = 'Webkul\Customer\Models\Customer';

    const PROCESSING = 'processing';

    /**
     * Create a controller instance.
     *
     * @return void
     */
    public function __construct(
        protected Tabby $tabbyHelper,
        protected InvoiceRepository $invoiceRepository,
        protected OrderRepository $orderRepository,
        protected CartRepository $cartRepository,
    ) {
    }

    /**
     * Production notification
     *
     * @return void
     */
    public function productionNotification()
    {
        $gatewayResponse = request()->all();

        $this->notify($gatewayResponse);
    }

    /**
     * Sandbox notification
     *
     * @return void
     */
    public function sandboxNotification()
    {
        $gatewayResponse = request()->all();

        $this->notify($gatewayResponse);
    }

    /**
     * Prepares order's invoice data for creation
     *
     * @param   collection  $order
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
            \Log::error('prepareInvoiceData captured log: ' . $e->getMessage());
        }
    }

    /**
     * Payment response from gateway
     *
     * @param  mixed  $gatewayResponse
     * @return json
     */
    private function notify($gatewayResponse)
    {
        $cartId = $gatewayResponse['order']['reference_id'];

        $paymentId = $gatewayResponse['id'];

        $cart = $this->cartRepository->find($cartId);

        $noAction = Cache::get('access_'.$gatewayResponse['order']['reference_id']);

        //$data = $this->tabbyHelper->retrievePayment($paymentId);
       
        if (
            $gatewayResponse['status'] == 'authorized' 
            && empty($noAction)
        ) {
            $this->tabbyHelper->capturePayment($paymentId, $gatewayResponse['amount'], $gatewayResponse['order']['reference_id']);

            Cache::add('access_'.$gatewayResponse['order']['reference_id'], 1, now()->addMinutes(1));

            $cart->tabby_payment_txn = $paymentId;

            $cart->tabby_payment = true;
    
            $cart->save();
    
            $order = $this->orderRepository->where('cart_id', $cartId)->first();
    
            $order = $this->orderRepository->update(['status' => self::PROCESSING, 'customer_type' => self::CUSTOMER_TYPE], $order->id);

            \Log::info('Capture confirmed'); 
        }

        if ($gatewayResponse['status'] == 'closed') {
            \Log::info('No Action Closed'); 
        }
 
        if ($gatewayResponse['status'] == 'authorized') {
            \Log::info('No Action'); 
        }

        return response()->json([
            'status' => 'Webhook response received!',
        ], 200);
    }
}
