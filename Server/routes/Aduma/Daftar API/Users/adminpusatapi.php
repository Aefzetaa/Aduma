<?php

use App\Http\Controllers\API\Users\AdminPusatController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:admin_pusat'])
    ->prefix('admin/admin-pusat')
    ->name('api.v1.admin.admin-pusat.')
    ->group(function (): void {
        Route::get('/', [AdminPusatController::class, 'index'])->name('index');
        Route::post('/', [AdminPusatController::class, 'store'])->name('store');
        Route::get('/{user}', [AdminPusatController::class, 'show'])->name('show');
        Route::put('/{user}', [AdminPusatController::class, 'update'])->name('update');
        Route::patch('/{user}', [AdminPusatController::class, 'update'])->name('patch');
        Route::delete('/{user}', [AdminPusatController::class, 'destroy'])->name('destroy');
    });
