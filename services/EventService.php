
<?php

/**
 * EVENT SERVICE
 * Business Logic Layer
 *
 * Handles event validation and management rules.
 */

require_once __DIR__ . '/../repositories/EventRepository.php';
require_once __DIR__ . '/../repositories/CategoryRepository.php';
require_once __DIR__ . '/../repositories/VenueRepository.php';

class EventService
{
    private EventRepository $eventRepository;
    private CategoryRepository $categoryRepository;
    private VenueRepository $venueRepository;

    private array $allowedStatuses = [
        'draft',
        'open',
        'full',
        'cancelled',
        'completed'
    ];

    public function __construct(
        EventRepository $eventRepository,
        CategoryRepository $categoryRepository,
        VenueRepository $venueRepository
    ) {
        $this->eventRepository = $eventRepository;
        $this->categoryRepository = $categoryRepository;
        $this->venueRepository = $venueRepository;
    }

    /**
     * Validate event information.
     */
    private function validateEvent(array $data): array
    {
        $requiredFields = [
            'title',
            'description',
            'event_date',
            'start_time',
            'end_time',
            'capacity'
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

        $title = trim($data['title']);
        $description = trim($data['description']);

        if (strlen($title) > 200) {
            return [
                'success' => false,
                'message' => 'Event title must not exceed 200 characters.'
            ];
        }

        if (!is_numeric($data['capacity'])) {
            return [
                'success' => false,
                'message' => 'Event capacity must be a valid number.'
            ];
        }

        $capacity = filter_var(
            $data['capacity'],
            FILTER_VALIDATE_INT
        );

        if ($capacity === false || $capacity <= 0) {
            return [
                'success' => false,
                'message' => 'Event capacity must be a positive whole number.'
            ];
        }

        $date = DateTime::createFromFormat(
            '!Y-m-d',
            $data['event_date']
        );

        if (
            !$date ||
            $date->format('Y-m-d') !== $data['event_date']
        ) {
            return [
                'success' => false,
                'message' => 'Please provide a valid event date.'
            ];
        }

        $startTime = DateTime::createFromFormat(
            '!H:i',
            $data['start_time']
        );

        $endTime = DateTime::createFromFormat(
            '!H:i',
            $data['end_time']
        );

        if (!$startTime || !$endTime) {
            return [
                'success' => false,
                'message' => 'Please provide valid event times.'
            ];
        }

        if ($endTime <= $startTime) {
            return [
                'success' => false,
                'message' => 'Event end time must be later than start time.'
            ];
        }

        $status = $data['status'] ?? 'draft';

        if (!in_array($status, $this->allowedStatuses, true)) {
            return [
                'success' => false,
                'message' => 'Invalid event status.'
            ];
        }

        return [
            'success' => true,
            'message' => 'Event information is valid.'
        ];
    }

    /**
     * Validate category and venue selections.
     */
    private function validateRelations(array $data): array
    {
        if (!empty($data['category_id'])) {
            if (
                !$this->categoryRepository->findById(
                    (int) $data['category_id']
                )
            ) {
                return [
                    'success' => false,
                    'message' => 'Selected event category does not exist.'
                ];
            }
        }

        if (!empty($data['venue_id'])) {
            $venue = $this->venueRepository->findById(
                (int) $data['venue_id']
            );

            if (!$venue) {
                return [
                    'success' => false,
                    'message' => 'Selected venue does not exist.'
                ];
            }

            if (
                ($data['status'] ?? 'draft') === 'open' &&
                $venue['status'] !== 'available'
            ) {
                return [
                    'success' => false,
                    'message' => 'Cannot publish an event at an unavailable venue.'
                ];
            }
        }

        return [
            'success' => true,
            'message' => 'Category and venue selections are valid.'
        ];
    }

    /**
     * Retrieve all events.
     */
    public function getAllEvents(): array
    {
        return $this->eventRepository->getAll();
    }

    /**
     * Retrieve events open for student browsing.
     */
    public function getOpenEvents(): array
    {
        return $this->eventRepository->getOpenEvents();
    }

    /**
     * Retrieve one event.
     */
    public function getEvent(int $id): array|false
    {
        if ($id <= 0) {
            return false;
        }

        return $this->eventRepository->findById($id);
    }

    /**
     * Create a new event.
     */
    public function createEvent(array $data): array
    {
        $validation = $this->validateEvent($data);

        if (!$validation['success']) {
            return $validation;
        }

        $relations = $this->validateRelations($data);

        if (!$relations['success']) {
            return $relations;
        }

        try {
            $eventId = $this->eventRepository->create([
                'title' => trim($data['title']),
                'description' => trim($data['description']),
                'category_id' => !empty($data['category_id'])
                    ? (int) $data['category_id']
                    : null,
                'venue_id' => !empty($data['venue_id'])
                    ? (int) $data['venue_id']
                    : null,
                'event_date' => $data['event_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'capacity' => (int) $data['capacity'],
                'status' => $data['status'] ?? 'draft',
                'created_by' => $data['created_by'] ?? null
            ]);

            return [
                'success' => true,
                'message' => 'Event created successfully.',
                'event_id' => $eventId
            ];

        } catch (PDOException $e) {
            error_log('Event creation error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to create event. Please try again.'
            ];
        }
    }

    /**
     * Update an existing event.
     */
    public function updateEvent(int $id, array $data): array
    {
        $event = $this->eventRepository->findById($id);

        if (!$event) {
            return [
                'success' => false,
                'message' => 'Event not found.'
            ];
        }

        $validation = $this->validateEvent($data);

        if (!$validation['success']) {
            return $validation;
        }

        $relations = $this->validateRelations($data);

        if (!$relations['success']) {
            return $relations;
        }

        $activeRegistrations = $this->eventRepository
            ->countRegistrations($id);

        if ((int) $data['capacity'] < $activeRegistrations) {
            return [
                'success' => false,
                'message' => 'Event capacity cannot be lower than its active registrations.'
            ];
        }

        try {
            $this->eventRepository->update($id, [
                'title' => trim($data['title']),
                'description' => trim($data['description']),
                'category_id' => !empty($data['category_id'])
                    ? (int) $data['category_id']
                    : null,
                'venue_id' => !empty($data['venue_id'])
                    ? (int) $data['venue_id']
                    : null,
                'event_date' => $data['event_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'capacity' => (int) $data['capacity'],
                'status' => $data['status']
            ]);

            return [
                'success' => true,
                'message' => 'Event updated successfully.'
            ];

        } catch (PDOException $e) {
            error_log('Event update error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to update event. Please try again.'
            ];
        }
    }

    /**
     * Delete an event.
     */
    public function deleteEvent(int $id): array
    {
        if ($id <= 0 || !$this->eventRepository->findById($id)) {
            return [
                'success' => false,
                'message' => 'Event not found.'
            ];
        }

        try {
            $this->eventRepository->delete($id);

            return [
                'success' => true,
                'message' => 'Event deleted successfully.'
            ];

        } catch (PDOException $e) {
            error_log('Event deletion error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to delete event. Please try again.'
            ];
        }
    }
}
