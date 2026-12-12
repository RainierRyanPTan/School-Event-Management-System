
<?php

require_once __DIR__ . '/../config/bootstrap.php';

// Redirect users who are already logged in.
if (isset($_SESSION['user']['role'])) {
    if ($_SESSION['user']['role'] === 'admin') {
        header('Location: ../admin/dashboard.php');
        exit;
    }

    if ($_SESSION['user']['role'] === 'student') {
        header('Location: ../student/dashboard.php');
        exit;
    }
}

$systemName = "School Event Management System";

// Retrieve login error.
$authError = $_SESSION['auth_error'] ?? '';
unset($_SESSION['auth_error']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Login | <?= htmlspecialchars($systemName); ?></title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <link rel="stylesheet" href="../assets/css/auth.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>

<body class="auth-body admin-auth-body">

    <div class="admin-auth-container">

        <div class="admin-auth-brand">

            <a href="../index.php" class="auth-brand">

                <span class="auth-brand-icon">
                    <i class="fa-solid fa-calendar-days"></i>
                </span>

                <span>School Events</span>

            </a>

        </div>

        <div class="admin-auth-card">

            <div class="admin-auth-icon">
                <i class="fa-solid fa-shield-halved"></i>
            </div>

            <div class="auth-heading admin-auth-heading">

                <span class="auth-form-label">
                    ADMINISTRATION PORTAL
                </span>

                <h2>Administrator Login</h2>

                <p>
                    Sign in to manage school events,
                    participants, and attendance.
                </p>

            </div>

            <?php if ($authError !== ''): ?>
                <div class="auth-error-message" role="alert">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($authError, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form
                class="auth-form"
                action="process-admin-login.php"
                method="POST"
            >

                <?= csrfTokenField(); ?>

                <div class="form-group">

                    <label for="admin-email">
                        Administrator Email
                    </label>

                    <div class="input-wrapper">

                        <i class="fa-regular fa-envelope"></i>

                        <input
                            type="email"
                            id="admin-email"
                            name="identifier"
                            placeholder="Enter admin email"
                            autocomplete="username"
                            required
                        >

                    </div>

                </div>

                <div class="form-group">

                    <label for="admin-password">
                        Password
                    </label>

                    <div class="input-wrapper">

                        <i class="fa-solid fa-lock"></i>

                        <input
                            type="password"
                            id="admin-password"
                            name="password"
                            placeholder="Enter admin password"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            data-password-toggle="admin-password"
                            aria-label="Show password"
                        >
                            <i class="fa-regular fa-eye"></i>
                        </button>

                    </div>

                </div>

                <button type="submit" class="auth-submit">

                    Access Admin Dashboard

                    <i class="fa-solid fa-arrow-right"></i>

                </button>

            </form>

            <div class="admin-security-note">

                <i class="fa-solid fa-lock"></i>

                <span>
                    Restricted access for authorized
                    Student Council Administrators only.
                </span>

            </div>

            <a href="login.php" class="admin-back-link">

                <i class="fa-solid fa-arrow-left"></i>

                Return to Student Login

            </a>

        </div>

        <footer class="admin-auth-footer">

            &copy; <?= date('Y'); ?>
            School Event Management System.

        </footer>

    </div>

    <script src="../assets/js/main.js"></script>

</body>

</html>
