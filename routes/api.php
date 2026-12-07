<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\PassengerController;
use App\Http\Controllers\Api\V1\DriverController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\AdController;

Route::prefix('v1')->group(function () {
    // 1. Autenticação e Consulta Pública
    Route::get('/config/registration', [AuthController::class, 'registrationConfig']);
    Route::post('/auth/login', [AuthController::class, 'login'])->name('login');
    Route::post('/auth/register-passenger', [AuthController::class, 'registerPassenger']);
    Route::post('/auth/register-driver', [AuthController::class, 'registerDriver']);
    Route::post('/passenger/rides/estimate', [PassengerController::class, 'estimate']);
    Route::post('/rides/estimate', [PassengerController::class, 'estimate']);
    Route::post('/rides/request', [PassengerController::class, 'requestRide']);
    Route::get('/rides/active', [PassengerController::class, 'getActiveRide']);
    Route::get('/rides/{id}', [PassengerController::class, 'showRide'])->whereNumber('id');
    Route::post('/rides/{id}/cancel', [PassengerController::class, 'cancelRide']);
    Route::post('/rides/{id}/rate', [PassengerController::class, 'rateRide']);
    Route::get('/rides/{id}/messages', [PassengerController::class, 'getRideMessages']);
    Route::post('/rides/{id}/messages', [PassengerController::class, 'sendRideMessage']);

    // Campanhas Institucionais e Parceiros Locais (Ads)
    Route::get('/ads', [AdController::class, 'index']);
    Route::post('/ads/{id}/track', [AdController::class, 'track'])->whereNumber('id');

    // Pagamentos PIX (Asaas Sandbox / Produção)
    Route::post('/rides/{id}/pay-pix', [PaymentController::class, 'payPix']);
    Route::get('/rides/{id}/payment-status', [PaymentController::class, 'paymentStatus']);
    Route::post('/rides/{id}/simulate-pix-paid', [PaymentController::class, 'simulatePixPaid']);
    Route::post('/webhooks/asaas', [PaymentController::class, 'webhookAsaas']);

    // Módulo do Motorista (Simulação / Produção)
    Route::prefix('driver')->group(function () {
        Route::get('/profile', [DriverController::class, 'profile']);
        Route::post('/toggle-online', [DriverController::class, 'toggleOnline']);
        Route::post('/location', [DriverController::class, 'updateLocation']);
        Route::get('/rides/nearby', [DriverController::class, 'nearbyRides']);
        Route::get('/rides/active', [DriverController::class, 'activeRides']);
        Route::post('/rides/{id}/accept', [DriverController::class, 'acceptRide']);
        Route::post('/rides/{id}/arrived', [DriverController::class, 'notifyArrival']);
        Route::post('/rides/{id}/start', [DriverController::class, 'startRide']);
        Route::post('/rides/{id}/finish', [DriverController::class, 'finishRide']);
    });

    // 2. Rotas Protegidas via Bearer Token (Sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/drivers/nearby', [PassengerController::class, 'nearbyDrivers']);

        Route::prefix('passenger')->group(function () {
            Route::post('/rides/request', [PassengerController::class, 'requestRide']);
            Route::get('/rides/active', [PassengerController::class, 'getActiveRide']);
            Route::get('/drivers/nearby', [PassengerController::class, 'nearbyDrivers']);
        });
    });
});

