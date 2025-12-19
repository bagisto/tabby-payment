<?php

namespace Webkul\TabbyPayment\Console\Commands;

use Illuminate\Console\Command;

class Install extends Command
{
    /**
     * Holds the execution signature of the command needed
     * to be executed for generating super user
     */
    protected $signature = 'bagisto-tabby:install';

    /**
     * Will inhibit the description related to this
     * command's role
     */
    protected $description = 'Installing Bagisto Tabby Payment Extension';

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Does the all sought of lifting required to be performed for
     * generating a super user
     */
    public function handle()
    {
        // running `php artisan migrate`
        $this->warn('Step: Migrating tables into database...');
        $migrate = $this->call('migrate');
        $this->info($migrate);

        // running `php artisan vendor:publish --provider "TabbyPaymentServiceProvider"`
        $this->warn('Step: Publishing Tabby Provider File...');
        $result = shell_exec('php artisan vendor:publish --provider=Webkul\TabbyPayment\Providers\TabbyPaymentServiceProvider::class');
        $this->info($result);

        // running `php artisan vendor:publish views"`
        $views = shell_exec('php artisan vendor:publish --tag tabbypayment');
        $this->info($views);

        // running `php artisan tabby:webhook`
        $this->warn('Step: Generating webhook for notification...');
        $webhookConfig = shell_exec('php artisan tabby:webhook');
        $this->info($webhookConfig);

        // running `composer dump-autoload`
        $this->warn('Step: Composer autoload...');
        $result = shell_exec('composer dump-autoload');
        $this->info($result);

        // running `php artisan cache:clear`
        $this->warn('Step: Clearing the cache...');
        $cacheClear = $this->call('optimize:clear');
        $this->info($cacheClear);

        $this->info('-----------------------------');
        $this->info('Congratulations!');
        $this->info('Success: Bagisto Tabby Payment Gateway Extension has installed successfully.');
        $this->info('Cheers!');
    }
}
