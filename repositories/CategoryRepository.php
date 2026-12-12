
<?php

/**
 * CATEGORY REPOSITORY
 * Data Access Layer
 *
 * Handles database operations for categories.
 */

class CategoryRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Retrieve all categories.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT id, name, description, created_at
            FROM categories
            ORDER BY name ASC
        ";

        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll();
    }

    /**
     * Retrieve one category by ID.
     */
    public function findById(int $id): array|false
    {
        $sql = "
            SELECT id, name, description, created_at
            FROM categories
            WHERE id = :id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Create a category.
     */
    public function create(array $data): int
    {
        $sql = "
            INSERT INTO categories (name, description)
            VALUES (:name, :description)
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'name' => $data['name'],
            'description' => $data['description'] ?? null
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update an existing category.
     */
    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE categories
            SET
                name = :name,
                description = :description
            WHERE id = :id
        ";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null
        ]);
    }

    /**
     * Delete a category.
     */
    public function delete(int $id): bool
    {
        $sql = "
            DELETE FROM categories
            WHERE id = :id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
