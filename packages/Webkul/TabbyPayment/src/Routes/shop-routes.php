<?php

use Illuminate\Support\Facades\Route;
use Webkul\TabbyPayment\Http\Controllers\MockCheckoutController;
use Webkul\TabbyPayment\Http\Controllers\PaymentController;
use Webkul\TabbyPayment\Http\Controllers\PaymentNotificationController;

Route::group(['middleware' => ['web', 'currency', 'theme', 'locale', 'cart.buy_now']], function () {
    Route::controller(PaymentController::class)->prefix('tabbypayment')->group(function () {
        Route::get('redirect', 'redirect')->name('shop.tabbypayment.redirect');

        Route::get('success', 'success')->name('shop.tabbypayment.success');

        Route::get('failure', 'failure')->name('shop.tabbypayment.failure');

        Route::get('cancel', 'cancel')->name('shop.tabbypayment.cancel');
    });

    /**
     * Stands in for Tabby's hosted checkout page. Only reachable while mock
     * mode is on; the controller 404s otherwise.
     */
    Route::controller(MockCheckoutController::class)->prefix('tabbypayment/mock')->group(function () {
        Route::get('checkout', 'index')->name('shop.tabbypayment.mock.checkout');

        Route::post('checkout', 'outcome')->name('shop.tabbypayment.mock.outcome');

        Route::post('deliver', 'deliver')->name('shop.tabbypayment.mock.deliver');
    });
});

/**
 * Tabby posts here. Deliberately outside the `web` group, because a
 * server-to-server delivery carries no session and no CSRF token.
 */
Route::controller(PaymentNotificationController::class)->prefix('tabbypayment')->group(function () {
    Route::post('sandbox-notification', 'sandboxNotification')->name('shop.tabbypayment.notification_sandbox');

    Route::post('production-notification', 'productionNotification')->name('shop.tabbypayment.notification_production');
});
