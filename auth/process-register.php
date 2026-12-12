
<?php

// ==========================================
// STUDENT REGISTRATION PROCESSOR
// AUTHENTICATION INTEGRATION
// ==========================================

require_once __DIR__ . '/../config/bootstrap.php';

// ==========================================
// 1. ALLOW POST REQUESTS ONLY
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.php');
    exit;
}

// ==========================================
// 2. VERIFY CSRF TOKEN
// ==========================================

if (!verifyCsrfRequest()) {
    $_SESSION['registration_error'] =
        'Your session expired or the security token is invalid. Please try again.';

    header('Location: register.php');
    exit;
}

// ==========================================
// 3. RETRIEVE FORM DATA
// ==========================================

$firstName = trim($_POST['first_name'] ?? '');
$middleName = trim($_POST['middle_name'] ?? '');
$lastName = trim($_POST['last_name'] ?? '');

$studentId = trim($_POST['student_id'] ?? '');
$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');

$contactNumber = trim($_POST['contact_number'] ?? '');
$course = trim($_POST['course'] ?? '');
$yearLevel = trim($_POST['year_level'] ?? '');

$section = trim($_POST['section'] ?? '');
$department = trim($_POST['department'] ?? '');

$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

$termsAccepted = isset($_POST['terms']) &&
    $_POST['terms'] === '1';

// ==========================================
// 4. VALIDATE REQUIRED INFORMATION
// ==========================================

if (
    $firstName === '' ||
    $lastName === '' ||
    $studentId === '' ||
    $username === '' ||
    $email === '' ||
    $course === '' ||
    $yearLevel === '' ||
    $department === '' ||
    $password === '' ||
    $confirmPassword === ''
) {
    $_SESSION['registration_error'] =
        'Please complete all required fields.';

    header('Location: register.php');
    exit;
}

// ==========================================
// 5. VALIDATE TERMS AND CONDITIONS
// ==========================================

if (!$termsAccepted) {
    $_SESSION['registration_error'] =
        'Please accept the registration policies before continuing.';

    header('Location: register.php');
    exit;
}

// ==========================================
// 6. VALIDATE EMAIL
// ==========================================

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['registration_error'] =
        'Please enter a valid email address.';

    header('Location: register.php');
    exit;
}

// ==========================================
// 7. VALIDATE USERNAME
// ==========================================

if (
    strlen($username) < 3 ||
    strlen($username) > 50
) {
    $_SESSION['registration_error'] =
        'Username must contain between 3 and 50 characters.';

    header('Location: register.php');
    exit;
}

// ==========================================
// 8. VALIDATE PASSWORD
// ==========================================

if (strlen($password) < 8) {
    $_SESSION['registration_error'] =
        'Your password must contain at least 8 characters.';

    header('Location: register.php');
    exit;
}

if ($password !== $confirmPassword) {
    $_SESSION['registration_error'] =
        'Your passwords do not match. Please try again.';

    header('Location: register.php');
    exit;
}

// ==========================================
// 9. VALIDATE YEAR LEVEL
// ==========================================

if (!in_array($yearLevel, ['1', '2', '3', '4', '5'], true)) {
    $_SESSION['registration_error'] =
        'Please select a valid year level.';

    header('Location: register.php');
    exit;
}

// ==========================================
// 10. VALIDATE COURSE
// ==========================================

$allowedCourses = [
    'BSIT',
    'BSCS',
    'BSIS',
    'BSA',
    'BSBA',
    'OTHER'
];

if (!in_array($course, $allowedCourses, true)) {
    $_SESSION['registration_error'] =
        'Please select a valid course or program.';

    header('Location: register.php');
    exit;
}

// ==========================================
// 11. VALIDATE DEPARTMENT
// ==========================================

$allowedDepartments = [
    'Department of Engineering',
    'College of Arts and Sciences',
    'Department of Maritime Engineering',
    'Basic Education Department'
];

if (!in_array($department, $allowedDepartments, true)) {
    $_SESSION['registration_error'] =
        'Please select a valid department.';

    header('Location: register.php');
    exit;
}

// ==========================================
// 12. PREPARE REGISTRATION DATA
// ==========================================

$registrationData = [

    'first_name' => $firstName,

    'middle_name' => $middleName !== ''
        ? $middleName
        : null,

    'last_name' => $lastName,

    'student_id' => $studentId,

    'username' => $username,

    'email' => $email,

    'contact_number' => $contactNumber !== ''
        ? $contactNumber
        : null,

    'course' => $course,

    'year_level' => (int) $yearLevel,

    'section' => $section !== ''
        ? $section
        : null,

    'department' => $department,

    'password' => $password

];

// ==========================================
// 13. REGISTER STUDENT ACCOUNT
// ==========================================

$result = $authService->register($registrationData);

if (!$result['success']) {
    $_SESSION['registration_error'] = $result['message'];

    header('Location: register.php');
    exit;
}

// ==========================================
// 14. REGISTRATION SUCCESS
// ==========================================

$_SESSION['registration_success'] =
    'Your student account has been created successfully! You may now sign in.';

unset($_SESSION['csrf_token']);

header('Location: register.php');
exit;
