
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('student');

$basePath = '../';
$pageTitle = 'My Profile';
$pageDescription = 'View and manage your student account.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student';
$activePage = 'profile';

// Retrieve profile messages.
$profileError = $_SESSION['profile_error'] ?? '';
$profileSuccess = $_SESSION['profile_success'] ?? '';

unset($_SESSION['profile_error'], $_SESSION['profile_success']);

// Retrieve student profile from database.
$student = $profileService->getProfile(
    (int) $_SESSION['user']['id']
);

if (!$student) {
    http_response_code(404);
    exit('Student profile could not be found.');
}

// Prepare full name.
$fullName = trim(
    ($student['first_name'] ?? '') . ' ' .
    ($student['middle_name'] ?? '') . ' ' .
    ($student['last_name'] ?? '')
);

// Generate initials.
$initials = strtoupper(
    substr($student['first_name'] ?? '', 0, 1) .
    substr($student['last_name'] ?? '', 0, 1)
);

if ($initials === '') {
    $initials = 'ST';
}

// Format year level.
$yearLevel = $student['year_level'] ?? '';

if (is_numeric($yearLevel)) {
    $yearNumber = (int) $yearLevel;

    $suffix = 'th';

    if ($yearNumber % 100 < 11 || $yearNumber % 100 > 13) {
        if ($yearNumber % 10 === 1) {
            $suffix = 'st';
        } elseif ($yearNumber % 10 === 2) {
            $suffix = 'nd';
        } elseif ($yearNumber % 10 === 3) {
            $suffix = 'rd';
        }
    }

    $yearLevel = $yearNumber . $suffix . ' Year';
}

// Format account creation date.
$accountCreated = 'Not available';

if (!empty($student['created_at'])) {
    $timestamp = strtotime($student['created_at']);

    if ($timestamp !== false) {
        $accountCreated = date('F d, Y', $timestamp);
    }
}

// Safe output helper.
$displayValue = static function ($value): string {
    $value = trim((string) ($value ?? ''));

    return htmlspecialchars(
        $value !== '' ? $value : '—',
        ENT_QUOTES,
        'UTF-8'
    );
};

// Account status.
$isActive = strtolower($student['status'] ?? 'inactive') === 'active';

include '../includes/header.php';
include '../includes/student-sidebar.php';
?>

<main class="portal-content">

    <div class="student-page-heading">
        <div>
            <span class="student-eyebrow">STUDENT PORTAL</span>
            <h1>My Profile</h1>
            <p>View and manage your personal account information.</p>
        </div>
    </div>

    <!-- PROFILE OVERVIEW -->
    <section class="student-profile-overview">

        <div class="student-profile-avatar">
            <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8'); ?>
        </div>

        <div class="student-profile-identity">

            <span class="student-eyebrow">STUDENT ACCOUNT</span>

            <h2><?= $displayValue($fullName); ?></h2>

            <p><?= $displayValue($student['student_id'] ?? ''); ?></p>

            <span class="student-profile-enrollment">
                <i class="fa-solid fa-circle-check"></i>
                <?= $isActive ? 'Active Account' : 'Inactive Account'; ?>
            </span>

        </div>

        <div class="student-profile-actions">
            <a href="#personal-information" class="student-primary-button">
                <i class="fa-solid fa-pen"></i>
                Edit Profile
            </a>
        </div>

    </section>

    <!-- PROFILE CONTENT -->
    <div class="student-profile-layout">

        <!-- PERSONAL INFORMATION -->
        <section class="student-detail-panel student-profile-panel">

            <div class="student-section-heading">
                <div>
                    <h2>Personal Information</h2>
                    <p>Update your personal account information.</p>
                </div>
                <i class="fa-regular fa-user"></i>
            </div>

            <?php if ($profileError !== ''): ?>
                <div class="auth-error-message" role="alert">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($profileError, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <?php if ($profileSuccess !== ''): ?>
                <div class="auth-success-message" role="status">
                    <i class="fa-solid fa-circle-check"></i>
                    <?= htmlspecialchars($profileSuccess, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form
                action="update-profile.php"
                method="POST"
                class="student-profile-form"
            >

                <?= csrfTokenField(); ?>

                <div class="student-profile-information-grid"
                     id="personal-information">

                    <div class="student-profile-field">
                        <label for="first_name">First Name</label>
                        <input
                            type="text"
                            id="first_name"
                            name="first_name"
                            value="<?= $displayValue($student['first_name'] ?? ''); ?>"
                            maxlength="100"
                            required
                        >
                    </div>

                    <div class="student-profile-field">
                        <label for="middle_name">Middle Name</label>
                        <input
                            type="text"
                            id="middle_name"
                            name="middle_name"
                            value="<?= $displayValue($student['middle_name'] ?? ''); ?>"
                            maxlength="100"
                        >
                    </div>

                    <div class="student-profile-field">
                        <label for="last_name">Last Name</label>
                        <input
                            type="text"
                            id="last_name"
                            name="last_name"
                            value="<?= $displayValue($student['last_name'] ?? ''); ?>"
                            maxlength="100"
                            required
                        >
                    </div>

                    <div class="student-profile-field">
                        <label for="student_id">Student ID</label>
                        <input
                            type="text"
                            id="student_id"
                            value="<?= $displayValue($student['student_id'] ?? ''); ?>"
                            disabled
                        >
                    </div>

                    <div class="student-profile-field">
                        <label for="username">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="<?= $displayValue($student['username'] ?? ''); ?>"
                            maxlength="50"
                            required
                        >
                    </div>

                    <div class="student-profile-field">
                        <label for="email">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= $displayValue($student['email'] ?? ''); ?>"
                            maxlength="150"
                            required
                        >
                    </div>

                    <div class="student-profile-field">
                        <label for="contact_number">Contact Number</label>
                        <input
                            type="tel"
                            id="contact_number"
                            name="contact_number"
                            value="<?= $displayValue($student['contact_number'] ?? ''); ?>"
                        >
                    </div>

                </div>

                <!-- ACADEMIC INFORMATION -->
                <div class="student-section-heading">
                    <div>
                        <h2>Academic Information</h2>
                        <p>Update your academic details.</p>
                    </div>
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>

                <div class="student-profile-information-grid">

                    <div class="student-profile-field full">
                        <label for="course">Course / Program</label>
                        <input
                            type="text"
                            id="course"
                            name="course"
                            value="<?= $displayValue($student['course'] ?? ''); ?>"
                        >
                    </div>

                    <div class="student-profile-field">
                        <label for="year_level">Year Level</label>
                        <select id="year_level" name="year_level">
                            <option value="">Select Year Level</option>

                            <?php for ($year = 1; $year <= 5; $year++): ?>
                                <option
                                    value="<?= $year; ?>"
                                    <?= (string) ($student['year_level'] ?? '') === (string) $year ? 'selected' : ''; ?>
                                >
                                    <?= $year; ?><?= $year === 1 ? 'st' : ($year === 2 ? 'nd' : ($year === 3 ? 'rd' : 'th')); ?> Year
                                </option>
                            <?php endfor; ?>

                        </select>
                    </div>

                    <div class="student-profile-field">
                        <label for="section">Section</label>
                        <input
                            type="text"
                            id="section"
                            name="section"
                            value="<?= $displayValue($student['section'] ?? ''); ?>"
                        >
                    </div>

                    <div class="student-profile-field full">
                        <label for="department">Department</label>
                        <select id="department" name="department">
                            <option value="">Select Department</option>

                            <?php
                            $departments = [
                                'Department of Engineering',
                                'College of Arts and Sciences',
                                'Department of Maritime Engineering',
                                'Basic Education Department'
                            ];
                            ?>

                            <?php foreach ($departments as $department): ?>
                                <option
                                    value="<?= htmlspecialchars($department, ENT_QUOTES, 'UTF-8'); ?>"
                                    <?= ($student['department'] ?? '') === $department ? 'selected' : ''; ?>
                                >
                                    <?= htmlspecialchars($department, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                </div>

                <div class="student-profile-form-actions">

                    <button type="reset" class="student-outline-button">
                        Reset
                    </button>

                    <button type="submit" class="student-primary-button">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Save Changes
                    </button>

                </div>

            </form>

        </section>

        <!-- ACCOUNT INFORMATION -->
        <section class="student-detail-panel student-profile-panel">

            <div class="student-section-heading">
                <div>
                    <h2>Account Information</h2>
                    <p>Basic information about your account.</p>
                </div>
                <i class="fa-solid fa-shield-halved"></i>
            </div>

            <div class="student-profile-information-grid">

                <div class="student-profile-field">
                    <span>Account Type</span>
                    <strong>Student</strong>
                </div>

                <div class="student-profile-field">
                    <span>Account Created</span>
                    <strong><?= $displayValue($accountCreated); ?></strong>
                </div>

                <div class="student-profile-field">
                    <span>Account Status</span>
                    <strong class="student-profile-active">
                        <?= $isActive ? 'Active' : 'Inactive'; ?>
                    </strong>
                </div>

            </div>

        </section>

        
<!-- ACCOUNT SECURITY -->
<section class="student-detail-panel student-profile-panel">

    <div class="student-section-heading">
        <div>
            <h2>Account Security</h2>
            <p>Manage your account password.</p>
        </div>
        <i class="fa-solid fa-lock"></i>
    </div>

    <?php
    $passwordError = $_SESSION['password_error'] ?? '';
    $passwordSuccess = $_SESSION['password_success'] ?? '';

    unset(
        $_SESSION['password_error'],
        $_SESSION['password_success']
    );
    ?>

    <?php if ($passwordError !== ''): ?>
        <div class="auth-error-message" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?= htmlspecialchars($passwordError, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php if ($passwordSuccess !== ''): ?>
        <div class="auth-success-message" role="status">
            <i class="fa-solid fa-circle-check"></i>
            <?= htmlspecialchars($passwordSuccess, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <form
        action="update-password.php"
        method="POST"
        class="student-profile-form"
    >

        <?= csrfTokenField(); ?>

        <div class="student-profile-information-grid">

            <div class="student-profile-field full">
                <label for="current_password">Current Password</label>
                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    placeholder="Enter your current password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <div class="student-profile-field">
                <label for="new_password">New Password</label>
                <input
                    type="password"
                    id="new_password"
                    name="new_password"
                    placeholder="Enter your new password"
                    autocomplete="new-password"
                    minlength="8"
                    required
                >
            </div>

            <div class="student-profile-field">
                <label for="confirm_password">Confirm New Password</label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Confirm your new password"
                    autocomplete="new-password"
                    minlength="8"
                    required
                >
            </div>

        </div>

        <div class="student-profile-form-actions">

            <button type="reset" class="student-outline-button">
                Reset
            </button>

            <button type="submit" class="student-primary-button">
                <i class="fa-solid fa-lock"></i>
                Update Password
            </button>

        </div>

    </form>

</section>


    </div>

</main>

<?php include '../includes/footer.php'; ?>
