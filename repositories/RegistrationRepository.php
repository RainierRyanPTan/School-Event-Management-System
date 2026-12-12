
<?php

/**
 * REGISTRATION REPOSITORY
 * Data Access Layer
 *
 * Handles database operations for event registrations.
 */

class RegistrationRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Retrieve all registrations.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                r.*,
                e.title AS event_title,
                e.event_date,
                u.username
            FROM registrations r
            INNER JOIN events e ON r.event_id = e.id
            INNER JOIN users u ON r.user_id = u.id
            ORDER BY r.registered_at DESC
        ";

        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * Retrieve registrations belonging to one student.
     */
    public function getByUserId(int $userId): array
    {
        $sql = "
            SELECT
                r.*,
                e.title AS event_title,
                e.event_date,
                e.start_time,
                e.end_time,
                e.status AS event_status
            FROM registrations r
            INNER JOIN events e ON r.event_id = e.id
            WHERE r.user_id = :user_id
            ORDER BY r.registered_at DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }

    /**
     * Find one registration by ID.
     */
    public function findById(int $id): array|false
    {
        $sql = "
            SELECT
                r.*,
                e.title AS event_title,
                e.event_date,
                u.username
            FROM registrations r
            INNER JOIN events e ON r.event_id = e.id
            INNER JOIN users u ON r.user_id = u.id
            WHERE r.id = :id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Check whether a student has already registered
     * for a particular event.
     */
    public function exists(
        int $userId,
        int $eventId
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM registrations
            WHERE user_id = :user_id
              AND event_id = :event_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'user_id' => $userId,
            'event_id' => $eventId
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Create a registration.
     *
     * The reference number should be generated
     * by the Business Logic Layer.
     */
    public function create(array $data): int
    {
        $sql = "
            INSERT INTO registrations (
                reference_number,
                user_id,
                event_id,
                student_name,
                student_id_snapshot,
                email_snapshot,
                course_snapshot,
                year_level_snapshot,
                contact_number_snapshot,
                remarks,
                status
            )
            VALUES (
                :reference_number,
                :user_id,
                :event_id,
                :student_name,
                :student_id_snapshot,
                :email_snapshot,
                :course_snapshot,
                :year_level_snapshot,
                :contact_number_snapshot,
                :remarks,
                :status
            )
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'reference_number' => $data['reference_number'],
            'user_id' => $data['user_id'],
            'event_id' => $data['event_id'],
            'student_name' => $data['student_name'],
            'student_id_snapshot' => $data['student_id_snapshot'],
            'email_snapshot' => $data['email_snapshot'],
            'course_snapshot' => $data['course_snapshot'],
            'year_level_snapshot' => $data['year_level_snapshot'],
            'contact_number_snapshot' => $data['contact_number_snapshot'],
            'remarks' => $data['remarks'] ?? null,
            'status' => $data['status'] ?? 'pending'
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update registration status.
     */
    public function updateStatus(
        int $id,
        string $status
    ): bool {
        $sql = "
            UPDATE registrations
            SET status = :status
            WHERE id = :id
        ";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'status' => $status
        ]);
    }

    /**
     * Cancel a student's registration.
     */
    public function cancel(int $id, int $userId): bool
    {
        $sql = "
            UPDATE registrations
            SET status = 'cancelled'
            WHERE id = :id
              AND user_id = :user_id
              AND status IN ('pending', 'approved')
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'id' => $id,
            'user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Count registrations by status.
     */
    public function countByStatus(
        string $status,
        ?int $eventId = null
    ): int {
        $sql = "
            SELECT COUNT(*)
            FROM registrations
            WHERE status = :status
        ";

        $params = ['status' => $status];

        if ($eventId !== null) {
            $sql .= " AND event_id = :event_id";
            $params['event_id'] = $eventId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }
}
