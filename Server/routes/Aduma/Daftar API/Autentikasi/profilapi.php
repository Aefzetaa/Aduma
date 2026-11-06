<?php

use App\Http\Controllers\API\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

Route::get('auth/me', [AuthenticatedSessionController::class, 'show'])
    ->middleware('auth:sanctum')
    ->name('api.v1.auth.me');
