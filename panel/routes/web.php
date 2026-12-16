<?php

use App\Http\Controllers\AppDownloadController;
use App\Http\Controllers\AppUsageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SubscriberController;
use Illuminate\Support\Facades\Route;

// Descarga de la app de Android (pública: el enlace va en cada informe por correo)
Route::get('/app', [AppDownloadController::class, 'show'])->name('app.download');
Route::view('/privacidad', 'app.privacy')->name('privacy');
Route::view('/terminos', 'app.terms')->name('terms');
Route::get('/app/NEOESTADO.apk', [AppDownloadController::class, 'apk'])->middleware('throttle:20,1')->name('app.apk');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/login/google', [AuthController::class, 'google'])->middleware('throttle:10,1')->name('login.google');
});

Route::middleware('auth')->group(function () {
    Route::redirect('/', '/subscribers');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/envios', [DeliveryController::class, 'index'])->name('deliveries.index');
    Route::get('/uso-app', [AppUsageController::class, 'index'])->name('app-usage.index');
    Route::resource('subscribers', SubscriberController::class)->except('show');
    Route::get('/subscribers/{subscriber}/payments', [PaymentController::class, 'index'])->name('subscribers.payments.index');
    Route::post('/subscribers/{subscriber}/payments', [PaymentController::class, 'store'])->name('subscribers.payments.store');
    Route::post('/subscribers/{subscriber}/send-now', [SubscriberController::class, 'sendNow'])->name('subscribers.send-now');
    Route::patch('/subscribers/{subscriber}/toggle', [SubscriberController::class, 'toggle'])->name('subscribers.toggle');
});
