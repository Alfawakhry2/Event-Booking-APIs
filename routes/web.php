<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});


Route::get('/payment/success', function () {
    return response('Checkout completed. Check your booking status.');
});

Route::get('/payment/cancel', function () {
    return response('Checkout left. You can reopen it until expiry.');
});
