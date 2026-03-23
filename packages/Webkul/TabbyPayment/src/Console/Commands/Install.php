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
        // Step 1 : Migrate tables
        $this->warn('Step: Migrating tables into database...');
        $this->call('migrate', [
            '--path' => 'packages/Webkul/TabbyPayment/src/Database/Migrations',
        ]);
        $this->info('Migration completed.');

        // Step 2: Publish config/files
        $this->warn('Step: Publishing Tabby provider files...');
        $this->call('vendor:publish', [
            '--provider' => 'Webkul\TabbyPayment\Providers\TabbyPaymentServiceProvider',
        ]);
        $this->info('Provider published.');

        // Step 3: Publish views
        $this->warn('Step: Publishing views...');
        $this->call('vendor:publish', [
            '--tag' => 'tabbypayment',
        ]);
        $this->info('Views published.');

        // Step 4: Generate webhook
        $this->warn('Step: Generating webhook...');
        $this->call('tabby:webhook');
        $this->info('Webhook generated.');

        // Step 5: Clear cache
        $this->warn('Step: Clearing cache...');
        $this->call('optimize:clear');
        $this->info('Cache cleared.');

        $this->info('-----------------------------');
        $this->info('Congratulations!');
        $this->info('Bagisto Tabby Payment installed successfully.');
    }
}
