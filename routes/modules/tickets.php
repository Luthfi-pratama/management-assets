<?php

use App\Http\Controllers\Tickets\TicketController;
use Illuminate\Support\Facades\Route;

Route::prefix('tickets')->name('tickets.')->group(function () {
    Route::get('/', [TicketController::class, 'index'])->name('index');
    Route::get('/create', [TicketController::class, 'create'])->name('create');
    Route::post('/', [TicketController::class, 'store'])->name('store');
    Route::get('/{ticket}', [TicketController::class, 'show'])->name('show');
    Route::post('/{ticket}/claim', [TicketController::class, 'claim'])->name('claim');
    Route::post('/{ticket}/assign', [TicketController::class, 'assign'])->name('assign');
    Route::post('/{ticket}/start', [TicketController::class, 'start'])->name('start');
    Route::post('/{ticket}/work', [TicketController::class, 'updateWork'])->name('work');
    Route::post('/{ticket}/complete', [TicketController::class, 'complete'])->name('complete');
    Route::post('/{ticket}/confirm', [TicketController::class, 'confirm'])->name('confirm');
    Route::post('/{ticket}/reopen', [TicketController::class, 'reopen'])->name('reopen');
    Route::post('/{ticket}/cancel', [TicketController::class, 'cancel'])->name('cancel');
    Route::get('/{ticket}/attachments/{attachment}', [TicketController::class, 'downloadAttachment'])->name('attachments.download');
});
