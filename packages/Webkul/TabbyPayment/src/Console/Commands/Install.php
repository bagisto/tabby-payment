<?php

namespace Webkul\TabbyPayment\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Webkul\TabbyPayment\Repositories\TabbyWebhookRepository;

#[Signature('bagisto-tabby:install')]
#[Description('Installing Bagisto Tabby Payment Extension')]
class Install extends Command
{
    /**
     * Run the migrations, re-register token-less webhooks, publish the package files and clear the caches.
     */
    public function handle(): void
    {
        $this->warn('Step: Migrating tables into database...');
        $this->call('migrate');
        $this->info('Migration completed.');

        $this->registerTokenlessWebhooks();

        $this->warn('Step: Publishing Tabby provider files...');
        $this->call('vendor:publish', [
            '--provider' => 'Webkul\TabbyPayment\Providers\TabbyPaymentServiceProvider',
            '--force' => true,
        ]);
        $this->info('Provider published.');

        $this->warn('Step: Clearing cache...');
        $this->call('optimize:clear');
        $this->info('Cache cleared.');

        $this->info('-----------------------------');
        $this->info('Congratulations!');
        $this->info('Bagisto Tabby Payment installed successfully.');
        $this->info('Next: add your Tabby keys under Configure -> Sales -> Payment Methods, then run `php artisan tabby:webhook` to register the notification webhook.');
    }

    /**
     * Re-register webhooks saved before the header token existed, since the notification endpoint now refuses them.
     */
    protected function registerTokenlessWebhooks(): void
    {
        $tokenless = app(TabbyWebhookRepository::class)->get()
            ->filter(fn ($webhook) => empty($webhook->header_title) || empty($webhook->header_value));

        if ($tokenless->isEmpty()) {
            return;
        }

        $this->warn('Step: Re-registering the Tabby webhook with a signing token...');
        $this->call('tabby:webhook');
    }
}
