<?php

/**
 * VENUE REPOSITORY
 * Data Access Layer
 *
 * Handles database operations for venues.
 */

class VenueRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Retrieve all venues.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                id,
                name,
                location,
                capacity,
                status,
                created_at
            FROM venues
            ORDER BY name ASC
        ";

        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll();
    }

    /**
     * Retrieve one venue by ID.
     */
    public function findById(int $id): array|false
    {
        $sql = "
            SELECT
                id,
                name,
                location,
                capacity,
                status,
                created_at
            FROM venues
            WHERE id = :id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Create a new venue.
     */
    public function create(array $data): int
    {
        $sql = "
            INSERT INTO venues (
                name,
                location,
                capacity,
                status
            )
            VALUES (
                :name,
                :location,
                :capacity,
                :status
            )
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'name' => $data['name'],
            'location' => $data['location'],
            'capacity' => $data['capacity'],
            'status' => $data['status'] ?? 'available'
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update an existing venue.
     *
     * Partial updates are supported.
     */
    public function update(int $id, array $data): bool
    {
        $currentVenue = $this->findById($id);

        if (!$currentVenue) {
            return false;
        }

        $name = $data['name'] ?? $currentVenue['name'];
        $location = $data['location'] ?? $currentVenue['location'];
        $capacity = $data['capacity'] ?? $currentVenue['capacity'];
        $status = $data['status'] ?? $currentVenue['status'];

        $sql = "
            UPDATE venues
            SET
                name = :name,
                location = :location,
                capacity = :capacity,
                status = :status
            WHERE id = :id
        ";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'name' => $name,
            'location' => $location,
            'capacity' => $capacity,
            'status' => $status
        ]);
    }

    /**
     * Delete a venue.
     */
    public function delete(int $id): bool
    {
        $sql = "
            DELETE FROM venues
            WHERE id = :id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
