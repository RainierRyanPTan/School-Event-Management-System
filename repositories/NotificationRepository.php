
<?php

/**
 * NOTIFICATION REPOSITORY
 * Data Access Layer
 *
 * Handles database operations for notifications.
 */

class NotificationRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Retrieve all notifications.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                n.*,
                e.title AS event_title,
                u.username
            FROM notifications n
            LEFT JOIN events e ON n.event_id = e.id
            LEFT JOIN users u ON n.user_id = u.id
            ORDER BY n.created_at DESC
        ";

        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * Retrieve notifications for one user.
     */
    public function getByUserId(int $userId): array
    {
        $sql = "
            SELECT
                n.*,
                e.title AS event_title
            FROM notifications n
            LEFT JOIN events e ON n.event_id = e.id
            WHERE n.user_id = :user_id
               OR n.user_id IS NULL
            ORDER BY n.created_at DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }

    /**
     * Retrieve unread notifications for one user.
     */
    public function getUnread(int $userId): array
    {
        $sql = "
            SELECT
                n.*,
                e.title AS event_title
            FROM notifications n
            LEFT JOIN events e ON n.event_id = e.id
            WHERE (
                n.user_id = :user_id
                OR n.user_id IS NULL
            )
            AND n.is_read = 0
            ORDER BY n.created_at DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }

    /**
     * Create a notification.
     */
    public function create(array $data): int
    {
        $sql = "
            INSERT INTO notifications (
                user_id,
                event_id,
                title,
                message,
                type
            )
            VALUES (
                :user_id,
                :event_id,
                :title,
                :message,
                :type
            )
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'user_id' => $data['user_id'] ?? null,
            'event_id' => $data['event_id'] ?? null,
            'title' => $data['title'],
            'message' => $data['message'],
            'type' => $data['type'] ?? 'info'
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Mark one notification as read.
     */
    public function markAsRead(
        int $notificationId,
        int $userId
    ): bool {
        $sql = "
            UPDATE notifications
            SET is_read = 1
            WHERE id = :id
              AND user_id = :user_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'id' => $notificationId,
            'user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Mark all notifications as read for one user.
     */
    public function markAllAsRead(int $userId): bool
    {
        $sql = "
            UPDATE notifications
            SET is_read = 1
            WHERE user_id = :user_id
              AND is_read = 0
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return true;
    }

    /**
     * Count unread notifications for one user.
     */
    public function countUnread(int $userId): int
    {
        $sql = "
            SELECT COUNT(*)
            FROM notifications
            WHERE (
                user_id = :user_id
                OR user_id IS NULL
            )
            AND is_read = 0
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Delete a notification belonging to a user.
     */
    public function delete(
        int $notificationId,
        int $userId
    ): bool {
        $sql = "
            DELETE FROM notifications
            WHERE id = :id
              AND user_id = :user_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'id' => $notificationId,
            'user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }
}
