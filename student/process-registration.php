
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: events.php');
    exit;
}

if (!verifyCsrfRequest()) {
    $_SESSION['registration_error'] =
        'Your session expired or the security token is invalid. Please try again.';

    header('Location: events.php');
    exit;
}

$eventId = filter_input(
    INPUT_POST,
    'event_id',
    FILTER_VALIDATE_INT
);

if (!$eventId || $eventId <= 0) {
    $_SESSION['registration_error'] = 'Invalid event selected.';

    header('Location: events.php');
    exit;
}

// Verify that the student accepted the confirmation statement.
if (($_POST['agree'] ?? '') !== 'yes') {
    $_SESSION['registration_error'] =
        'Please confirm that your information is accurate.';

    header('Location: register-event.php?id=' . $eventId);
    exit;
}

// Collect only fields accepted by RegistrationService.
$formData = [
    'student_id' => trim($_POST['student_id'] ?? ''),
    'course' => trim($_POST['course'] ?? ''),
    'year_level' => trim($_POST['year_level'] ?? ''),
    'contact_number' => trim($_POST['contact_number'] ?? ''),
    'remarks' => trim($_POST['remarks'] ?? '')
];

$result = $registrationService->registerStudent(
    (int) $_SESSION['user']['id'],
    $eventId,
    $formData
);

if (!$result['success']) {
    $_SESSION['registration_error'] = $result['message'];

    header('Location: register-event.php?id=' . $eventId);
    exit;
}

// Redirect to the confirmation page using the saved registration ID.
header(
    'Location: registration-confirmation.php?id=' .
    (int) $result['registration_id']
);
exit;
