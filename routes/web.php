<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Root redirects to login or dashboard
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
});

// Dashboard
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth'])
    ->name('dashboard');

// Design system: SUPER_ADMIN only, non-production env only
Route::get('/design-system', function () {
    if (app()->environment('production')) {
        abort(403, 'Halaman Design System hanya dapat diakses pada lingkungan non-produksi.');
    }

    if (! auth()->user()?->hasRole('SUPER_ADMIN')) {
        abort(403, 'Halaman Design System hanya dapat diakses oleh SUPER_ADMIN.');
    }

    return Inertia::render('DesignSystem/Index');
})->middleware(['auth'])->name('design-system');

// Profile & Notification routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/notifications', [NotificationController::class, 'updatePreferences'])->name('profile.notifications.update');

    // Notifications endpoints
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread', [NotificationController::class, 'unread'])->name('notifications.unread');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');

    require __DIR__.'/modules/administration.php';
    require __DIR__.'/modules/assets.php';
    require __DIR__.'/modules/receipts.php';
    require __DIR__.'/modules/tickets.php';
    require __DIR__.'/modules/maintenance.php';
    require __DIR__.'/modules/approvals.php';
    require __DIR__.'/modules/mutations.php';
    require __DIR__.'/modules/loans.php';
    require __DIR__.'/modules/disposals.php';
    require __DIR__.'/modules/stock-opnames.php';
    require __DIR__.'/modules/contracts.php';
    require __DIR__.'/modules/reports.php';
    require __DIR__.'/modules/audit-logs.php';
});

require __DIR__.'/auth.php';
