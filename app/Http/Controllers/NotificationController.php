<?php

namespace App\Http\Controllers;

use App\Support\NotificationUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $notifications = $user->notifications()
            ->latest()
            ->paginate(15);
        $openableNotificationIds = $notifications->getCollection()
            ->filter(fn (DatabaseNotification $notification): bool => NotificationUrl::isSafeInternal(
                $notification->data['url'] ?? null
            ))
            ->modelKeys();
        $unreadCount = $user->unreadNotifications()->count();

        return view('notifications.index', compact('notifications', 'openableNotificationIds', 'unreadCount'));
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        $this->userNotification($request, $notification)->markAsRead();

        return redirect()->route('notifications.index')->with('success', 'La notification a été marquée comme lue.');
    }

    public function unread(Request $request, string $notification): RedirectResponse
    {
        $this->userNotification($request, $notification)->markAsUnread();

        return redirect()->route('notifications.index')->with('success', 'La notification a été marquée comme non lue.');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->notifications()
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()->route('notifications.index')->with('success', 'Toutes vos notifications ont été marquées comme lues.');
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $userNotification = $this->userNotification($request, $notification);
        $url = $userNotification->data['url'] ?? null;

        if (! NotificationUrl::isSafeInternal($url)) {
            return redirect()->route('notifications.index')
                ->with('error', 'Le lien de cette notification n’est pas valide.');
        }

        $userNotification->markAsRead();

        return redirect()->to($url);
    }

    private function userNotification(Request $request, string $notification): DatabaseNotification
    {
        return $request->user()->notifications()
            ->whereKey($notification)
            ->firstOrFail();
    }
}
