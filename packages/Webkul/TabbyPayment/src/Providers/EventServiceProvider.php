<?php

namespace Webkul\TabbyPayment\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;
use Webkul\TabbyPayment\Listeners\Refund;
use Webkul\Theme\ViewRenderEventManager;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event handler mappings for the application.
     *
     * @var array
     */
    protected $listen = [
        'sales.refund.save.after' => [
            [Refund::class, 'afterCreated'],
        ],
    ];

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        Event::listen('bagisto.shop.products.price.after', static function (ViewRenderEventManager $viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('tabbypayment::products.promotion');
        });

        Event::listen('bagisto.shop.checkout.cart.controls.after', static function (ViewRenderEventManager $viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('tabbypayment::checkout.cart.promotion');
        });

        Event::listen('bagisto.shop.checkout.onepage.payment_methods.after', static function (ViewRenderEventManager $viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('tabbypayment::checkout.onepage.card');
        });
    }
}
