
<?php

// ==========================================
// USER LOGOUT PROCESSOR
// AUTHENTICATION INTEGRATION
// ==========================================

// Load the application configuration.
require_once __DIR__ . '/../config/bootstrap.php';

// ==========================================
// 1. ALLOW POST REQUESTS ONLY
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../student/dashboard.php');
    exit;
}

// ==========================================
// 2. VERIFY CSRF TOKEN
// ==========================================

if (!verifyCsrfRequest()) {
    header('Location: ../student/dashboard.php');
    exit;
}

// ==========================================
// 3. CLEAR SESSION DATA
// ==========================================

$_SESSION = [];

// ==========================================
// 4. REMOVE SESSION COOKIE
// ==========================================

if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax'
        ]
    );

}

// ==========================================
// 5. DESTROY SESSION
// ==========================================

session_destroy();

// ==========================================
// 6. REDIRECT TO LOGIN PAGE
// ==========================================

header('Location: login.php');
exit;
