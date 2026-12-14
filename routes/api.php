<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Token-authenticated JSON API (Laravel Sanctum). Prefix: /api
|
*/

Route::middleware('auth:sanctum')->group(function (): void {
    //
});
