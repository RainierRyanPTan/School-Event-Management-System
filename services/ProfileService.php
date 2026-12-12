
<?php

/**
 * PROFILE SERVICE
 * Business Logic Layer
 *
 * Handles user profile retrieval and updates.
 */

require_once __DIR__ . '/../repositories/UserRepository.php';

class ProfileService
{
    private UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /**
     * Retrieve a user's profile.
     */
    public function getProfile(int $userId): array|false
    {
        if ($userId <= 0) {
            return false;
        }

        $user = $this->userRepository->findById($userId);

        if (!$user) {
            return false;
        }

        // Never expose the stored password hash.
        unset($user['password']);

        return $user;
    }

    /**
     * Update a user's personal profile information.
     */
    public function updateProfile(int $userId, array $data): array
    {
        if ($userId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid user account.'
            ];
        }

        $user = $this->userRepository->findById($userId);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'User account not found.'
            ];
        }

        $firstName = trim($data['first_name'] ?? '');
        $middleName = trim($data['middle_name'] ?? '');
        $lastName = trim($data['last_name'] ?? '');
        $username = trim($data['username'] ?? '');
        $email = trim($data['email'] ?? '');

        $contactNumber = trim($data['contact_number'] ?? '');
        $course = trim($data['course'] ?? '');
        $yearLevel = trim($data['year_level'] ?? '');
        $section = trim($data['section'] ?? '');
        $department = trim($data['department'] ?? '');

        // Required fields.
        if (
            $firstName === '' ||
            $lastName === '' ||
            $username === '' ||
            $email === ''
        ) {
            return [
                'success' => false,
                'message' => 'Please complete all required profile fields.'
            ];
        }

        // Name validation.
        if (
            mb_strlen($firstName) > 100 ||
            mb_strlen($middleName) > 100 ||
            mb_strlen($lastName) > 100
        ) {
            return [
                'success' => false,
                'message' => 'Name fields must not exceed 100 characters.'
            ];
        }

        // Username validation.
        if (
            mb_strlen($username) < 3 ||
            mb_strlen($username) > 50 ||
            !preg_match('/^[a-zA-Z0-9_.-]+$/', $username)
        ) {
            return [
                'success' => false,
                'message' => 'Username must be 3-50 characters and contain only letters, numbers, dots, underscores, or hyphens.'
            ];
        }

        // Email validation.
        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            mb_strlen($email) > 150
        ) {
            return [
                'success' => false,
                'message' => 'Please provide a valid email address.'
            ];
        }

        // Contact number validation.
        if (
            $contactNumber !== '' &&
            !preg_match('/^[0-9+\-\s()]{7,20}$/', $contactNumber)
        ) {
            return [
                'success' => false,
                'message' => 'Please provide a valid contact number.'
            ];
        }

        // Check whether another user owns the username.
        $existingUsername = $this->userRepository->findByUsername($username);

        if (
            $existingUsername &&
            (int) $existingUsername['id'] !== $userId
        ) {
            return [
                'success' => false,
                'message' => 'That username is already being used.'
            ];
        }

        // Check whether another user owns the email.
        $existingEmail = $this->userRepository->findByEmail($email);

        if (
            $existingEmail &&
            (int) $existingEmail['id'] !== $userId
        ) {
            return [
                'success' => false,
                'message' => 'That email address is already registered.'
            ];
        }

        try {
            $updated = $this->userRepository->update($userId, [
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
                'username' => $username,
                'email' => $email,
                'contact_number' => $contactNumber,
                'course' => $course,
                'year_level' => $yearLevel,
                'section' => $section,
                'department' => $department
            ]);

            if (!$updated) {
                return [
                    'success' => false,
                    'message' => 'Unable to update your profile.'
                ];
            }

            return [
                'success' => true,
                'message' => 'Profile updated successfully.'
            ];

        } catch (PDOException $e) {
            error_log('Profile update error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to update your profile.'
            ];
        }
    }
}
