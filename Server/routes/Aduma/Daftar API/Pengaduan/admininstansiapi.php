<?php

use App\Http\Controllers\API\Pengaduan\AdminInstansiPengaduanController;
use Illuminate\Support\Facades\Route;

Route::get('instansi/pengaduan', [AdminInstansiPengaduanController::class, 'index'])
    ->middleware(['auth:sanctum', 'role:admin_instansi'])
    ->name('api.v1.instansi.pengaduan.index');
