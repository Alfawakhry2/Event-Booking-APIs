<?php

use App\Http\Controllers\Api\Admin\BookingController;
use App\Http\Controllers\Api\Admin\CategoryController;
use App\Http\Controllers\Api\Admin\EventController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', fn () => response()->json([
    'message' => 'Welcome Admin',
]));



Route::apiResource('categories' , CategoryController::class);
Route::apiResource('events' , EventController::class);
Route::apiResource('bookings', BookingController::class)
    ->only(['index', 'show']);
