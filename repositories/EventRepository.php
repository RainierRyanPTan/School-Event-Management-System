
<?php

/**
 * EVENT REPOSITORY
 * Data Access Layer
 *
 * Handles database operations for school events.
 */

class EventRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Retrieve all events with category and venue information.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                e.*,
                c.name AS category_name,
                v.name AS venue_name
            FROM events e
            LEFT JOIN categories c ON e.category_id = c.id
            LEFT JOIN venues v ON e.venue_id = v.id
            ORDER BY e.event_date DESC, e.start_time ASC
        ";

        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * Retrieve events available for student browsing.
     */
    public function getOpenEvents(): array
    {
        $sql = "
            SELECT
                e.*,
                c.name AS category_name,
                v.name AS venue_name
            FROM events e
            LEFT JOIN categories c ON e.category_id = c.id
            LEFT JOIN venues v ON e.venue_id = v.id
            WHERE e.status = 'open'
              AND e.event_date >= CURDATE()
            ORDER BY e.event_date ASC, e.start_time ASC
        ";

        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * Find one event by ID.
     */
    public function findById(int $id): array|false
    {
        $sql = "
            SELECT
                e.*,
                c.name AS category_name,
                v.name AS venue_name
            FROM events e
            LEFT JOIN categories c ON e.category_id = c.id
            LEFT JOIN venues v ON e.venue_id = v.id
            WHERE e.id = :id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Create a new event.
     */
    public function create(array $data): int
    {
        $sql = "
            INSERT INTO events (
                title,
                description,
                category_id,
                venue_id,
                event_date,
                start_time,
                end_time,
                capacity,
                status,
                created_by
            )
            VALUES (
                :title,
                :description,
                :category_id,
                :venue_id,
                :event_date,
                :start_time,
                :end_time,
                :capacity,
                :status,
                :created_by
            )
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'title' => $data['title'],
            'description' => $data['description'],
            'category_id' => $data['category_id'] ?? null,
            'venue_id' => $data['venue_id'] ?? null,
            'event_date' => $data['event_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'capacity' => $data['capacity'],
            'status' => $data['status'] ?? 'draft',
            'created_by' => $data['created_by'] ?? null
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update an existing event.
     */
    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE events
            SET
                title = :title,
                description = :description,
                category_id = :category_id,
                venue_id = :venue_id,
                event_date = :event_date,
                start_time = :start_time,
                end_time = :end_time,
                capacity = :capacity,
                status = :status
            WHERE id = :id
        ";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'title' => $data['title'],
            'description' => $data['description'],
            'category_id' => $data['category_id'] ?? null,
            'venue_id' => $data['venue_id'] ?? null,
            'event_date' => $data['event_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'capacity' => $data['capacity'],
            'status' => $data['status']
        ]);
    }

    /**
     * Update event status.
     */
    public function updateStatus(
        int $id,
        string $status
    ): bool {
        $sql = "
            UPDATE events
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
     * Count approved and pending registrations.
     */
    public function countRegistrations(int $eventId): int
    {
        $sql = "
            SELECT COUNT(*)
            FROM registrations
            WHERE event_id = :event_id
              AND status IN ('pending', 'approved')
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['event_id' => $eventId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Delete an event.
     */
    public function delete(int $id): bool
    {
        $sql = "
            DELETE FROM events
            WHERE id = :id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
