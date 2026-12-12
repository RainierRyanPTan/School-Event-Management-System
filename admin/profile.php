
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');

$basePath = '../';
$pageTitle = 'My Profile';
$pageDescription = 'Manage your administrator account information.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student Council Admin';
$activePage = 'profile';

// Retrieve profile messages.
$profileError = $_SESSION['profile_error'] ?? '';
$profileSuccess = $_SESSION['profile_success'] ?? '';

unset($_SESSION['profile_error'], $_SESSION['profile_success']);

// Retrieve the logged-in administrator's profile.
$adminProfile = $profileService->getProfile(
    (int) $_SESSION['user']['id']
);

if (!$adminProfile) {
    http_response_code(404);
    exit('Administrator profile could not be found.');
}

// Prepare full name.
$fullName = trim(
    ($adminProfile['first_name'] ?? '') . ' ' .
    ($adminProfile['middle_name'] ?? '') . ' ' .
    ($adminProfile['last_name'] ?? '')
);

// Generate initials.
$initials = strtoupper(
    substr($adminProfile['first_name'] ?? '', 0, 1) .
    substr($adminProfile['last_name'] ?? '', 0, 1)
);

if ($initials === '') {
    $initials = 'AD';
}

// Format account creation date.
$memberSince = 'Not available';

if (!empty($adminProfile['created_at'])) {
    $timestamp = strtotime($adminProfile['created_at']);

    if ($timestamp !== false) {
        $memberSince = date('F Y', $timestamp);
    }
}

// Determine account status.
$accountStatus = strtolower($adminProfile['status'] ?? 'inactive');
$isActive = $accountStatus === 'active';

// Safe output helper.
$displayValue = static function ($value): string {
    return htmlspecialchars(
        trim((string) ($value ?? '')),
        ENT_QUOTES,
        'UTF-8'
    );
};

include '../includes/header.php';
include '../includes/admin-sidebar.php';
?>

<main class="portal-content">

    <div class="page-heading">
        <div>
            <h1>My Profile</h1>
            <p>View and manage your administrator account information.</p>
        </div>
    </div>

    <div class="admin-profile-layout">

        <!-- PROFILE OVERVIEW -->
        <section class="content-card admin-profile-overview">

            <div class="admin-profile-avatar" id="adminProfileAvatar">
                <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8'); ?>
            </div>

            <h2 id="profileDisplayName">
                <?= $displayValue($fullName); ?>
            </h2>

            <p class="admin-profile-position">
                Student Council Admin
            </p>

            <span class="admin-profile-status">
                <span></span>
                <?= $isActive ? 'Active' : 'Inactive'; ?>
            </span>

            <div class="admin-profile-overview-details">

                <div>
                    <span>Username</span>
                    <strong>
                        <?= $displayValue($adminProfile['username'] ?? ''); ?>
                    </strong>
                </div>

                <div>
                    <span>Department</span>
                    <strong>
                        <?= $displayValue($adminProfile['department'] ?? ''); ?>
                    </strong>
                </div>

                <div>
                    <span>Account Type</span>
                    <strong>Administrator</strong>
                </div>

                <div>
                    <span>Member Since</span>
                    <strong><?= $displayValue($memberSince); ?></strong>
                </div>

            </div>

        </section>

        <!-- PERSONAL INFORMATION -->
        <section class="content-card admin-profile-form-card">

            <div class="admin-profile-section-heading">
                <div>
                    <h2>Personal Information</h2>
                    <p>Update your administrator account information.</p>
                </div>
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
                class="admin-profile-form"
            >

                <?= csrfTokenField(); ?>

                <div class="admin-profile-form-grid">

                    <div class="form-group">
                        <label for="first_name">First Name</label>
                        <input
                            type="text"
                            id="first_name"
                            name="first_name"
                            value="<?= $displayValue($adminProfile['first_name'] ?? ''); ?>"
                            maxlength="100"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="middle_name">Middle Name</label>
                        <input
                            type="text"
                            id="middle_name"
                            name="middle_name"
                            value="<?= $displayValue($adminProfile['middle_name'] ?? ''); ?>"
                            maxlength="100"
                        >
                    </div>

                    <div class="form-group">
                        <label for="last_name">Last Name</label>
                        <input
                            type="text"
                            id="last_name"
                            name="last_name"
                            value="<?= $displayValue($adminProfile['last_name'] ?? ''); ?>"
                            maxlength="100"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="<?= $displayValue($adminProfile['username'] ?? ''); ?>"
                            maxlength="50"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= $displayValue($adminProfile['email'] ?? ''); ?>"
                            maxlength="150"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="contact_number">Phone Number</label>
                        <input
                            type="tel"
                            id="contact_number"
                            name="contact_number"
                            value="<?= $displayValue($adminProfile['contact_number'] ?? ''); ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label for="department">Department</label>
                        <input
                            type="text"
                            id="department"
                            value="<?= $displayValue($adminProfile['department'] ?? ''); ?>"
                            disabled
                        >
                        <small>Department cannot be changed here.</small>
                    </div>

                    <div class="form-group">
                        <label for="account_role">Account Role</label>
                        <input
                            type="text"
                            id="account_role"
                            value="Student Council Admin"
                            disabled
                        >
                    </div>

                </div>

                <div class="student-profile-form-actions">

                    <button type="reset" class="btn btn-outline">
                        Reset
                    </button>

                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Save Changes
                    </button>

                </div>

            </form>

        </section>

        
<!-- CHANGE PASSWORD -->
<section class="content-card admin-password-card">

    <div class="admin-profile-section-heading">
        <div>
            <h2>Change Password</h2>
            <p>Update your password to help keep your account secure.</p>
        </div>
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
        class="admin-profile-form"
    >

        <?= csrfTokenField(); ?>

        <div class="admin-profile-password-grid">

            <div class="form-group">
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

            <div class="form-group">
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

            <div class="form-group">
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

            <button type="reset" class="btn btn-outline">
                Reset
            </button>

            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-lock"></i>
                Update Password
            </button>

        </div>

    </form>

</section>


    </div>

</main>

<?php include '../includes/footer.php'; ?>
