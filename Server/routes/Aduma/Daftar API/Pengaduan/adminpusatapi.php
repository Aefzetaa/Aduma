<?php

use App\Http\Controllers\API\Pengaduan\AdminPusatPengaduanController;
use Illuminate\Support\Facades\Route;

Route::get('admin/pengaduan', [AdminPusatPengaduanController::class, 'index'])
    ->middleware(['auth:sanctum', 'role:admin_pusat'])
    ->name('api.v1.admin.pengaduan.index');
