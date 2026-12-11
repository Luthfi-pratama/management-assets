<?php

namespace App\Http\Controllers\Notifications;

use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $filter = (string) $request->string('filter', 'all');

        $query = $user->notifications();
        if ($filter === 'unread') {
            $query->whereNull('read_at');
        }

        $paginator = $query
            ->paginate(20)
            ->withQueryString()
            ->through(fn ($n) => [
                'id' => $n->id,
                'type' => $n->data['type'] ?? '',
                'title' => $n->data['title'] ?? 'Notifikasi',
                'body' => $n->data['body'] ?? '',
                'url' => $n->data['url'] ?? null,
                'icon' => $n->data['icon'] ?? 'Bell',
                'variant' => $n->data['variant'] ?? 'info',
                'read_at' => $n->read_at?->toIso8601String(),
                'created_at' => $n->created_at?->toIso8601String(),
                'created_at_human' => $n->created_at?->diffForHumans(),
            ]);

        return Inertia::render('Notifications/Index', [
            'notifications' => $paginator,
            'filter' => $filter,
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    public function unread(Request $request): JsonResponse
    {
        $user = $request->user();

        $items = $user->unreadNotifications()
            ->take(10)
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'data' => $n->data,
                'read_at' => $n->read_at?->toIso8601String(),
                'created_at' => $n->created_at?->toIso8601String(),
                'created_at_human' => $n->created_at?->diffForHumans(),
            ]);

        return response()->json([
            'notifications' => $items,
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markRead(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->first();
        if (! $notification) {
            abort(404);
        }

        $notification->markAsRead();

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'preferences' => ['required', 'array'],
        ]);

        $allowedTypes = array_map(fn ($t) => $t->value, NotificationType::cases());
        $clean = [];

        foreach ($validated['preferences'] as $type => $setting) {
            if (in_array($type, $allowedTypes, true)) {
                $clean[$type] = [
                    'email' => (bool) ($setting['email'] ?? false),
                ];
            }
        }

        $request->user()->forceFill(['notification_preferences' => $clean])->save();

        return back()->with('success', 'Preferensi notifikasi berhasil diperbarui.');
    }
}
