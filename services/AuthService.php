
<?php

/**
 * AUTHENTICATION SERVICE
 * Business Logic Layer
 *
 * Handles account registration, login,
 * password verification, and authentication rules.
 */

require_once __DIR__ . '/../repositories/UserRepository.php';

class AuthService
{
    private UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /**
     * Register a new student account.
     */
    public function register(array $data): array
    {
        // Validate required fields.
        $requiredFields = [
            'first_name',
            'last_name',
            'username',
            'email',
            'password'
        ];

        foreach ($requiredFields as $field) {
            if (
                !isset($data[$field]) ||
                trim((string) $data[$field]) === ''
            ) {
                return [
                    'success' => false,
                    'message' => ucfirst(
                        str_replace('_', ' ', $field)
                    ) . ' is required.'
                ];
            }
        }

        // Clean input values.
        $firstName = trim($data['first_name']);
        $lastName = trim($data['last_name']);
        $username = trim($data['username']);
        $email = trim($data['email']);
        $password = $data['password'];

        // Validate email.
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Please enter a valid email address.'
            ];
        }

        // Validate password length.
        if (strlen($password) < 8) {
            return [
                'success' => false,
                'message' => 'Password must contain at least 8 characters.'
            ];
        }

        // Check username availability.
        if ($this->userRepository->findByUsername($username)) {
            return [
                'success' => false,
                'message' => 'Username is already taken.'
            ];
        }

        // Check email availability.
        if ($this->userRepository->findByEmail($email)) {
            return [
                'success' => false,
                'message' => 'Email address is already registered.'
            ];
        }

        // Hash password before storing it.
        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        if ($hashedPassword === false) {
            return [
                'success' => false,
                'message' => 'Unable to secure your password.'
            ];
        }

        // Prepare student account information.
        $userData = [
            'first_name' => $firstName,
            'middle_name' => $data['middle_name'] ?? null,
            'last_name' => $lastName,
            'username' => $username,
            'email' => $email,
            'password' => $hashedPassword,
            'role' => 'student',
            'student_id' => $data['student_id'] ?? null,
            'contact_number' => $data['contact_number'] ?? null,
            'course' => $data['course'] ?? null,
            'year_level' => $data['year_level'] ?? null,
            'section' => $data['section'] ?? null,
            'department' => $data['department'] ?? null,
            'status' => 'active'
        ];

        try {
            $userId = $this->userRepository->create($userData);

            return [
                'success' => true,
                'message' => 'Account registered successfully.',
                'user_id' => $userId
            ];

        } catch (PDOException $e) {
            error_log('Registration error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to complete registration. Please try again.'
            ];
        }
    }

    /**
     * Authenticate a user.
     */
    public function login(
        string $identifier,
        string $password
    ): array {
        $identifier = trim($identifier);

        if ($identifier === '' || $password === '') {
            return [
                'success' => false,
                'message' => 'Please enter your username/email and password.'
            ];
        }

        // Find account by username or email.
        $user = filter_var($identifier, FILTER_VALIDATE_EMAIL)
            ? $this->userRepository->findByEmail($identifier)
            : $this->userRepository->findByUsername($identifier);

        // Verify account and password.
        if (
            !$user ||
            !password_verify($password, $user['password'])
        ) {
            return [
                'success' => false,
                'message' => 'Invalid username/email or password.'
            ];
        }

        // Prevent inactive accounts from logging in.
        if ($user['status'] !== 'active') {
            return [
                'success' => false,
                'message' => 'Your account is inactive. Please contact the administrator.'
            ];
        }

        // Do not expose the password hash.
        unset($user['password']);

        return [
            'success' => true,
            'message' => 'Login successful.',
            'user' => $user
        ];
    }

    /**
     * Change a user's password.
     */
    public function changePassword(
        int $userId,
        string $currentPassword,
        string $newPassword
    ): array {
        $user = $this->userRepository->findById($userId);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'User account not found.'
            ];
        }

        if (!password_verify($currentPassword, $user['password'])) {
            return [
                'success' => false,
                'message' => 'Current password is incorrect.'
            ];
        }

        if (strlen($newPassword) < 8) {
            return [
                'success' => false,
                'message' => 'New password must contain at least 8 characters.'
            ];
        }

        if (password_verify($newPassword, $user['password'])) {
            return [
                'success' => false,
                'message' => 'New password must be different from the current password.'
            ];
        }

        $hashedPassword = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );

        if ($hashedPassword === false) {
            return [
                'success' => false,
                'message' => 'Unable to secure your new password.'
            ];
        }

        try {
            $this->userRepository->updatePassword(
                $userId,
                $hashedPassword
            );

            return [
                'success' => true,
                'message' => 'Password changed successfully.'
            ];

        } catch (PDOException $e) {
            error_log('Password update error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to update your password.'
            ];
        }
    }
}
