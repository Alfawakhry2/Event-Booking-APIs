<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\EventController;

Route::apiResource('events', EventController::class)
    ->only(['index', 'show'])
    // ->missing(function () {
    //     return response()->json([
    //         'message' => 'Event Not Exist'
    //     ], 404);
    // })
    ;

