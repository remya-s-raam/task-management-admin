<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('api/v1/auth')
    ->controller(AuthController::class)
    ->group(function () {

        Route::post('/register', 'register')
            ->middleware('throttle:register');

        Route::post('/login', 'login')
            ->middleware('throttle:login');

        Route::post('/logout', 'logout')
            ->middleware('auth:web');
    });