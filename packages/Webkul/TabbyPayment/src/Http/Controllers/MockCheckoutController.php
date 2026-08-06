<?php

namespace Webkul\TabbyPayment\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Webkul\TabbyPayment\Helpers\Tabby;
use Webkul\TabbyPayment\Services\MockGatewayHandler;
use Webkul\TabbyPayment\Services\MockWebhookDispatcher;

/**
 * Stands in for Tabby's hosted checkout page while mock mode is on.
 *
 * Every action 404s unless mock mode is on, so nothing here is reachable on a
 * live store.
 */
class MockCheckoutController extends Controller
{
    /**
     * Create a controller instance.
     *
     * @return void
     */
    public function __construct(
        protected Tabby $tabbyHelper,
        protected MockGatewayHandler $mockGatewayHandler,
        protected MockWebhookDispatcher $mockWebhookDispatcher,
    ) {}

    /**
     * Show the simulated hosted checkout page.
     *
     * @return View|RedirectResponse
     */
    public function index()
    {
        abort_unless($this->tabbyHelper->isMockMode(), 404);

        $record = $this->mockGatewayHandler->find(request('payment_id'));

        if (! $record) {
            session()->flash('error', trans('tabbypayment::app.shop.mock.unknown-payment'));

            return redirect()->route('shop.checkout.cart.index');
        }

        return view('tabbypayment::checkout.mock.index', [
            'payment' => $record['payment'],

            /**
             * Tabby notifies the endpoints a merchant registered and nothing
             * else, so a store that never registered one has to be told, or the
             * whole capture path silently does not happen.
             */
            'hasWebhook' => (bool) $this->mockGatewayHandler->webhooks(),
        ]);
    }

    /**
     * Apply the chosen scenario and return the shopper the way Tabby would.
     *
     * @return RedirectResponse
     */
    public function outcome()
    {
        abort_unless($this->tabbyHelper->isMockMode(), 404);

        $this->validate(request(), [
            'payment_id' => 'required|string',
            'outcome' => 'required|in:'.implode(',', array_keys(MockGatewayHandler::OUTCOMES)),
        ]);

        $outcome = request('outcome');

        $record = $this->mockGatewayHandler->applyOutcome(request('payment_id'), $outcome);

        if (! $record) {
            session()->flash('error', trans('tabbypayment::app.shop.mock.unknown-payment'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $redirectUrl = $this->mockGatewayHandler->returnUrl(
            $record,
            MockGatewayHandler::OUTCOMES[$outcome]['return']
        );

        /**
         * No merchant URL means the shopper never came back — the tab was
         * closed on Tabby's page. The notification has already gone out, so the
         * store is left in whatever state the webhook alone put it in, which is
         * the state worth inspecting.
         */
        if (! $redirectUrl) {
            session()->flash('success', trans('tabbypayment::app.shop.mock.tab-closed-done'));

            return redirect()->route('shop.tabbypayment.mock.checkout', [
                'payment_id' => $record['payment']['id'],
            ]);
        }

        return redirect()->to($redirectUrl);
    }

    /**
     * Deliver the authorization notification on demand.
     *
     * Tabby's deliveries are asynchronous and unordered, so an authorization
     * can reach the store after the shopper is already back on the success
     * page. Sending it from here reproduces that ordering, which is the case
     * the capture idempotency key exists for.
     *
     * @return RedirectResponse
     */
    public function deliver()
    {
        abort_unless($this->tabbyHelper->isMockMode(), 404);

        $this->validate(request(), [
            'payment_id' => 'required|string',
        ]);

        $record = $this->mockGatewayHandler->find(request('payment_id'));

        if (! $record) {
            session()->flash('error', trans('tabbypayment::app.shop.mock.unknown-payment'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $this->mockWebhookDispatcher->deliver(
            $record['payment'],
            MockGatewayHandler::EVENT_AUTHORIZE
        );

        session()->flash('success', trans('tabbypayment::app.shop.mock.delivered'));

        return redirect()->route('shop.tabbypayment.mock.checkout', [
            'payment_id' => $record['payment']['id'],
        ]);
    }
}
