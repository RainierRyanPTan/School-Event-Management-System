
<?php

/**
 * ATTENDANCE REPOSITORY
 * Data Access Layer
 *
 * Handles database operations for event attendance.
 */

class AttendanceRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Retrieve all attendance records.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                a.*,
                r.reference_number,
                r.student_name,
                r.student_id_snapshot,
                e.title AS event_title,
                e.event_date
            FROM attendance a
            INNER JOIN registrations r
                ON a.registration_id = r.id
            INNER JOIN events e
                ON r.event_id = e.id
            ORDER BY a.marked_at DESC
        ";

        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * Retrieve attendance records for one event.
     */
    public function getByEventId(int $eventId): array
    {
        $sql = "
            SELECT
                a.*,
                r.reference_number,
                r.student_name,
                r.student_id_snapshot,
                r.status AS registration_status,
                e.title AS event_title
            FROM attendance a
            INNER JOIN registrations r
                ON a.registration_id = r.id
            INNER JOIN events e
                ON r.event_id = e.id
            WHERE r.event_id = :event_id
            ORDER BY r.student_name ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['event_id' => $eventId]);

        return $stmt->fetchAll();
    }

    /**
     * Find attendance using registration ID.
     */
    public function findByRegistrationId(
        int $registrationId
    ): array|false {
        $sql = "
            SELECT *
            FROM attendance
            WHERE registration_id = :registration_id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'registration_id' => $registrationId
        ]);

        return $stmt->fetch();
    }

    /**
     * Record attendance.
     */
    public function create(
        int $registrationId,
        string $status,
        ?int $markedBy = null
    ): int {
        $sql = "
            INSERT INTO attendance (
                registration_id,
                status,
                marked_by
            )
            VALUES (
                :registration_id,
                :status,
                :marked_by
            )
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'registration_id' => $registrationId,
            'status' => $status,
            'marked_by' => $markedBy
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update an attendance record.
     */
    public function updateStatus(
        int $registrationId,
        string $status,
        ?int $markedBy = null
    ): bool {
        $sql = "
            UPDATE attendance
            SET
                status = :status,
                marked_by = :marked_by,
                marked_at = CURRENT_TIMESTAMP
            WHERE registration_id = :registration_id
        ";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'registration_id' => $registrationId,
            'status' => $status,
            'marked_by' => $markedBy
        ]);
    }

    /**
     * Count present or absent students.
     */
    public function countByStatus(
        string $status,
        ?int $eventId = null
    ): int {
        $sql = "
            SELECT COUNT(*)
            FROM attendance a
            INNER JOIN registrations r
                ON a.registration_id = r.id
            WHERE a.status = :status
        ";

        $params = ['status' => $status];

        if ($eventId !== null) {
            $sql .= " AND r.event_id = :event_id";
            $params['event_id'] = $eventId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }
}
