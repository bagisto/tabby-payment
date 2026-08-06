<?php

use Illuminate\Support\Facades\Route;
use Webkul\Core\Http\Middleware\NoCacheMiddleware;
use Webkul\Core\Http\Middleware\PreventRequestsDuringMaintenance;
use Webkul\TabbyPayment\Http\Controllers\Admin\WebhookController;


Route::group([
    'middleware' => ['web', PreventRequestsDuringMaintenance::class, 'admin', NoCacheMiddleware::class],
    'prefix' => config('app.admin_url'),
], function () {
    Route::controller(WebhookController::class)->prefix('tabbypayment')->group(function () {
        Route::get('webhooks', 'index')->name('admin.tabbypayment.webhooks.index');

        Route::get('webhook/generate', 'generate')->name('admin.tabbypayment.webhooks.generate');
    });
});
