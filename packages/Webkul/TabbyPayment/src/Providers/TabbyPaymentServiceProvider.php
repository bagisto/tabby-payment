<?php

namespace Webkul\TabbyPayment\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Webkul\TabbyPayment\Console\Commands\Install;
use Webkul\TabbyPayment\Console\Commands\WebhookRegistration;

class TabbyPaymentServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'tabbypayment');

        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'tabbypayment');

        $this->publishes([
            __DIR__.'/../Resources/views/shop/default/checkout/onepage/summary.blade.php' => public_path('../resources/themes/essenzi/views/checkout/onepage/summary.blade.php'),

        ]);

        $this->publishes([
            __DIR__.'/../Resources/views/admin/sales/orders/view.blade.php' => resource_path('views/vendor/admin/sales/orders/view.blade.php'),
        ], 'tabbypayment');

        $this->app->register(ModuleServiceProvider::class);

        if ((bool) core()->getConfigData('sales.payment_methods.tabbypayment.active')) {
            Event::listen('bagisto.shop.products.price.after', function ($viewRenderEventManager) {
                $viewRenderEventManager->addTemplate('tabbypayment::shop.default.promo');
            });

            Event::listen('bagisto.shop.checkout.cart.controls.after', function ($viewRenderEventManager) {
                $viewRenderEventManager->addTemplate('tabbypayment::shop.default.tabby-promotion');
            });

            Event::listen('bagisto.shop.summary.place-order-button.after', function ($viewRenderEventManager) {
                $viewRenderEventManager->addTemplate('tabbypayment::shop.default.tabby-card');
            });

            $this->mergeConfigFrom(
                dirname(__DIR__).'/Config/admin-menu.php', 'menu.admin'
            );
        }

        $this->publishes([
            __DIR__.'/../Resources/assets/images' => storage_path('app/public/tabby-payment'),
        ], 'public');
    }

    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->mergeConfigFrom(
            dirname(__DIR__).'/Config/paymentmethods.php',
            'payment_methods'
        );

        $this->mergeConfigFrom(
            dirname(__DIR__).'/Config/system.php',
            'core'
        );

        $this->registerCommands();
    }

    /**
     * Registered tabby command
     */
    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                Install::class,
                WebhookRegistration::class,
            ]);
        }
    }
}
