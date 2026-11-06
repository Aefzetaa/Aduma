<?php

use App\Http\Controllers\API\Instansi\InstansiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:admin_pusat'])
    ->prefix('admin/instansi')
    ->name('api.v1.admin.instansi.')
    ->group(function (): void {
        Route::post('/', [InstansiController::class, 'store'])->name('store');
        Route::put('/{instansi}', [InstansiController::class, 'update'])->name('update');
        Route::patch('/{instansi}', [InstansiController::class, 'update'])->name('patch');
        Route::delete('/{instansi}', [InstansiController::class, 'destroy'])->name('destroy');
    });
