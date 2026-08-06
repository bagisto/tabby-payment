<?php

namespace Webkul\TabbyPayment\Console\Commands;

use Illuminate\Console\Command;
use Webkul\TabbyPayment\Services\WebhookManager;

class WebhookRegistration extends Command
{
    public function __construct(
        protected WebhookManager $webhookManager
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
    protected $description = 'Register the Tabby payment notification webhook for the current environment';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $webhook = $this->webhookManager->sync();

        if (! $webhook) {
            $this->error('Webhook registration failed. Check the Tabby keys and that the notification URL is reachable over HTTPS.');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Webhook registered for the %s environment: %s',
            $webhook->is_test ? 'test' : 'production',
            $webhook->url
        ));

        return self::SUCCESS;
    }
}
