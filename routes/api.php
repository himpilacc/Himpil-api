<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\SeatController;
use App\Http\Controllers\StayController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/seats', [SeatController::class, 'index']);
    Route::get('/rates', [SeatController::class, 'rates']);

    Route::post('/seats/{seat}/reserve', [ReservationController::class, 'store']);
    Route::post('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel']);

    Route::post('/stays', [StayController::class, 'store']);
    Route::post('/stays/{stay}/end', [StayController::class, 'end']);
    Route::post('/stays/{stay}/pay', [StayController::class, 'pay']);
    Route::post('/stays/{stay}/cancel', [StayController::class, 'cancel']);

    Route::get('/reports/today', [ReportController::class, 'today']);
    Route::get('/reports/daily', [ReportController::class, 'daily']);
});
