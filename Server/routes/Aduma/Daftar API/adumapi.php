<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    require __DIR__.'/Autentikasi/autentikasiapi.php';
    require __DIR__.'/Users/usersapi.php';
    require __DIR__.'/Pengaduan/pengaduanapi.php';
    require __DIR__.'/Instansi/instansiap.php';
});
