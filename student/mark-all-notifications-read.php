
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: notifications.php');
    exit;
}

verifyCsrfRequest();

$result = $notificationService->markAllAsRead(
    (int) $_SESSION['user']['id']
);

if (!empty($result['success'])) {
    $_SESSION['notification_success'] = $result['message'];
} else {
    $_SESSION['notification_error'] = $result['message'];
}

header('Location: notifications.php');
exit;
