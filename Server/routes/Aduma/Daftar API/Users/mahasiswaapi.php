<?php

use App\Http\Controllers\API\Users\MahasiswaController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:admin_pusat'])
    ->prefix('admin/mahasiswa')
    ->name('api.v1.admin.mahasiswa.')
    ->group(function (): void {
        Route::get('/', [MahasiswaController::class, 'index'])->name('index');
        Route::post('/', [MahasiswaController::class, 'store'])->name('store');
        Route::get('/{user}', [MahasiswaController::class, 'show'])->name('show');
        Route::put('/{user}', [MahasiswaController::class, 'update'])->name('update');
        Route::patch('/{user}', [MahasiswaController::class, 'update'])->name('patch');
        Route::delete('/{user}', [MahasiswaController::class, 'destroy'])->name('destroy');
    });
