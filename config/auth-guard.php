
<?php

/**
 * AUTHENTICATION GUARD
 *
 * Protects Student and Admin pages
 * from unauthorized access.
 */

require_once __DIR__ . '/bootstrap.php';

/**
 * Require the user to be logged in
 * with the correct account role.
 */
function requireRole(string $requiredRole): void
{
    // Check whether a user is logged in.
    if (
        !isset($_SESSION['user']) ||
        !isset($_SESSION['user']['id']) ||
        !isset($_SESSION['user']['role'])
    ) {
        header('Location: ../auth/login.php');
        exit;
    }

    $currentRole = $_SESSION['user']['role'];

    // Check whether the user's role is valid.
    if (!in_array($currentRole, ['student', 'admin'], true)) {
        header('Location: ../auth/login.php');
        exit;
    }

    // Check whether the user has permission to access this page.
    if ($currentRole !== $requiredRole) {

        // Redirect the user to their correct dashboard.
        if ($currentRole === 'admin') {
            header('Location: ../admin/dashboard.php');
            exit;
        }

        if ($currentRole === 'student') {
            header('Location: ../student/dashboard.php');
            exit;
        }
    }
}
