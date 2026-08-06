<?php

namespace Webkul\TabbyPayment\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Webkul\TabbyPayment\DataGrids\Admin\WebhooksDataGrid;
use Webkul\TabbyPayment\Http\Controllers\Controller;
use Webkul\TabbyPayment\Services\WebhookManager;

class WebhookController extends Controller
{
    /**
     * Create a controller instance.
     *
     * @return void
     */
    public function __construct(
        protected WebhookManager $webhookManager,
    ) {}

    /**
     * List webhooks
     *
     * @return View
     */
    public function index()
    {
        if (request()->ajax()) {
            return datagrid(WebhooksDataGrid::class)->process();
        }

        return view('tabbypayment::admin.webhook.index');
    }

    /**
     * Generate webhook
     */
    public function generate(): RedirectResponse
    {
        if (! $this->webhookManager->sync()) {
            session()->flash('error', trans('tabbypayment::app.admin.webhook.generate-error'));

            return redirect()->back();
        }

        session()->flash('success', trans('tabbypayment::app.admin.webhook.generate-msg'));

        return redirect()->back();
    }
}
