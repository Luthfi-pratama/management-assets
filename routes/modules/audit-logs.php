<?php

use App\Http\Controllers\AuditLogs\AuditLogController;
use Illuminate\Support\Facades\Route;

Route::prefix('audit-logs')->name('audit-logs.')->group(function () {
    Route::get('/', [AuditLogController::class, 'index'])->name('index');
    Route::get('/export', [AuditLogController::class, 'export'])->name('export');
});
