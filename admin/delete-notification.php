
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: notifications.php');
    exit;
}

if (!verifyCsrfRequest()) {
    $_SESSION['notification_error'] =
        'Your session expired or the security token is invalid.';

    header('Location: notifications.php');
    exit;
}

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
    $notificationId,
    (int) $_SESSION['user']['id']
);

if (!$result['success']) {
    $_SESSION['notification_error'] = $result['message'];
} else {
    $_SESSION['notification_success'] = $result['message'];
}

header('Location: notifications.php');
exit;
