
<?php

/**
 * REGISTRATION SERVICE
 * Business Logic Layer
 *
 * Handles student event registration rules
 * and administrator registration management.
 */

require_once __DIR__ . '/../repositories/RegistrationRepository.php';
require_once __DIR__ . '/../repositories/EventRepository.php';
require_once __DIR__ . '/../repositories/UserRepository.php';
require_once __DIR__ . '/../repositories/NotificationRepository.php';

class RegistrationService
{
    private RegistrationRepository $registrationRepository;
    private EventRepository $eventRepository;
    private UserRepository $userRepository;
    private NotificationRepository $notificationRepository;

    public function __construct(
        RegistrationRepository $registrationRepository,
        EventRepository $eventRepository,
        UserRepository $userRepository,
        NotificationRepository $notificationRepository
    ) {
        $this->registrationRepository = $registrationRepository;
        $this->eventRepository = $eventRepository;
        $this->userRepository = $userRepository;
        $this->notificationRepository = $notificationRepository;
    }

    /**
     * Generate a unique registration reference number.
     */
    private function generateReferenceNumber(): string
    {
        return 'SEM-' . date('Ymd') . '-' .
            strtoupper(bin2hex(random_bytes(4)));
    }

    /**
     * Register a student for an event.
     */
    public function registerStudent(
        int $userId,
        int $eventId,
        array $formData
    ): array {
        $user = $this->userRepository->findById($userId);

        if (!$user || $user['role'] !== 'student') {
            return [
                'success' => false,
                'message' => 'Student account not found.'
            ];
        }

        if ($user['status'] !== 'active') {
            return [
                'success' => false,
                'message' => 'Your account is inactive.'
            ];
        }

        $event = $this->eventRepository->findById($eventId);

        if (!$event) {
            return [
                'success' => false,
                'message' => 'Selected event does not exist.'
            ];
        }

        if ($event['status'] !== 'open') {
            return [
                'success' => false,
                'message' => 'This event is not currently open for registration.'
            ];
        }

        if ($event['event_date'] < date('Y-m-d')) {
            return [
                'success' => false,
                'message' => 'Registration for this event is no longer available.'
            ];
        }

        if ($this->registrationRepository->exists($userId, $eventId)) {
            return [
                'success' => false,
                'message' => 'You have already registered for this event.'
            ];
        }

        $registeredCount = $this->eventRepository
            ->countRegistrations($eventId);

        if ($registeredCount >= (int) $event['capacity']) {
            return [
                'success' => false,
                'message' => 'Sorry, this event has reached its registration capacity.'
            ];
        }

        $requiredFields = [
            'student_id',
            'course',
            'year_level',
            'contact_number'
        ];

        foreach ($requiredFields as $field) {
            if (
                !isset($formData[$field]) ||
                trim((string) $formData[$field]) === ''
            ) {
                return [
                    'success' => false,
                    'message' => ucfirst(
                        str_replace('_', ' ', $field)
                    ) . ' is required.'
                ];
            }
        }

        if (
            empty($user['email']) ||
            !filter_var($user['email'], FILTER_VALIDATE_EMAIL)
        ) {
            return [
                'success' => false,
                'message' => 'Your account must have a valid email address.'
            ];
        }

        $studentName = trim(
            $user['first_name'] . ' ' . $user['last_name']
        );

        $registrationData = [
            'reference_number' => $this->generateReferenceNumber(),
            'user_id' => $userId,
            'event_id' => $eventId,
            'student_name' => $studentName,
            'student_id_snapshot' => trim($formData['student_id']),
            'email_snapshot' => $user['email'],
            'course_snapshot' => trim($formData['course']),
            'year_level_snapshot' => trim($formData['year_level']),
            'contact_number_snapshot' => trim($formData['contact_number']),
            'remarks' => trim($formData['remarks'] ?? ''),
            'status' => 'pending'
        ];

        try {
            $registrationId = $this->registrationRepository
                ->create($registrationData);

            $this->notificationRepository->create([
                'user_id' => $userId,
                'event_id' => $eventId,
                'title' => 'Registration Submitted',
                'message' => 'Your registration for ' .
                    $event['title'] .
                    ' has been submitted successfully.',
                'type' => 'success'
            ]);

            return [
                'success' => true,
                'message' => 'Your event registration was submitted successfully.',
                'registration_id' => $registrationId,
                'reference_number' => $registrationData['reference_number']
            ];

        } catch (PDOException $e) {
            error_log('Registration processing error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to process your registration. Please try again.'
            ];
        }
    }

    /**
     * Retrieve registrations belonging to a student.
     */
    public function getStudentRegistrations(int $userId): array
    {
        return $this->registrationRepository->getByUserId($userId);
    }

    /**
     * Retrieve all registrations for administrators.
     */
    public function getAllRegistrations(): array
    {
        return $this->registrationRepository->getAll();
    }

    /**
     * Retrieve one registration.
     */
    public function getRegistration(int $registrationId): array|false
    {
        return $this->registrationRepository->findById($registrationId);
    }

    /**
     * Approve a pending student registration.
     */
    public function approveRegistration(int $registrationId): array
    {
        try {
            $registration = $this->registrationRepository
                ->findById($registrationId);

            if (!$registration) {
                return [
                    'success' => false,
                    'message' => 'Registration not found.'
                ];
            }

            if ($registration['status'] !== 'pending') {
                return [
                    'success' => false,
                    'message' => 'Only pending registrations can be approved.'
                ];
            }

            $event = $this->eventRepository->findById(
                (int) $registration['event_id']
            );

            if (!$event) {
                return [
                    'success' => false,
                    'message' => 'The associated event could not be found.'
                ];
            }

            if ($event['status'] !== 'open') {
                return [
                    'success' => false,
                    'message' => 'This event is not open. The registration cannot be approved.'
                ];
            }

            if ($event['event_date'] < date('Y-m-d')) {
                return [
                    'success' => false,
                    'message' => 'Registrations for past events cannot be approved.'
                ];
            }

            // Check the number of already approved students.
            $approvedCount = $this->registrationRepository
                ->countByStatus(
                    'approved',
                    (int) $registration['event_id']
                );

            if ($approvedCount >= (int) $event['capacity']) {
                return [
                    'success' => false,
                    'message' => 'The event has reached its approved participant capacity.'
                ];
            }

            $updated = $this->registrationRepository
                ->updateStatus($registrationId, 'approved');

            if (!$updated) {
                return [
                    'success' => false,
                    'message' => 'Unable to approve this registration.'
                ];
            }

            $this->notificationRepository->create([
                'user_id' => (int) $registration['user_id'],
                'event_id' => (int) $registration['event_id'],
                'title' => 'Registration Approved',
                'message' => 'Your registration for ' .
                    $registration['event_title'] .
                    ' has been approved.',
                'type' => 'success'
            ]);

            return [
                'success' => true,
                'message' => 'Student registration approved successfully.'
            ];

        } catch (PDOException $e) {
            error_log('Registration approval error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to approve registration. Please try again.'
            ];
        }
    }

    /**
     * Reject a pending student registration.
     */
    public function rejectRegistration(int $registrationId): array
    {
        try {
            $registration = $this->registrationRepository
                ->findById($registrationId);

            if (!$registration) {
                return [
                    'success' => false,
                    'message' => 'Registration not found.'
                ];
            }

            if ($registration['status'] !== 'pending') {
                return [
                    'success' => false,
                    'message' => 'Only pending registrations can be rejected.'
                ];
            }

            $updated = $this->registrationRepository
                ->updateStatus($registrationId, 'rejected');

            if (!$updated) {
                return [
                    'success' => false,
                    'message' => 'Unable to reject this registration.'
                ];
            }

            $this->notificationRepository->create([
                'user_id' => (int) $registration['user_id'],
                'event_id' => (int) $registration['event_id'],
                'title' => 'Registration Rejected',
                'message' => 'Your registration for ' .
                    $registration['event_title'] .
                    ' has been rejected.',
                'type' => 'danger'
            ]);

            return [
                'success' => true,
                'message' => 'Student registration rejected successfully.'
            ];

        } catch (PDOException $e) {
            error_log('Registration rejection error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to reject registration. Please try again.'
            ];
        }
    }

    /**
     * Cancel a student's registration.
     */
    public function cancelRegistration(
        int $registrationId,
        int $userId
    ): array {
        try {
            $registration = $this->registrationRepository
                ->findById($registrationId);

            if (
                !$registration ||
                (int) $registration['user_id'] !== $userId
            ) {
                return [
                    'success' => false,
                    'message' => 'Registration not found.'
                ];
            }

            if (!in_array(
                $registration['status'],
                ['pending', 'approved'],
                true
            )) {
                return [
                    'success' => false,
                    'message' => 'This registration cannot be cancelled.'
                ];
            }

            $success = $this->registrationRepository
                ->cancel($registrationId, $userId);

            if (!$success) {
                return [
                    'success' => false,
                    'message' => 'Unable to cancel this registration.'
                ];
            }

            $this->notificationRepository->create([
                'user_id' => $userId,
                'event_id' => (int) $registration['event_id'],
                'title' => 'Registration Cancelled',
                'message' => 'Your registration for ' .
                    $registration['event_title'] .
                    ' has been cancelled.',
                'type' => 'warning'
            ]);

            return [
                'success' => true,
                'message' => 'Registration cancelled successfully.'
            ];

        } catch (PDOException $e) {
            error_log('Registration cancellation error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to cancel registration. Please try again.'
            ];
        }
    }
}
