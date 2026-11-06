<?php

use App\Http\Controllers\API\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

Route::delete('auth/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth:sanctum')
    ->name('api.v1.auth.logout');
