<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChangeRequestController;
use App\Http\Controllers\PaymentQrController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SeatController;
use App\Http\Controllers\StayController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);


Route::get('/time', fn () => response()->json(['now' => (int) round(microtime(true) * 1000)]));
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/seats', [SeatController::class, 'index']);
    Route::get('/rates', [SeatController::class, 'rates']);

    Route::post('/seats/{seat}/reserve', [ReservationController::class, 'store']);
    Route::post('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel']);

    Route::post('/stays', [StayController::class, 'store']);
    Route::post('/stays/{stay}/end', [StayController::class, 'end']);
    Route::post('/stays/{stay}/pay', [StayController::class, 'pay']);
    Route::post('/stays/{stay}/cancel', [StayController::class, 'cancel']);

    Route::get('/sales', [SaleController::class, 'index']);
    Route::get('/change-requests', [ChangeRequestController::class, 'index']);
    Route::post('/change-requests', [ChangeRequestController::class, 'store']);
    Route::post('/change-requests/{changeRequest}/decide', [ChangeRequestController::class, 'decide']);

    // GCash QR: staff read the active one, only the owner manages them
    Route::get('/payment-qr/active', [PaymentQrController::class, 'active']);
    Route::get('/payment-qrs', [PaymentQrController::class, 'index']);
    Route::get('/payment-qrs/{paymentQr}', [PaymentQrController::class, 'show']);
    Route::post('/payment-qrs', [PaymentQrController::class, 'store']);
    Route::post('/payment-qrs/{paymentQr}/activate', [PaymentQrController::class, 'activate']);

    Route::post('/seats', [SeatController::class, 'store']);
    Route::put('/seats/{seat}', [SeatController::class, 'update']);
    Route::delete('/seats/{seat}', [SeatController::class, 'destroy']);
    Route::put('/rates', [SeatController::class, 'updateRates']);

    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::put('/users/{user}', [UserController::class, 'update']);

    Route::get('/reports/today', [ReportController::class, 'today']);
    Route::get('/reports/daily', [ReportController::class, 'daily']);
});
