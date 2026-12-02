<?php

namespace App\core\notification;

interface NotificationInterface
{
    public function createNotification(array $data);
    public function getNotificationsByUserId($receiverId);
    public function getNotificationsByArtistId($receiverId);
    public function markAsRead($id);
    public function getUnreadCount($senderId = null, $receiverId = null);
    public function deleteNotification($id);
    public function deleteNotifications(array $ids);
}
