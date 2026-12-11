<?php

use App\Http\Controllers\Loans\LoanController;
use Illuminate\Support\Facades\Route;

Route::prefix('loans')->name('loans.')->group(function () {
    Route::get('/', [LoanController::class, 'index'])->name('index');
    Route::get('/create', [LoanController::class, 'create'])->name('create');
    Route::post('/', [LoanController::class, 'store'])->name('store');
    Route::get('/{loan}', [LoanController::class, 'show'])->name('show');
    Route::post('/{loan}/decide', [LoanController::class, 'decide'])->name('decide');
    Route::post('/{loan}/hand-over', [LoanController::class, 'handOver'])->name('hand-over');
    Route::post('/{loan}/confirm-return', [LoanController::class, 'confirmReturn'])->name('confirm-return');
    Route::post('/{loan}/cancel', [LoanController::class, 'cancel'])->name('cancel');
});
