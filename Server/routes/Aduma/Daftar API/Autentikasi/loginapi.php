<?php

use App\Http\Controllers\API\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

Route::post('auth/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('api.v1.auth.login');
