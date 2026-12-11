<?php

use App\Http\Controllers\Disposals\DisposalController;
use Illuminate\Support\Facades\Route;

Route::prefix('disposals')->name('disposals.')->group(function () {
    Route::get('/', [DisposalController::class, 'index'])->name('index');
    Route::get('/create', [DisposalController::class, 'create'])->name('create');
    Route::post('/', [DisposalController::class, 'store'])->name('store');
    Route::get('/{disposal}', [DisposalController::class, 'show'])->name('show');
    Route::post('/{disposal}/request-recommendations', [DisposalController::class, 'requestRecommendations'])->name('request-recommendations');
    Route::post('/{disposal}/items/{item}/recommend', [DisposalController::class, 'recommendItem'])->name('items.recommend');
    Route::post('/{disposal}/submit', [DisposalController::class, 'submit'])->name('submit');
    Route::post('/{disposal}/finalize', [DisposalController::class, 'finalize'])->name('finalize');
    Route::get('/{disposal}/berita-acara', [DisposalController::class, 'beritaAcara'])->name('berita-acara');
    Route::get('/{disposal}/attachments/{attachment}', [DisposalController::class, 'downloadAttachment'])->name('attachments.download');
});
