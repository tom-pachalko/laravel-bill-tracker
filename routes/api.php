<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\SubscriptionPaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Token-authenticated JSON API (Laravel Sanctum). Prefix: /api
|
*/

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    Route::apiResource('subscriptions', SubscriptionController::class)
        ->names('api.subscriptions');

    Route::post('subscriptions/{subscription}/payments', [SubscriptionPaymentController::class, 'store'])
        ->name('api.subscriptions.payments.store');
});
