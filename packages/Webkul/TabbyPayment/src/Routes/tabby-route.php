<?php

use Illuminate\Support\Facades\Route;
use Webkul\TabbyPayment\Http\Controllers\RefundController;
use Webkul\TabbyPayment\Http\Controllers\PaymentController;
use Webkul\TabbyPayment\Http\Controllers\Admin\WebhookController;
use Webkul\TabbyPayment\Http\Controllers\PaymentNotificationController;

Route::group(['middleware' => ['web', 'currency', 'theme', 'locale']], function () {
    Route::controller(PaymentController::class)->prefix('tabbypayment')->group(function () {
        Route::get('redirect', 'redirect')->name('shop.tabbypayment.redirect');
    
        Route::get('success', 'success')->name('shop.tabbypayment.success');

        Route::get('failure', 'failure')->name('shop.tabbypayment.failure');

        Route::get('cancel', 'cancel')->name('shop.tabbypayment.cancel');
    });

    Route::post('sales/tabbypayment/refunds/create/{order_id}', [RefundController::class, 'store'])
        ->name('tabbypament.admin.sales.refunds.store');
    
});

Route::controller(PaymentNotificationController::class)->prefix('tabbypayment')->group(function () {
    Route::post('sandbox-notification', 'sandboxNotification')->name('shop.tabbypayment.notification_sandbox');

    Route::post('production-notification', 'productionNotification')->name('shop.tabbypayment.notification_production');
});


Route::group(['middleware' => ['web', 'admin'], 'prefix' => config('app.admin_url')], function () {
    Route::prefix('tabbypayment')->group(function () {

        Route::get('webhooks', [WebhookController::class, 'index'])->name('tabbypament.admin.webhook');

        Route::get('webhook/generate', [WebhookController::class, 'generate'])->name('tabbypament.admin.webhook.store');
    });
});

