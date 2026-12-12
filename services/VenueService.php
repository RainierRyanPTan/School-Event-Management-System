
<?php

/**
 * VENUE SERVICE
 * Business Logic Layer
 *
 * Handles venue validation and management.
 */

require_once __DIR__ . '/../repositories/VenueRepository.php';

class VenueService
{
    private VenueRepository $venueRepository;

    private array $allowedStatuses = [
        'available',
        'unavailable',
        'maintenance'
    ];

    public function __construct(VenueRepository $venueRepository)
    {
        $this->venueRepository = $venueRepository;
    }

    /**
     * Retrieve all venues.
     */
    public function getAllVenues(): array
    {
        return $this->venueRepository->getAll();
    }

    /**
     * Retrieve one venue.
     */
    public function getVenue(int $venueId): array|false
    {
        if ($venueId <= 0) {
            return false;
        }

        return $this->venueRepository->findById($venueId);
    }

    /**
     * Validate venue information.
     */
    private function validateVenue(array $data): array
    {
        $name = trim($data['name'] ?? '');
        $location = trim($data['location'] ?? '');
        $capacity = $data['capacity'] ?? null;
        $status = strtolower(trim($data['status'] ?? 'available'));

        if ($name === '') {
            return [
                'success' => false,
                'message' => 'Venue name is required.'
            ];
        }

        if (mb_strlen($name) > 150) {
            return [
                'success' => false,
                'message' => 'Venue name must not exceed 150 characters.'
            ];
        }

        if ($location === '') {
            return [
                'success' => false,
                'message' => 'Venue location is required.'
            ];
        }

        if (mb_strlen($location) > 255) {
            return [
                'success' => false,
                'message' => 'Venue location must not exceed 255 characters.'
            ];
        }

        if (
            !filter_var($capacity, FILTER_VALIDATE_INT) ||
            (int) $capacity <= 0
        ) {
            return [
                'success' => false,
                'message' => 'Venue capacity must be a positive whole number.'
            ];
        }

        if (!in_array($status, $this->allowedStatuses, true)) {
            return [
                'success' => false,
                'message' => 'Invalid venue status.'
            ];
        }

        return [
            'success' => true,
            'data' => [
                'name' => $name,
                'location' => $location,
                'capacity' => (int) $capacity,
                'status' => $status
            ]
        ];
    }

    /**
     * Create a venue.
     */
    public function createVenue(array $data): array
    {
        $validation = $this->validateVenue($data);

        if (!$validation['success']) {
            return $validation;
        }

        try {
            $venueId = $this->venueRepository->create(
                $validation['data']
            );

            return [
                'success' => true,
                'message' => 'Venue created successfully.',
                'venue_id' => $venueId
            ];

        } catch (PDOException $e) {
            error_log('Venue creation error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to create venue. The venue name may already exist.'
            ];
        }
    }

    /**
     * Update a venue.
     */
    public function updateVenue(int $venueId, array $data): array
    {
        if ($venueId <= 0 || !$this->venueRepository->findById($venueId)) {
            return [
                'success' => false,
                'message' => 'Venue not found.'
            ];
        }

        $validation = $this->validateVenue($data);

        if (!$validation['success']) {
            return $validation;
        }

        try {
            $updated = $this->venueRepository->update(
                $venueId,
                $validation['data']
            );

            return [
                'success' => (bool) $updated,
                'message' => $updated
                    ? 'Venue updated successfully.'
                    : 'No venue changes were saved.'
            ];

        } catch (PDOException $e) {
            error_log('Venue update error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to update venue. The venue name may already exist.'
            ];
        }
    }

    /**
     * Change venue availability.
     */
    public function updateVenueStatus(int $venueId, string $status): array
    {
        if ($venueId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid venue.'
            ];
        }

        if (!$this->venueRepository->findById($venueId)) {
            return [
                'success' => false,
                'message' => 'Venue not found.'
            ];
        }

        $status = strtolower(trim($status));

        if (!in_array($status, $this->allowedStatuses, true)) {
            return [
                'success' => false,
                'message' => 'Invalid venue status.'
            ];
        }

        try {
            $updated = $this->venueRepository->update(
                $venueId,
                [
                    'status' => $status
                ]
            );

            return [
                'success' => (bool) $updated,
                'message' => $updated
                    ? 'Venue status updated successfully.'
                    : 'Unable to update venue status.'
            ];

        } catch (PDOException $e) {
            error_log('Venue status update error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to update venue status.'
            ];
        }
    }

    /**
     * Delete a venue.
     */
    public function deleteVenue(int $venueId): array
    {
        if ($venueId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid venue.'
            ];
        }

        if (!$this->venueRepository->findById($venueId)) {
            return [
                'success' => false,
                'message' => 'Venue not found.'
            ];
        }

        try {
            $deleted = $this->venueRepository->delete($venueId);

            return [
                'success' => (bool) $deleted,
                'message' => $deleted
                    ? 'Venue deleted successfully.'
                    : 'Unable to delete venue.'
            ];

        } catch (PDOException $e) {
            error_log('Venue deletion error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to delete venue.'
            ];
        }
    }
}
