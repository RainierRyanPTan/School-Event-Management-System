
<?php

/**
 * ATTENDANCE SERVICE
 * Business Logic Layer
 *
 * Handles attendance validation and processing.
 */

require_once __DIR__ . '/../repositories/AttendanceRepository.php';
require_once __DIR__ . '/../repositories/RegistrationRepository.php';

class AttendanceService
{
    private AttendanceRepository $attendanceRepository;
    private RegistrationRepository $registrationRepository;

    private array $allowedStatuses = [
        'present',
        'absent'
    ];

    public function __construct(
        AttendanceRepository $attendanceRepository,
        RegistrationRepository $registrationRepository
    ) {
        $this->attendanceRepository = $attendanceRepository;
        $this->registrationRepository = $registrationRepository;
    }

    /**
     * Retrieve all attendance records.
     */
    public function getAllAttendance(): array
    {
        return $this->attendanceRepository->getAll();
    }

    /**
     * Retrieve attendance records for one event.
     */
    public function getEventAttendance(int $eventId): array
    {
        if ($eventId <= 0) {
            return [];
        }

        return $this->attendanceRepository->getByEventId($eventId);
    }

    /**
     * Record attendance for a registration.
     */
    public function recordAttendance(
        int $registrationId,
        string $status,
        ?int $markedBy = null
    ): array {
        // Validate registration ID.
        if ($registrationId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid registration.'
            ];
        }

        // Validate attendance status.
        if (!in_array($status, $this->allowedStatuses, true)) {
            return [
                'success' => false,
                'message' => 'Invalid attendance status.'
            ];
        }

        // Check registration.
        $registration = $this->registrationRepository
            ->findById($registrationId);

        if (!$registration) {
            return [
                'success' => false,
                'message' => 'Registration not found.'
            ];
        }

        // Only eligible registrations can be marked.
        if (!in_array(
            $registration['status'],
            ['pending', 'approved'],
            true
        )) {
            return [
                'success' => false,
                'message' => 'Only pending or approved registrations can be marked for attendance.'
            ];
        }

        try {
            $existingAttendance = $this->attendanceRepository
                ->findByRegistrationId($registrationId);

            if ($existingAttendance) {
                $this->attendanceRepository->updateStatus(
                    $registrationId,
                    $status,
                    $markedBy
                );

                return [
                    'success' => true,
                    'message' => 'Attendance updated successfully.'
                ];
            }

            $this->attendanceRepository->create(
                $registrationId,
                $status,
                $markedBy
            );

            return [
                'success' => true,
                'message' => 'Attendance recorded successfully.'
            ];

        } catch (PDOException $e) {
            error_log('Attendance processing error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to record attendance. Please try again.'
            ];
        }
    }

    /**
     * Count students marked present.
     */
    public function countPresent(?int $eventId = null): int
    {
        return $this->attendanceRepository->countByStatus(
            'present',
            $eventId
        );
    }

    /**
     * Count students marked absent.
     */
    public function countAbsent(?int $eventId = null): int
    {
        return $this->attendanceRepository->countByStatus(
            'absent',
            $eventId
        );
    }
}
