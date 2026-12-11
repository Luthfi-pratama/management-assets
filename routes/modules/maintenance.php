<?php

use App\Http\Controllers\Maintenance\MaintenanceController;
use App\Http\Controllers\Maintenance\PmChecklistTemplateController;
use Illuminate\Support\Facades\Route;

Route::prefix('maintenance')->name('maintenance.')->group(function () {
    Route::get('/', [MaintenanceController::class, 'index'])->name('index');
    Route::get('/schedules/create', [MaintenanceController::class, 'createSchedule'])->name('schedules.create');
    Route::post('/schedules', [MaintenanceController::class, 'storeSchedule'])->name('schedules.store');
    Route::post('/schedules/bulk', [MaintenanceController::class, 'bulkStoreSchedule'])->name('schedules.bulk');
    Route::put('/schedules/{schedule}', [MaintenanceController::class, 'updateSchedule'])->name('schedules.update');

    Route::get('/records/create', [MaintenanceController::class, 'createRecord'])->name('records.create');
    Route::post('/records', [MaintenanceController::class, 'storeRecord'])->name('records.store');
    Route::get('/records/{record}/certificates/{attachment}', [MaintenanceController::class, 'downloadCertificate'])->name('certificates.download');

    Route::post('/templates', [PmChecklistTemplateController::class, 'store'])->name('templates.store');
    Route::put('/templates/{template}', [PmChecklistTemplateController::class, 'update'])->name('templates.update');
    Route::post('/templates/{template}/toggle', [PmChecklistTemplateController::class, 'toggle'])->name('templates.toggle');
});
