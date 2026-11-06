<?php

use App\Http\Controllers\API\Pengaduan\MahasiswaPengaduanController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:mahasiswa'])
    ->prefix('pengaduan')
    ->name('api.v1.pengaduan.')
    ->group(function (): void {
        Route::get('/', [MahasiswaPengaduanController::class, 'index'])->name('index');
        Route::post('/', [MahasiswaPengaduanController::class, 'store'])->name('store');
        Route::get('/{pengaduan}', [MahasiswaPengaduanController::class, 'show'])->name('show');
        Route::put('/{pengaduan}', [MahasiswaPengaduanController::class, 'update'])->name('update');
        Route::patch('/{pengaduan}', [MahasiswaPengaduanController::class, 'update'])->name('patch');
        Route::delete('/{pengaduan}', [MahasiswaPengaduanController::class, 'destroy'])->name('destroy');
    });
