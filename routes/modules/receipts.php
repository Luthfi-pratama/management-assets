<?php

use App\Http\Controllers\Receipts\AssetReceiptController;
use Illuminate\Support\Facades\Route;

/*
 * Sprint 03 — Asset receipts (BAST), function testing, and unit placement confirmation.
 * Loaded inside the `auth` middleware group in routes/web.php.
 */

Route::prefix('receipts')->name('receipts.')->group(function (): void {
    Route::get('/', [AssetReceiptController::class, 'index'])->middleware('permission:receipt.view')->name('index');
    Route::get('/create', [AssetReceiptController::class, 'create'])->middleware('permission:receipt.manage')->name('create');
    Route::post('/', [AssetReceiptController::class, 'store'])->middleware('permission:receipt.manage')->name('store');

    Route::get('/{receipt}', [AssetReceiptController::class, 'show'])->middleware('permission:receipt.view')->name('show');
    Route::get('/{receipt}/edit', [AssetReceiptController::class, 'edit'])->middleware('permission:receipt.manage')->name('edit');
    Route::put('/{receipt}', [AssetReceiptController::class, 'update'])->middleware('permission:receipt.manage')->name('update');

    Route::post('/{receipt}/submit', [AssetReceiptController::class, 'submit'])->middleware('permission:receipt.manage')->name('submit');
    Route::post('/{receipt}/bast', [AssetReceiptController::class, 'uploadBast'])->middleware('permission:receipt.manage')->name('bast');

    Route::post('/{receipt}/items/{item}/function-test', [AssetReceiptController::class, 'functionTest'])
        ->middleware('permission:receipt.function_test')
        ->name('items.function-test');

    Route::post('/{receipt}/items/{item}/confirm', [AssetReceiptController::class, 'confirmItem'])
        ->middleware('permission:receipt.confirm')
        ->name('items.confirm');

    Route::post('/{receipt}/items/{item}/return', [AssetReceiptController::class, 'returnItem'])
        ->middleware('permission:receipt.manage')
        ->name('items.return');
});
