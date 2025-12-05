<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function showNotifications(Request $request)
    {
        $user = $request->user();

        $unread = $user->unreadNotifications->map(function ($notification) {
            return [
                'notification_id' => $notification->id, // UUID فريد
                'title' => $notification->data['title'] ?? null,
                'message' => $notification->data['message'] ?? null,
                'type' => $notification->data['type'] ?? null,
                'created_at' => $notification->created_at,
            ];
        });

        $read = $user->readNotifications()->limit(5)->get()->map(function ($notification) {
            return [
                'notification_id' => $notification->id,
                'title' => $notification->data['title'] ?? null,
                'message' => $notification->data['message'] ?? null,
                'type' => $notification->data['type'] ?? null,
                'read_at' => $notification->read_at,
                'created_at' => $notification->created_at,
            ];
        });

        return response()->json([
            'unread' => $unread,
            'read' => $read,
        ]);
    }

    public function markAsRead(Request $request, $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return response()->json(['success' => true]);
    }
}
