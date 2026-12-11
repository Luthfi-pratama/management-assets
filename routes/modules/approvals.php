<?php

use App\Http\Controllers\Approvals\ApprovalController;
use Illuminate\Support\Facades\Route;

Route::prefix('approvals')->name('approvals.')->group(function () {
    Route::get('/', [ApprovalController::class, 'index'])->name('index');
    Route::post('/{approval}/decide', [ApprovalController::class, 'decide'])->name('decide');
});
