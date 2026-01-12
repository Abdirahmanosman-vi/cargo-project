<?php
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../utils/response.php';

class NotificationController {
    private $notificationModel;

    public function __construct() {
        $this->notificationModel = new Notification();
    }

    public function index() {
        $user = authenticate();

        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 50;
        $offset = ($page - 1) * $limit;

        $notifications = $this->notificationModel->getAll($user['user_id'], $limit, $offset);
        $unreadCount = $this->notificationModel->getUnreadCount($user['user_id']);

        Response::success('Notifications retrieved', [
            'notifications' => $notifications,
            'unread_count' => $unreadCount
        ]);
    }

    public function markAsRead($id) {
        $user = authenticate();

        $this->notificationModel->markAsRead($id, $user['user_id']);
        Response::success('Notification marked as read');
    }
}
