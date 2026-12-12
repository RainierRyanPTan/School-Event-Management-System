
<?php

/**
 * USER REPOSITORY
 * Data Access Layer
 *
 * Handles database operations for students
 * and administrator accounts.
 */

class UserRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Retrieve all users.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                id,
                first_name,
                middle_name,
                last_name,
                username,
                email,
                role,
                student_id,
                contact_number,
                course,
                year_level,
                section,
                department,
                status,
                created_at
            FROM users
            ORDER BY created_at DESC
        ";

        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * Find a user by ID.
     */
    public function findById(int $id): array|false
    {
        $sql = "
            SELECT *
            FROM users
            WHERE id = :id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Find a user by username.
     */
    public function findByUsername(string $username): array|false
    {
        $sql = "
            SELECT *
            FROM users
            WHERE username = :username
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['username' => $username]);

        return $stmt->fetch();
    }

    /**
     * Find a user by email.
     */
    public function findByEmail(string $email): array|false
    {
        $sql = "
            SELECT *
            FROM users
            WHERE email = :email
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['email' => $email]);

        return $stmt->fetch();
    }

    /**
     * Create a new user account.
     *
     * Password must already be hashed.
     */
    public function create(array $data): int
    {
        $sql = "
            INSERT INTO users (
                first_name,
                middle_name,
                last_name,
                username,
                email,
                password,
                role,
                student_id,
                contact_number,
                course,
                year_level,
                section,
                department,
                status
            )
            VALUES (
                :first_name,
                :middle_name,
                :last_name,
                :username,
                :email,
                :password,
                :role,
                :student_id,
                :contact_number,
                :course,
                :year_level,
                :section,
                :department,
                :status
            )
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'first_name' => $data['first_name'],
            'middle_name' => $data['middle_name'] ?? null,
            'last_name' => $data['last_name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'] ?? 'student',
            'student_id' => $data['student_id'] ?? null,
            'contact_number' => $data['contact_number'] ?? null,
            'course' => $data['course'] ?? null,
            'year_level' => $data['year_level'] ?? null,
            'section' => $data['section'] ?? null,
            'department' => $data['department'] ?? null,
            'status' => $data['status'] ?? 'active'
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update user information.
     *
     * Optional fields are preserved when omitted.
     * Explicit null values can clear nullable fields.
     */
    public function update(int $id, array $data): bool
    {
        $currentUser = $this->findById($id);

        if (!$currentUser) {
            return false;
        }

        $sql = "
            UPDATE users
            SET
                first_name = :first_name,
                middle_name = :middle_name,
                last_name = :last_name,
                username = :username,
                email = :email,
                student_id = :student_id,
                contact_number = :contact_number,
                course = :course,
                year_level = :year_level,
                section = :section,
                department = :department
            WHERE id = :id
        ";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'id' => $id,

            'first_name' => $data['first_name'] ?? $currentUser['first_name'],

            'middle_name' => array_key_exists('middle_name', $data)
                ? $data['middle_name']
                : $currentUser['middle_name'],

            'last_name' => $data['last_name'] ?? $currentUser['last_name'],

            'username' => $data['username'] ?? $currentUser['username'],

            'email' => $data['email'] ?? $currentUser['email'],

            'student_id' => array_key_exists('student_id', $data)
                ? $data['student_id']
                : $currentUser['student_id'],

            'contact_number' => array_key_exists('contact_number', $data)
                ? $data['contact_number']
                : $currentUser['contact_number'],

            'course' => array_key_exists('course', $data)
                ? $data['course']
                : $currentUser['course'],

            'year_level' => array_key_exists('year_level', $data)
                ? $data['year_level']
                : $currentUser['year_level'],

            'section' => array_key_exists('section', $data)
                ? $data['section']
                : $currentUser['section'],

            'department' => array_key_exists('department', $data)
                ? $data['department']
                : $currentUser['department']
        ]);
    }

    /**
     * Update a user's password.
     *
     * Password must already be hashed.
     */
    public function updatePassword(
        int $id,
        string $hashedPassword
    ): bool {
        $sql = "
            UPDATE users
            SET password = :password
            WHERE id = :id
        ";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'password' => $hashedPassword
        ]);
    }

    /**
     * Change user account status.
     */
    public function updateStatus(
        int $id,
        string $status
    ): bool {
        $sql = "
            UPDATE users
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
     * Delete a user account.
     */
    public function delete(int $id): bool
    {
        $sql = "
            DELETE FROM users
            WHERE id = :id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
