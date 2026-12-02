<?php

namespace App\core\notification;

use App\Models\Notification;
use Carbon\Carbon;

class NotificationRepository implements NotificationInterface
{
    public function createNotification(array $data)
    {
        return Notification::create($data);
    }

    public function getNotificationsByUserId($receiverId)
    {
        return Notification::where('receiver_id', $receiverId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getNotificationsByArtistId($receiverId)
    {
        return Notification::where('receiver_id', $receiverId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function markAsRead($id)
    {
        $notification = Notification::findOrFail($id);
        $notification->eRead = true;
        $notification->read_at = Carbon::now('America/Los_Angeles');
        $notification->save();
        return $notification;
    }

    public function getUnreadCount($senderId = null, $receiverId = null)
    {
        $query = Notification::where('eRead', false);

        if ($senderId) {
            $query->where('sender_id', $senderId);
        }

        if ($receiverId) {
            $query->where('receiver_id', $receiverId);
        }

        return $query->count();
    }

    public function deleteNotification($id)
    {
        $notification = Notification::findOrFail($id);
        $notification->delete();
        return true;
    }

    public function deleteNotifications(array $ids)
    {
        Notification::whereIn('id', $ids)->delete();
        return true;
    }


}
