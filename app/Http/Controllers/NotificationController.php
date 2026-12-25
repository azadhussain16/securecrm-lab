<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * In-app notifications. All queries go through the authenticated user's own
 * notifications relation, so users can only see or modify their own.
 */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter');

        $notifications = $request->user()->notifications()
            ->when($filter === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->latest()->paginate(20)->withQueryString();

        return view('notifications.index', [
            'notifications' => $notifications,
            'filter' => $filter,
            'unreadCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function read(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;
        // Only follow same-application links.
        if ($url && ! str_starts_with($url, url('/'))) {
            $url = null;
        }

        return $this->respond($request, 'Notification marked as read.', $request->expectsJson() ? null : ($url ?? route('notifications.index')));
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $this->respond($request, 'All notifications marked as read.');
    }
}
