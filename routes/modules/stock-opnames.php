<?php

use App\Http\Controllers\StockOpnames\StockOpnameController;
use Illuminate\Support\Facades\Route;

Route::prefix('stock-opnames')->name('stock-opnames.')->group(function () {
    Route::get('/', [StockOpnameController::class, 'index'])->name('index');
    Route::get('/create', [StockOpnameController::class, 'create'])->name('create');
    Route::post('/', [StockOpnameController::class, 'store'])->name('store');
    Route::get('/{stockOpname}', [StockOpnameController::class, 'show'])->name('show');
    Route::post('/{stockOpname}/start', [StockOpnameController::class, 'start'])->name('start');
    Route::get('/{stockOpname}/scan', [StockOpnameController::class, 'scan'])->name('scan');
    Route::post('/{stockOpname}/check', [StockOpnameController::class, 'check'])->name('check');
    Route::post('/{stockOpname}/findings', [StockOpnameController::class, 'storeFinding'])->name('findings.store');
    Route::post('/{stockOpname}/reconcile', [StockOpnameController::class, 'reconcile'])->name('reconcile');
    Route::post('/{stockOpname}/items/{item}/follow-up', [StockOpnameController::class, 'followUp'])->name('items.follow-up');
    Route::post('/{stockOpname}/close', [StockOpnameController::class, 'close'])->name('close');
    Route::post('/{stockOpname}/sign', [StockOpnameController::class, 'sign'])->name('sign');
    Route::get('/{stockOpname}/berita-acara', [StockOpnameController::class, 'beritaAcara'])->name('berita-acara');
    Route::get('/{stockOpname}/export', [StockOpnameController::class, 'exportExcel'])->name('export');
});
