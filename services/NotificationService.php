
<?php

/**
 * NOTIFICATION SERVICE
 * Business Logic Layer
 *
 * Handles notification validation and processing.
 */

require_once __DIR__ . '/../repositories/NotificationRepository.php';

class NotificationService
{
    private NotificationRepository $notificationRepository;

    private array $allowedTypes = [
        'success',
        'warning',
        'info',
        'reminder',
        'danger'
    ];

    public function __construct(
        NotificationRepository $notificationRepository
    ) {
        $this->notificationRepository = $notificationRepository;
    }

    /**
     * Retrieve all notifications.
     */
    public function getAllNotifications(): array
    {
        return $this->notificationRepository->getAll();
    }

    /**
     * Retrieve notifications belonging to a user,
     * including shared notifications.
     */
    public function getUserNotifications(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        return $this->notificationRepository->getByUserId($userId);
    }

    /**
     * Retrieve unread notifications for a user.
     */
    public function getUnreadNotifications(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        return $this->notificationRepository->getUnread($userId);
    }

    /**
     * Count unread notifications for a user.
     */
    public function countUnreadNotifications(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        return $this->notificationRepository->countUnread($userId);
    }

    /**
     * Create a notification.
     *
     * Set user_id to null for a shared notification.
     */
    public function createNotification(array $data): array
    {
        $title = trim($data['title'] ?? '');
        $message = trim($data['message'] ?? '');
        $type = strtolower(trim($data['type'] ?? 'info'));

        if ($title === '') {
            return [
                'success' => false,
                'message' => 'Notification title is required.'
            ];
        }

        if ($message === '') {
            return [
                'success' => false,
                'message' => 'Notification message is required.'
            ];
        }

        if (!in_array($type, $this->allowedTypes, true)) {
            return [
                'success' => false,
                'message' => 'Invalid notification type.'
            ];
        }

        $userId = $data['user_id'] ?? null;
        $eventId = $data['event_id'] ?? null;

        if (
            $userId !== null &&
            (!filter_var($userId, FILTER_VALIDATE_INT) || (int) $userId <= 0)
        ) {
            return [
                'success' => false,
                'message' => 'Invalid notification recipient.'
            ];
        }

        if (
            $eventId !== null &&
            (!filter_var($eventId, FILTER_VALIDATE_INT) || (int) $eventId <= 0)
        ) {
            return [
                'success' => false,
                'message' => 'Invalid event reference.'
            ];
        }

        try {
            $notificationId = $this->notificationRepository->create([
                'user_id' => $userId !== null ? (int) $userId : null,
                'event_id' => $eventId !== null ? (int) $eventId : null,
                'title' => $title,
                'message' => $message,
                'type' => $type
            ]);

            return [
                'success' => true,
                'message' => 'Notification created successfully.',
                'notification_id' => $notificationId
            ];

        } catch (PDOException $e) {
            error_log('Notification creation error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to create notification.'
            ];
        }
    }

    /**
     * Mark one notification as read.
     */
    public function markAsRead(
        int $notificationId,
        int $userId
    ): array {
        if ($notificationId <= 0 || $userId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid notification information.'
            ];
        }

        try {
            $updated = $this->notificationRepository->markAsRead(
                $notificationId,
                $userId
            );

            return [
                'success' => $updated,
                'message' => $updated
                    ? 'Notification marked as read.'
                    : 'Notification could not be updated.'
            ];

        } catch (PDOException $e) {
            error_log('Mark notification read error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to update notification.'
            ];
        }
    }

    /**
     * Mark all of a user's notifications as read.
     */
    public function markAllAsRead(int $userId): array
    {
        if ($userId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid user.'
            ];
        }

        try {
            $updated = $this->notificationRepository->markAllAsRead($userId);

            return [
                'success' => $updated,
                'message' => $updated
                    ? 'Notifications marked as read.'
                    : 'Unable to update notifications.'
            ];

        } catch (PDOException $e) {
            error_log('Mark all notifications read error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to update notifications.'
            ];
        }
    }

    /**
     * Delete a notification belonging to a user.
     */
    public function deleteNotification(
        int $notificationId,
        int $userId
    ): array {
        if ($notificationId <= 0 || $userId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid notification information.'
            ];
        }

        try {
            $deleted = $this->notificationRepository->delete(
                $notificationId,
                $userId
            );

            return [
                'success' => $deleted,
                'message' => $deleted
                    ? 'Notification deleted successfully.'
                    : 'Notification could not be deleted.'
            ];

        } catch (PDOException $e) {
            error_log('Notification deletion error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to delete notification.'
            ];
        }
    }
}
