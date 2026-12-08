<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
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
Route::get('/dashboard', function () {
    return Inertia::render('Dashboard/Index');
})->middleware(['auth'])->name('dashboard');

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

    // Notifications endpoints
    Route::get('/notifications/unread', function (Request $request) {
        return response()->json([
            'notifications' => $request->user()->unreadNotifications()->take(10)->get(),
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    })->name('notifications.unread');

    Route::post('/notifications/{id}/read', function (Request $request, string $id) {
        $notification = $request->user()->notifications()->where('id', $id)->first();
        if ($notification) {
            $notification->markAsRead();
        }

        return back();
    })->name('notifications.mark-read');

    Route::post('/notifications/mark-all-read', function (Request $request) {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    })->name('notifications.mark-all-read');

    require __DIR__.'/modules/administration.php';
    require __DIR__.'/modules/assets.php';
    require __DIR__.'/modules/receipts.php';
});

require __DIR__.'/auth.php';
