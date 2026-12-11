<?php

use App\Http\Controllers\Reports\ReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [ReportController::class, 'index'])->name('index');
    Route::get('/download-queued/{file}', [ReportController::class, 'downloadQueued'])->name('download-queued');
    Route::get('/{type}', [ReportController::class, 'show'])->name('show');
    Route::get('/{type}/export', [ReportController::class, 'export'])->name('export');
});
