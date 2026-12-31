<?php

use App\Http\Controllers\Api\V1\Callback\DigiflazzController;
use App\Http\Controllers\Api\V1\Callback\KaseraController;
use App\Http\Controllers\Api\V1\Callback\MidtransController;
use Illuminate\Support\Facades\Route;

// Callback URL for Midtrans
Route::post('/midtrans/callback', [MidtransController::class, 'callback'])->middleware('throttle:120,1')->name('midtrans.callback');

// Callback URL for Kasera Pay
Route::post('/kasera/callback', [KaseraController::class, 'callback'])->middleware('throttle:120,1')->name('kasera.callback');

// Callback URL for Digiflazz
Route::post('/digiflazz/callback', [DigiflazzController::class, 'callback'])->middleware('throttle:120,1')->name('digiflazz.callback');
