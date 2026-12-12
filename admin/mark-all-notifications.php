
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

$result = $notificationService->markAllAsRead(
    (int) $_SESSION['user']['id']
);

if (!$result['success']) {
    $_SESSION['notification_error'] = $result['message'];
} else {
    $_SESSION['notification_success'] =
        'Your personal notifications have been marked as read.';
}

header('Location: notifications.php');
exit;
