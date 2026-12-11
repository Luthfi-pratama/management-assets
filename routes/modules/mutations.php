<?php

use App\Http\Controllers\Mutations\MutationController;
use Illuminate\Support\Facades\Route;

Route::prefix('mutations')->name('mutations.')->group(function () {
    Route::get('/', [MutationController::class, 'index'])->name('index');
    Route::get('/create', [MutationController::class, 'create'])->name('create');
    Route::post('/', [MutationController::class, 'store'])->name('store');
    Route::get('/{mutation}', [MutationController::class, 'show'])->name('show');
    Route::post('/{mutation}/process', [MutationController::class, 'process'])->name('process');
    Route::post('/{mutation}/receive', [MutationController::class, 'receive'])->name('receive');
    Route::post('/{mutation}/cancel', [MutationController::class, 'cancel'])->name('cancel');
    Route::get('/{mutation}/berita-acara', [MutationController::class, 'beritaAcara'])->name('berita-acara');
});
