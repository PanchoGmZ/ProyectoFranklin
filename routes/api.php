<?php

use App\Http\Controllers\Transport\BookingApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:60,1')->group(function (): void {
    Route::get('routes', [BookingApiController::class, 'routes']);
    Route::get('departures', [BookingApiController::class, 'departures']);
    Route::get('departures/{departure}/seats', [BookingApiController::class, 'seats'])->whereNumber('departure');

    Route::middleware(['web', 'auth:web', 'verified'])->group(function (): void {
        Route::get('reservations', [BookingApiController::class, 'reservations']);
        Route::get('reservations/{reference}', [BookingApiController::class, 'reservation'])->whereUuid('reference');
        Route::post('reservations', [BookingApiController::class, 'store'])->middleware('throttle:10,1');
        Route::post('reservations/{reference}/simulate-payment', [BookingApiController::class, 'simulate'])
            ->whereUuid('reference')->middleware('throttle:10,1');
    });
});
