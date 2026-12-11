<?php

namespace App\Http\Controllers;

use App\Enums\NotificationType;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'status' => session('status'),
            'notificationTypes' => collect(NotificationType::cases())->map(fn ($t) => [
                'value' => $t->value,
                'label' => $t->label(),
            ])->values(),
            'notificationPreferences' => $request->user()->notification_preferences ?? [],
        ]);
    }

    /**
     * Update the user's profile information.
     *
     * Akun tidak dapat dihapus sendiri; penonaktifan dilakukan Super Admin (Sprint 01).
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated())->save();

        return Redirect::route('profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }
}
