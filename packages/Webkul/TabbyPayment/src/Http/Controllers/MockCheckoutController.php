<?php

namespace Webkul\TabbyPayment\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Webkul\TabbyPayment\Helpers\Tabby;
use Webkul\TabbyPayment\Services\MockGatewayHandler;
use Webkul\TabbyPayment\Services\MockWebhookDispatcher;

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
     * A store with no registered webhook is warned, as Tabby only notifies registered endpoints.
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

            'hasWebhook' => (bool) $this->mockGatewayHandler->webhooks(),
        ]);
    }

    /**
     * Apply the chosen scenario and return the shopper the way Tabby would.
     * No merchant URL means the shopper closed Tabby's page, so the webhook-only state is kept.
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

        if (! $redirectUrl) {
            session()->flash('success', trans('tabbypayment::app.shop.mock.tab-closed-done'));

            return redirect()->route('shop.tabbypayment.mock.checkout', [
                'payment_id' => $record['payment']['id'],
            ]);
        }

        return redirect()->to($redirectUrl);
    }

    /**
     * Deliver the authorization notification on demand, reproducing a delivery that arrives after the shopper returns.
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
