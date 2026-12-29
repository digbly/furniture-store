<?php

use Illuminate\Support\Facades\Route;
use Modules\Ecommerce\Http\Controllers\WebhookController;

/*
| Loaded without the `web` group: gateways send no session or CSRF token, and
| every request is authenticated by its signature.
*/
Route::prefix('ecommerce/webhooks')->name('ecommerce.webhooks.')->group(function () {
    Route::post('stripe/{method}', [WebhookController::class, 'stripe'])->name('stripe');
    Route::post('paypal/{method}', [WebhookController::class, 'paypal'])->name('paypal');
});
