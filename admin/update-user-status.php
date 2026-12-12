
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: users.php');
    exit;
}

verifyCsrfRequest();

$userId = filter_input(
    INPUT_POST,
    'user_id',
    FILTER_VALIDATE_INT
);

$status = isset($_POST['status']) && is_string($_POST['status'])
    ? strtolower(trim($_POST['status']))
    : '';

if (!$userId || $userId <= 0 || !in_array($status, ['active', 'inactive'], true)) {
    $_SESSION['user_management_error'] = 'Invalid account information.';
    header('Location: users.php');
    exit;
}

$result = $userService->updateUserStatus(
    (int) $userId,
    $status,
    (int) $_SESSION['user']['id']
);

if (!empty($result['success'])) {
    $_SESSION['user_management_success'] = $result['message'];
} else {
    $_SESSION['user_management_error'] = $result['message'];
}

header('Location: users.php');
exit;
