
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('student');

// Accept POST requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: profile.php');
    exit;
}

// Verify CSRF token.
if (!verifyCsrfRequest()) {
    $_SESSION['password_error'] =
        'Your session expired or the security token is invalid. Please try again.';

    header('Location: profile.php');
    exit;
}

// Retrieve submitted passwords.
$currentPassword = $_POST['current_password'] ?? '';
$newPassword = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

// Check required fields.
if (
    $currentPassword === '' ||
    $newPassword === '' ||
    $confirmPassword === ''
) {
    $_SESSION['password_error'] =
        'Please complete all password fields.';

    header('Location: profile.php');
    exit;
}

// Check password confirmation.
if ($newPassword !== $confirmPassword) {
    $_SESSION['password_error'] =
        'The new password and confirmation do not match.';

    header('Location: profile.php');
    exit;
}

// Change password through AuthService.
$result = $authService->changePassword(
    (int) $_SESSION['user']['id'],
    $currentPassword,
    $newPassword
);

if (!$result['success']) {
    $_SESSION['password_error'] = $result['message'];

    header('Location: profile.php');
    exit;
}

// Store success message.
$_SESSION['password_success'] = $result['message'];

header('Location: profile.php');
exit;
