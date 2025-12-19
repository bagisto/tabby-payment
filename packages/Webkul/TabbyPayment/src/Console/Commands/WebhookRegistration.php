<?php

namespace Webkul\TabbyPayment\Console\Commands;

use Illuminate\Console\Command;
use Webkul\TabbyPayment\Helpers\Tabby;
use Webkul\TabbyPayment\Repositories\TabbyWebhookRepository;

class WebhookRegistration extends Command
{
    public function __construct(
        protected Tabby $tabbyHelper,
        protected TabbyWebhookRepository $tabbyWebhookRepository
    ) {
        parent::__construct();
    }

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tabby:webhook';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update payement notification for production or test env';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $webhooks = [
            [
                'code'       => 'sandbox_notification',
                'url'        => (env('APP_ENV')=='local') ? 'https://essenzi.com/tabbypayment/sandbox-notification' : route('shop.tabbypayment.notification_sandbox'),
                'is_test'    => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'code'       => 'production_notification',
                'url'        => (env('APP_ENV')=='local') ? 'https://essenzi.com/tabbypayment/production-notification' : route('shop.tabbypayment.notification_production'),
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

        $this->info('Webhook updated successfully..');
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
