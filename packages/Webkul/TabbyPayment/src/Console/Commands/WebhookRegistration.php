<?php

namespace Webkul\TabbyPayment\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Webkul\TabbyPayment\Services\WebhookManager;

#[Signature('tabby:webhook')]
#[Description('Register the Tabby payment notification webhook for the current environment')]
class WebhookRegistration extends Command
{
    public function __construct(
        protected WebhookManager $webhookManager
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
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
