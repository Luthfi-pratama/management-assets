<?php

use App\Http\Controllers\Contracts\ServiceContractController;
use Illuminate\Support\Facades\Route;

Route::prefix('contracts')->name('contracts.')->group(function () {
    Route::get('/', [ServiceContractController::class, 'index'])->name('index');
    Route::get('/create', [ServiceContractController::class, 'create'])->name('create');
    Route::post('/', [ServiceContractController::class, 'store'])->name('store');
    Route::get('/{contract}', [ServiceContractController::class, 'show'])->name('show');
    Route::get('/{contract}/edit', [ServiceContractController::class, 'edit'])->name('edit');
    Route::put('/{contract}', [ServiceContractController::class, 'update'])->name('update');
    Route::get('/{contract}/attachments/{attachment}', [ServiceContractController::class, 'downloadAttachment'])->name('attachments.download');
});
