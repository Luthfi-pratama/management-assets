<?php

use App\Http\Controllers\Assets\AssetAttachmentController;
use App\Http\Controllers\Assets\AssetController;
use App\Http\Controllers\Assets\AssetImportController;
use App\Http\Controllers\Assets\AssetLabelController;
use App\Http\Controllers\Assets\QrScanController;
use Illuminate\Support\Facades\Route;

/*
 * Sprint 02 — Assets, Excel import, QR labels, attachments, and QR scan.
 * Loaded inside the `auth` middleware group in routes/web.php.
 */

Route::get('/scan', [QrScanController::class, 'index'])->name('scan.index');
Route::get('/a/{code}', [QrScanController::class, 'resolve'])->where('code', '[^/]+')->name('assets.qr');

Route::prefix('assets')->name('assets.')->group(function (): void {
    Route::get('/', [AssetController::class, 'index'])->middleware('permission:asset.view')->name('index');
    Route::get('/search', [AssetController::class, 'search'])->middleware('permission:asset.view')->name('search');

    Route::get('/create', [AssetController::class, 'create'])->middleware('permission:asset.create')->name('create');
    Route::post('/', [AssetController::class, 'store'])->middleware('permission:asset.create')->name('store');

    Route::middleware('permission:asset.import')->prefix('import')->name('import.')->group(function (): void {
        Route::get('/', [AssetImportController::class, 'index'])->name('index');
        Route::get('/template', [AssetImportController::class, 'template'])->name('template');
        Route::post('/preview', [AssetImportController::class, 'preview'])->name('preview');
        Route::post('/{assetImport}/confirm', [AssetImportController::class, 'confirm'])->name('confirm');
    });

    Route::middleware('permission:asset.label_print')->prefix('labels')->name('labels.')->group(function (): void {
        Route::get('/', [AssetLabelController::class, 'index'])->name('index');
        Route::post('/', [AssetLabelController::class, 'store'])->name('store');
    });

    Route::get('/{asset}', [AssetController::class, 'show'])->middleware('permission:asset.view')->name('show');
    Route::get('/{asset}/photo', [AssetController::class, 'photo'])->middleware('permission:asset.view')->name('photo');
    Route::get('/{asset}/edit', [AssetController::class, 'edit'])->middleware('permission:asset.update')->name('edit');
    Route::put('/{asset}', [AssetController::class, 'update'])->middleware('permission:asset.update')->name('update');

    Route::post('/{asset}/validate', [AssetController::class, 'validateAsset'])->middleware('permission:asset.update')->name('validate');
    Route::post('/{asset}/cancel', [AssetController::class, 'cancel'])->middleware('permission:asset.cancel')->name('cancel');
    Route::post('/{asset}/technical-status', [AssetController::class, 'updateTechnical'])->middleware('permission:asset.update_technical')->name('technical-status');

    Route::post('/{asset}/attachments', [AssetAttachmentController::class, 'store'])->name('attachments.store');
});

Route::get('/attachments/{attachment}/download', [AssetAttachmentController::class, 'download'])->name('attachments.download');
