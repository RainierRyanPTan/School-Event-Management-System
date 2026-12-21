<?php

require_once __DIR__ . '/../config/bootstrap.php';

// ==========================================
// 1. ALLOW POST REQUESTS ONLY
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// ==========================================
// 2. VERIFY CSRF TOKEN
// ==========================================

if (!verifyCsrfRequest()) {

    // TEMPORARY: remove after fixing the login problem.
    error_log('CSRF check: cookie=' . (isset($_COOKIE[session_name()]) ? 'yes' : 'no')
        . ' posted=' . (empty($_POST['csrf_token']) ? 'no' : 'yes')
        . ' saved=' . (empty($_SESSION['csrf_token']) ? 'no' : 'yes'));

    $_SESSION['auth_error'] =
        'Your session expired or the security token is invalid. Please try again.';

    header('Location: login.php');
    exit;
}

// ==========================================
// 3. GET LOGIN FORM DATA
// ==========================================

$identifier = trim($_POST['identifier'] ?? '');
$password = $_POST['password'] ?? '';

if ($identifier === '' || $password === '') {

    $_SESSION['auth_error'] =
        'Please enter your username/email and password.';

    header('Location: login.php');
    exit;
}

// ==========================================
// 4. AUTHENTICATE USER
// ==========================================

$result = $authService->login($identifier, $password);

if (!$result['success']) {

    $_SESSION['auth_error'] = $result['message'];

    header('Location: login.php');
    exit;
}

// ==========================================
// 5. CREATE SECURE LOGIN SESSION
// ==========================================

session_regenerate_id(true);

// Generate a fresh CSRF token for the authenticated session.
unset($_SESSION['csrf_token']);

$user = $result['user'];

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

// ==========================================
// 6. REDIRECT BASED ON USER ROLE
// ==========================================

if ($user['role'] === 'admin') {

    header('Location: ../admin/dashboard.php');
    exit;
}

header('Location: ../student/dashboard.php');
exit;
