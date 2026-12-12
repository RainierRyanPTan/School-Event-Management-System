
<?php

/**
 * USER SERVICE
 * Business Logic Layer
 *
 * Handles user account management.
 */

require_once __DIR__ . '/../repositories/UserRepository.php';

class UserService
{
    private UserRepository $userRepository;

    private array $allowedStatuses = [
        'active',
        'inactive'
    ];

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /**
     * Retrieve all user accounts.
     */
    public function getAllUsers(): array
    {
        $users = $this->userRepository->getAll();

        // Never expose password hashes.
        foreach ($users as &$user) {
            unset($user['password']);
        }

        unset($user);

        return $users;
    }

    /**
     * Retrieve one user account.
     */
    public function getUser(int $userId): array|false
    {
        if ($userId <= 0) {
            return false;
        }

        $user = $this->userRepository->findById($userId);

        if (!$user) {
            return false;
        }

        unset($user['password']);

        return $user;
    }

    /**
     * Activate or deactivate a user account.
     */
    public function updateUserStatus(
        int $userId,
        string $status,
        int $actingAdminId
    ): array {
        if ($userId <= 0 || $actingAdminId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid account information.'
            ];
        }

        if ($userId === $actingAdminId) {
            return [
                'success' => false,
                'message' => 'You cannot change your own account status here.'
            ];
        }

        $user = $this->userRepository->findById($userId);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'User account not found.'
            ];
        }

        $status = strtolower(trim($status));

        if (!in_array($status, $this->allowedStatuses, true)) {
            return [
                'success' => false,
                'message' => 'Invalid account status.'
            ];
        }

        try {
            $updated = $this->userRepository->updateStatus(
                $userId,
                $status
            );

            return [
                'success' => (bool) $updated,
                'message' => $updated
                    ? 'User account status updated successfully.'
                    : 'Unable to update user account status.'
            ];

        } catch (PDOException $e) {
            error_log('User status update error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to update user account status.'
            ];
        }
    }

    /**
     * Delete a user account.
     */
    public function deleteUser(
        int $userId,
        int $actingAdminId
    ): array {
        if ($userId <= 0 || $actingAdminId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid account information.'
            ];
        }

        if ($userId === $actingAdminId) {
            return [
                'success' => false,
                'message' => 'You cannot delete your own account.'
            ];
        }

        $user = $this->userRepository->findById($userId);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'User account not found.'
            ];
        }

        try {
            $deleted = $this->userRepository->delete($userId);

            return [
                'success' => (bool) $deleted,
                'message' => $deleted
                    ? 'User account deleted successfully.'
                    : 'Unable to delete user account.'
            ];

        } catch (PDOException $e) {
            error_log('User deletion error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to delete user account.'
            ];
        }
    }
}
