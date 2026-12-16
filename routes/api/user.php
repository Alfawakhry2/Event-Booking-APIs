<?php

use App\Http\Controllers\Api\User\BookingController;
use App\Http\Controllers\Api\User\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('bookings', [BookingController::class, 'index']);
Route::post('bookings', [BookingController::class, 'store'])
    ->middleware('emailVerified')
;
Route::get('bookings/{id}', [BookingController::class, 'show'])
    ->whereNumber('id');
Route::post('bookings/{id}/cancel', [BookingController::class, 'cancel'])
    ->whereNumber('id');


Route::post('bookings/{id}/checkout', [PaymentController::class, 'checkout'])
    ->whereNumber('id')
    ->middleware(['emailVerified', 'throttle:10,1']);
