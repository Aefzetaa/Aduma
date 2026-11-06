<?php

use App\Http\Controllers\API\Instansi\InstansiController;
use Illuminate\Support\Facades\Route;

Route::get('instansi', [InstansiController::class, 'index'])
    ->middleware(['auth:sanctum', 'role:mahasiswa,admin_instansi,admin_pusat'])
    ->name('api.v1.instansi.index');
Route::get('instansi/{instansi}', [InstansiController::class, 'show'])
    ->middleware(['auth:sanctum', 'role:mahasiswa,admin_instansi,admin_pusat'])
    ->name('api.v1.instansi.show');
