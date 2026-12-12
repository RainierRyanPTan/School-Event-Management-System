
<?php

require_once __DIR__ . '/../config/bootstrap.php';

// Accept POST requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin-login.php');
    exit;
}

// Verify CSRF token.
if (!verifyCsrfRequest()) {
    $_SESSION['auth_error'] =
        'Your session expired or the security token is invalid. Please try again.';

    header('Location: admin-login.php');
    exit;
}

// Retrieve submitted credentials.
$identifier = trim($_POST['identifier'] ?? '');
$password = $_POST['password'] ?? '';

if ($identifier === '' || $password === '') {
    $_SESSION['auth_error'] =
        'Please enter your administrator email and password.';

    header('Location: admin-login.php');
    exit;
}

// Authenticate using the existing AuthService.
$result = $authService->login($identifier, $password);

if (!$result['success']) {
    $_SESSION['auth_error'] = $result['message'];

    header('Location: admin-login.php');
    exit;
}

$user = $result['user'];

// Only administrators may use this login page.
if ($user['role'] !== 'admin') {
    $_SESSION['auth_error'] =
        'Access denied. This login page is for administrators only.';

    header('Location: admin-login.php');
    exit;
}

// Regenerate session ID after successful authentication.
session_regenerate_id(true);
unset($_SESSION['csrf_token']);

// Store authenticated administrator information.
$_SESSION['user'] = [
    'id' => (int) $user['id'],
    'name' => trim(
        $user['first_name'] . ' ' .
        ($user['middle_name'] ?? '') . ' ' .
        $user['last_name']
    ),
    'username' => $user['username'],
    'email' => $user['email'],
    'role' => $user['role']
];

// Redirect to Admin Dashboard.
header('Location: ../admin/dashboard.php');
exit;
