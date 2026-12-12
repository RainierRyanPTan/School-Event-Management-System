
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');

// Accept POST requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: events.php');
    exit;
}

// Verify CSRF token.
if (!verifyCsrfRequest()) {
    $_SESSION['event_error'] =
        'Your session expired or the security token is invalid. Please try again.';

    header('Location: events.php');
    exit;
}

// Retrieve submitted information.
$eventId = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);

$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$categoryId = $_POST['category_id'] ?? '';
$venueId = $_POST['venue_id'] ?? '';
$eventDate = trim($_POST['event_date'] ?? '');
$startTime = trim($_POST['start_time'] ?? '');
$endTime = trim($_POST['end_time'] ?? '');
$capacity = trim($_POST['capacity'] ?? '');
$status = trim($_POST['status'] ?? 'draft');

// Validate optional category ID.
if ($categoryId === '') {
    $categoryId = null;
} elseif (
    !ctype_digit((string) $categoryId) ||
    (int) $categoryId <= 0
) {
    $_SESSION['event_error'] = 'Please select a valid category.';
    header('Location: events.php');
    exit;
} else {
    $categoryId = (int) $categoryId;
}

// Validate optional venue ID.
if ($venueId === '') {
    $venueId = null;
} elseif (
    !ctype_digit((string) $venueId) ||
    (int) $venueId <= 0
) {
    $_SESSION['event_error'] = 'Please select a valid venue.';
    header('Location: events.php');
    exit;
} else {
    $venueId = (int) $venueId;
}

// Validate event ID.
if (
    isset($_POST['event_id']) &&
    $_POST['event_id'] !== '' &&
    ($eventId === false || $eventId <= 0)
) {
    $_SESSION['event_error'] = 'Invalid event selected.';
    header('Location: events.php');
    exit;
}

// Prepare event information.
$eventData = [
    'title' => $title,
    'description' => $description,
    'category_id' => $categoryId,
    'venue_id' => $venueId,
    'event_date' => $eventDate,
    'start_time' => $startTime,
    'end_time' => $endTime,
    'capacity' => $capacity,
    'status' => $status,
    'created_by' => (int) $_SESSION['user']['id']
];

// Create or update.
if ($eventId) {
    $result = $eventService->updateEvent($eventId, $eventData);
} else {
    $result = $eventService->createEvent($eventData);
}

// Handle result.
if (!$result['success']) {
    $_SESSION['event_error'] = $result['message'];

    header('Location: events.php');
    exit;
}

$_SESSION['event_success'] = $result['message'];

header('Location: events.php');
exit;
