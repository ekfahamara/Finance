<?php

use App\Http\Controllers\CollectingGajiPdfController;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

/*
 * Route preview & download PDF Collecting Gaji.
 * Middleware 'web' sudah menyertakan session; Filament\Authenticate
 * memastikan guard yang dipakai sama persis dengan panel /admin,
 * sehingga user yang sudah login ke Filament langsung bisa mengakses
 * endpoint ini dari tab baru tanpa diminta login ulang.
 */
Route::middleware(['web', Authenticate::class])->group(function () {
    Route::get('/admin/collecting-gaji/preview-pdf', [CollectingGajiPdfController::class, 'preview'])
        ->name('collecting-gaji.preview-pdf');

    Route::get('/admin/collecting-gaji/download-pdf', [CollectingGajiPdfController::class, 'download'])
        ->name('collecting-gaji.download-pdf');
});
