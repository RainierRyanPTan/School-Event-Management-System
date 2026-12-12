
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: profile.php');
    exit;
}

// Verify CSRF token.
if (!verifyCsrfRequest()) {
    $_SESSION['profile_error'] =
        'Your session expired or the security token is invalid. Please try again.';

    header('Location: profile.php');
    exit;
}

// Collect submitted profile information.
$profileData = [
    'first_name' => $_POST['first_name'] ?? '',
    'middle_name' => $_POST['middle_name'] ?? '',
    'last_name' => $_POST['last_name'] ?? '',
    'username' => $_POST['username'] ?? '',
    'email' => $_POST['email'] ?? '',
    'contact_number' => $_POST['contact_number'] ?? '',
    'course' => $_POST['course'] ?? '',
    'year_level' => $_POST['year_level'] ?? '',
    'section' => $_POST['section'] ?? '',
    'department' => $_POST['department'] ?? ''
];

// Update profile through the Business Logic Layer.
$result = $profileService->updateProfile(
    (int) $_SESSION['user']['id'],
    $profileData
);

if (!$result['success']) {
    $_SESSION['profile_error'] = $result['message'];
    header('Location: profile.php');
    exit;
}

// Retrieve updated account information.
$updatedProfile = $profileService->getProfile(
    (int) $_SESSION['user']['id']
);

// Update session information.
if ($updatedProfile) {
    $_SESSION['user']['name'] = trim(
        $updatedProfile['first_name'] . ' ' .
        ($updatedProfile['middle_name'] ?? '') . ' ' .
        $updatedProfile['last_name']
    );

    $_SESSION['user']['username'] = $updatedProfile['username'];
    $_SESSION['user']['email'] = $updatedProfile['email'];
}

$_SESSION['profile_success'] = $result['message'];

header('Location: profile.php');
exit;
