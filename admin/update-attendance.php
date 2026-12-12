
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: attendance.php');
    exit;
}

if (!verifyCsrfRequest()) {
    $_SESSION['attendance_error'] =
        'Your session expired or the security token is invalid. Please try again.';

    header('Location: attendance.php');
    exit;
}

$registrationId = filter_input(
    INPUT_POST,
    'registration_id',
    FILTER_VALIDATE_INT
);

$status = strtolower(trim($_POST['status'] ?? ''));

if (!$registrationId || $registrationId <= 0) {
    $_SESSION['attendance_error'] = 'Invalid student registration selected.';

    header('Location: attendance.php');
    exit;
}

if (!in_array($status, ['present', 'absent'], true)) {
    $_SESSION['attendance_error'] = 'Invalid attendance status selected.';

    header('Location: attendance.php');
    exit;
}

$result = $attendanceService->recordAttendance(
    $registrationId,
    $status,
    (int) $_SESSION['user']['id']
);

if (!$result['success']) {
    $_SESSION['attendance_error'] = $result['message'];

    header('Location: attendance.php');
    exit;
}

$_SESSION['attendance_success'] = $result['message'];

header('Location: attendance.php');
exit;
