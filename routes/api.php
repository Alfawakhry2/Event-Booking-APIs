<?php

use App\Http\Controllers\Api\StripeWebhookController;
use App\Http\Middleware\IsAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');



// for auth routes
Route::prefix('auth')
    ->group(__DIR__.'/api/auth.php');

// for admin routes
Route::prefix('admin')->middleware(['auth:sanctum' ,'isAdmin'])
    ->group(__DIR__.'/api/admin.php');

Route::middleware('auth:sanctum')
    ->group(__DIR__.'/api/events.php');


Route::middleware('auth:sanctum')
    ->group(__DIR__.'/api/user.php');

Route::post('stripe/webhook', [
    StripeWebhookController::class,
    'handle'
]);
