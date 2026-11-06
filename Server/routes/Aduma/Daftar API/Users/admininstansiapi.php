<?php

use App\Http\Controllers\API\Users\AdminInstansiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:admin_pusat'])
    ->prefix('admin/admin-instansi')
    ->name('api.v1.admin.admin-instansi.')
    ->group(function (): void {
        Route::get('/', [AdminInstansiController::class, 'index'])->name('index');
        Route::post('/', [AdminInstansiController::class, 'store'])->name('store');
        Route::get('/{user}', [AdminInstansiController::class, 'show'])->name('show');
        Route::put('/{user}', [AdminInstansiController::class, 'update'])->name('update');
        Route::patch('/{user}', [AdminInstansiController::class, 'update'])->name('patch');
        Route::delete('/{user}', [AdminInstansiController::class, 'destroy'])->name('destroy');
    });
