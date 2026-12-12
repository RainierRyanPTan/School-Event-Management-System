
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: events.php');
    exit;
}

if (!verifyCsrfRequest()) {
    $_SESSION['event_error'] =
        'Your session expired or the security token is invalid. Please try again.';

    header('Location: events.php');
    exit;
}

$eventId = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);

if (!$eventId || $eventId <= 0) {
    $_SESSION['event_error'] = 'Invalid event selected.';
    header('Location: events.php');
    exit;
}

// Confirm that the event exists.
$event = $eventService->getEvent($eventId);

if (!$event) {
    $_SESSION['event_error'] = 'The selected event could not be found.';
    header('Location: events.php');
    exit;
}

// Protect existing student registration records.
$registrations = $registrationService->getAllRegistrations();

foreach ($registrations as $registration) {
    if ((int) $registration['event_id'] === $eventId) {
        $_SESSION['event_error'] =
            'This event cannot be deleted because student registration records are associated with it. You may cancel the event instead.';

        header('Location: events.php');
        exit;
    }
}

// Delete the event.
$result = $eventService->deleteEvent($eventId);

if (!$result['success']) {
    $_SESSION['event_error'] = $result['message'];
    header('Location: events.php');
    exit;
}

$_SESSION['event_success'] = $result['message'];

header('Location: events.php');
exit;
