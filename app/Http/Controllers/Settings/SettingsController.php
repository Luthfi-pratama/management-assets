<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\SettingsRequest;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Settings/Edit', [
            'definitions' => collect(Settings::definitions())
                ->map(fn (array $definition, string $key) => [...Arr::except($definition, ['default']), 'key' => $key])
                ->values(),
            'values' => Settings::all(),
            'sessionTimeoutMinutes' => (int) config('session.lifetime'),
        ]);
    }

    public function update(SettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            foreach (array_keys(Settings::definitions()) as $key) {
                $value = Settings::normalize($key, data_get($validated, $key));

                if (Settings::get($key) !== $value) {
                    Settings::set($key, $value);
                }
            }
        });

        return back()->with('success', 'Konfigurasi sistem berhasil disimpan.');
    }
}
