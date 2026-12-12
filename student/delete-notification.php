
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: notifications.php');
    exit;
}

verifyCsrfRequest();

$notificationId = filter_input(
    INPUT_POST,
    'notification_id',
    FILTER_VALIDATE_INT
);

if (!$notificationId || $notificationId <= 0) {
    $_SESSION['notification_error'] = 'Invalid notification selected.';
    header('Location: notifications.php');
    exit;
}

$result = $notificationService->deleteNotification(
    (int) $notificationId,
    (int) $_SESSION['user']['id']
);

if (!empty($result['success'])) {
    $_SESSION['notification_success'] = $result['message'];
} else {
    $_SESSION['notification_error'] = $result['message'];
}

header('Location: notifications.php');
exit;
