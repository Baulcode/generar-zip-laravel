<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\ZipController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/archivos');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'create'])->name('login');
    Route::post('login', [AuthController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('archivos', [FileController::class, 'index'])->name('files.index');
    Route::post('archivos', [FileController::class, 'store'])->name('files.store');
    Route::delete('archivos/{file}', [FileController::class, 'destroy'])->name('files.destroy');

    Route::post('zip/descargar', [ZipController::class, 'download'])->name('zip.download');
    Route::post('zip/stream', [ZipController::class, 'stream'])->name('zip.stream');
    Route::post('zip/cola', [ZipController::class, 'queue'])->name('zip.queue');

    Route::get('mis-descargas', [ExportController::class, 'index'])->name('exports.index');
    Route::get('mis-descargas/estado', [ExportController::class, 'status'])->name('exports.status');
    Route::get('mis-descargas/{export}/descargar', [ExportController::class, 'download'])->name('exports.download');
    Route::delete('mis-descargas/{export}', [ExportController::class, 'destroy'])->name('exports.destroy');

    Route::middleware('can:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::post('usuarios/{user}/zip', [AdminController::class, 'zipUser'])->name('zip-user');
    });
});
