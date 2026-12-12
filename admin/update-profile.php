
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');

// Accept POST requests only.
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

$userId = (int) $_SESSION['user']['id'];

// Retrieve existing profile so read-only information is preserved.
$currentProfile = $profileService->getProfile($userId);

if (!$currentProfile) {
    $_SESSION['profile_error'] = 'Administrator profile could not be found.';
    header('Location: profile.php');
    exit;
}

// Collect editable information and preserve other account fields.
$profileData = [
    'first_name' => $_POST['first_name'] ?? '',
    'middle_name' => $_POST['middle_name'] ?? '',
    'last_name' => $_POST['last_name'] ?? '',
    'username' => $_POST['username'] ?? '',
    'email' => $_POST['email'] ?? '',
    'contact_number' => $_POST['contact_number'] ?? '',

    // Preserve academic and department information.
    'course' => $currentProfile['course'] ?? '',
    'year_level' => $currentProfile['year_level'] ?? '',
    'section' => $currentProfile['section'] ?? '',
    'department' => $currentProfile['department'] ?? ''
];

// Update through the Business Logic Layer.
$result = $profileService->updateProfile($userId, $profileData);

if (!$result['success']) {
    $_SESSION['profile_error'] = $result['message'];
    header('Location: profile.php');
    exit;
}

// Retrieve the updated profile.
$updatedProfile = $profileService->getProfile($userId);

if ($updatedProfile) {
    // Refresh session information.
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
