
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('student');

/*
 * Only POST requests are allowed.
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my-registrations.php');
    exit;
}

/*
 * Validate the CSRF token.
 */
verifyCsrfRequest();

/*
 * Validate the registration ID.
 */
$registrationId = filter_input(
    INPUT_POST,
    'registration_id',
    FILTER_VALIDATE_INT
);

if (!$registrationId || $registrationId <= 0) {
    $_SESSION['registration_error'] = 'Invalid registration selected.';
    header('Location: my-registrations.php');
    exit;
}

/*
 * Cancel the registration through RegistrationService.
 *
 * The service checks that:
 * - The registration belongs to the logged-in student.
 * - The registration is pending or approved.
 */
$result = $registrationService->cancelRegistration(
    (int) $registrationId,
    (int) $_SESSION['user']['id']
);

if (!empty($result['success'])) {
    $_SESSION['registration_success'] = $result['message']
        ?? 'Your event registration has been cancelled successfully.';
} else {
    $_SESSION['registration_error'] = $result['message']
        ?? 'Unable to cancel your registration. Please try again.';
}

header('Location: my-registrations.php');
exit;
