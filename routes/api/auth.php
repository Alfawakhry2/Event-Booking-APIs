<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmailVerificationController;
use Illuminate\Support\Facades\Route;

Route::controller(AuthController::class)->group(function () {

    Route::post('register', 'register')
        ->middleware('throttle:5,1');

    Route::post('login', 'login')
        ->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {

        Route::get('profile', 'profile');

        Route::post('logout', 'logout');

        Route::post('logout-all', 'logoutAll');
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('send-otp', [EmailVerificationController::class, 'send']);

    Route::post('verify-otp', [EmailVerificationController::class, 'verify']);
});
