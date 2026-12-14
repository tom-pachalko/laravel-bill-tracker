<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SubscriptionExportController;
use App\Http\Controllers\SubscriptionImportController;
use App\Http\Controllers\SubscriptionPaymentController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return view('landing');
})->name('home');

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('subscriptions/export', SubscriptionExportController::class)
        ->name('subscriptions.export');

    Route::post('subscriptions/import', SubscriptionImportController::class)
        ->name('subscriptions.import');

    Route::resource('subscriptions', SubscriptionController::class)
        ->except(['show']);

    Route::post('subscriptions/{subscription}/restore', [SubscriptionController::class, 'restore'])
        ->withTrashed()
        ->name('subscriptions.restore');

    Route::post('subscriptions/{subscription}/payments', [SubscriptionPaymentController::class, 'store'])
        ->name('subscriptions.payments.store');

    Route::resource('tags', TagController::class)
        ->except(['show']);
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
