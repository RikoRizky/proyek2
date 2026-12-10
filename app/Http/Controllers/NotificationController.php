<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if (! Schema::hasTable('notifications')) {
            return response()->json([
                'unread_count' => 0,
                'notifications' => [],
            ]);
        }

        $user = $request->user();

        if ($user && $user->isPerti()) {
            app(\App\Services\NotificationDispatcher::class)->syncPertiValidationNotifications($user);
        }

        $notifications = $user->notifications()
            ->latest()
            ->limit(15)
            ->get()
            ->map(function ($notif) {
                $data = is_array($notif->data) ? $notif->data : [];

                return [
                    'id' => $notif->id,
                    'read_at' => $notif->read_at?->toIso8601String(),
                    'is_unread' => $notif->read_at === null,
                    'created_human' => $notif->created_at?->diffForHumans() ?? 'Baru saja',
                    'event_type' => $data['event_type'] ?? 'info',
                    'title' => $data['title'] ?? 'Notifikasi',
                    'message' => $data['message'] ?? '',
                    'url' => $data['url'] ?? route('dashboard'),
                    'actor_name' => $data['actor_name'] ?? 'Sistem',
                    'status_badge' => $data['status_badge'] ?? 'info',
                    'notes' => $data['notes'] ?? null,
                    'module_name' => $data['module_name'] ?? null,
                ];
            })
            ->values();

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'notifications' => $notifications,
        ]);
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        if (! Schema::hasTable('notifications')) {
            return response()->json(['success' => true, 'unread_count' => 0]);
        }

        $notification = $request->user()
            ->notifications()
            ->where('id', $id)
            ->first();

        if ($notification && $notification->read_at === null) {
            $notification->markAsRead();
        }

        return response()->json([
            'success' => true,
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        if (Schema::hasTable('notifications')) {
            $request->user()->unreadNotifications->markAsRead();
        }

        return response()->json([
            'success' => true,
            'unread_count' => 0,
        ]);
    }
}
