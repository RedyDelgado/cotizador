<?php

use App\Http\Controllers\Api\App\AccountController;
use App\Http\Controllers\Api\App\AuthController;
use App\Http\Controllers\Api\BotController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\SubscriberController;
use Illuminate\Support\Facades\Route;

// Administración: token con la habilidad "subscribers" (php artisan panel:token NOMBRE --abilities=subscribers).
Route::middleware(['auth:sanctum', 'abilities:subscribers', 'throttle:120,1'])->group(function () {
    Route::apiResource('subscribers', SubscriberController::class)->names('api.subscribers');
    Route::patch('subscribers/{subscriber}/pause', [SubscriberController::class, 'pause']);
    Route::get('subscribers/{subscriber}/payments', [PaymentController::class, 'index']);
    Route::post('subscribers/{subscriber}/payments', [PaymentController::class, 'store']);
});

// Bot de Python: token con la habilidad "bot" (solo lee los perfiles activos y avisa lo que envió).
Route::prefix('bot')->middleware(['auth:sanctum', 'abilities:bot', 'throttle:60,1'])->group(function () {
    Route::get('profiles', [BotController::class, 'profiles']);
    Route::post('sent', [BotController::class, 'sent']);
    Route::post('delivery', [BotController::class, 'delivery']);
    Route::post('feed', [BotController::class, 'feed']);
    Route::get('snapshot', [BotController::class, 'snapshot']);
    Route::post('snapshot', [BotController::class, 'storeSnapshot']);
});

// App móvil del suscriptor: entra con su correo registrado (código por correo o Google) y recibe un token con la habilidad "app".
Route::prefix('app')->group(function () {
    Route::post('login/code', [AuthController::class, 'requestCode'])->middleware('throttle:5,1');
    Route::post('login/verify', [AuthController::class, 'verifyCode'])->middleware('throttle:10,1');
    Route::post('login/google', [AuthController::class, 'google'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'abilities:app', 'throttle:60,1'])->group(function () {
        Route::get('me', [AccountController::class, 'show']);
        Route::put('preferences', [AccountController::class, 'updatePreferences']);
        Route::get('feed', [AccountController::class, 'feed']);
        Route::get('regions', [AccountController::class, 'regions']);
        Route::post('device', [AccountController::class, 'registerDevice']);
        Route::delete('device', [AccountController::class, 'forgetDevice']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});
