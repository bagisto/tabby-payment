<?php

namespace Webkul\TabbyPayment\Http\Controllers\Admin;

use Webkul\TabbyPayment\Http\Controllers\Controller;
use Webkul\TabbyPayment\Helpers\Tabby;
use Webkul\TabbyPayment\Repositories\TabbyWebhookRepository;
use Webkul\TabbyPayment\DataGrids\Admin\WebhooksDataGrid;

class WebhookController extends Controller
{
    /**
     * Create a controller instance.
     *
     * @return void
     */
    public function __construct(
        protected Tabby $tabbyHelper,
        protected TabbyWebhookRepository $tabbyWebhookRepository,
    ) {
    }

    /**
     * List webhooks
     *
     * @return void
     */
    public function index() 
    {   
        if (request()->ajax()) {
            return app(WebhooksDataGrid::class)->toJson();
        }

        return view('tabbypayment::admin.webhook.index');
    }

    /**
     * Generate webhook
     *
     * @return void
     */
    public function generate() 
    {
        $webhooks = [
            [
                'code'       => 'sandbox_notification',
                'url'        => route('shop.tabbypayment.notification_sandbox'),
                'is_test'    => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'code'       => 'production_notification',
                'url'        => route('shop.tabbypayment.notification_production'),
                'is_test'    => 0,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
        ];
       
        try {
            $this->removeWebhooks();
        } catch(\Exception $e) {
            
        }

        foreach ($webhooks as $webhook) {
            $response = $this->tabbyHelper->registerWebhook(['url' => $webhook['url'], 'is_test' => (bool) $webhook['is_test']]);
            if (! empty($response['id'])) {
                $webhook['webhook_id'] = $response['id'];

                $this->tabbyWebhookRepository->create($webhook);
            }
        }

       
        session()->flash('success', trans('tabbypayment::app.admin.webhook.generate-msg'));
       
        return redirect()->back();
    }


    /**
     * Get webhooks
     *
     * @return void
     */
    private function removeWebhooks()
    {
        $webhooks = $this->tabbyWebhookRepository->get();
        
        if ($webhooks->isEmpty()) {
            return ;
        }

        foreach ($webhooks as $webhook) {
            $this->tabbyHelper->removeWebhook($webhook->webhook_id);

            $this->tabbyWebhookRepository->find($webhook->id)->delete();
        }
    }
}
