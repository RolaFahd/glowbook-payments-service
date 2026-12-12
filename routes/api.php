<?php

use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

// Every route needs a valid token (checked against the Users service).
// Beautician has no payment access, so the role middleware returns 403 for that role.
Route::middleware('users.auth')->group(function () {

    Route::middleware('role:admin')->group(function () {
        Route::get('payments/revenue', [PaymentController::class, 'revenue']); // keep before payments/{payment}
        Route::post('payments/{payment}/refund', [PaymentController::class, 'refund']);
    });

    Route::middleware('role:customer,admin')->group(function () {
        Route::get('payments', [PaymentController::class, 'index']);
        Route::get('payments/{payment}', [PaymentController::class, 'show']);
        Route::patch('payments/{payment}/pay', [PaymentController::class, 'pay']);
        Route::patch('payments/{payment}/cancel', [PaymentController::class, 'cancel']);
    });

    Route::post('payments', [PaymentController::class, 'store'])->middleware('role:customer');
});
