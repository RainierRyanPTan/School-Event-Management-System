
<?php

// ==========================================
// STUDENT LOGIN PAGE
// AUTHENTICATION INTEGRATION
// ==========================================

require_once __DIR__ . '/../config/bootstrap.php';

// Redirect users who are already logged in.
if (isset($_SESSION['user'])) {

    if ($_SESSION['user']['role'] === 'admin') {
        header('Location: ../admin/dashboard.php');
        exit;
    }

    header('Location: ../student/dashboard.php');
    exit;
}

// Retrieve login error.
$authError = $_SESSION['auth_error'] ?? '';

unset($_SESSION['auth_error']);

$systemName = "School Event Management System";

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Student Login | <?php echo htmlspecialchars($systemName); ?></title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <link rel="stylesheet" href="../assets/css/auth.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>

<body class="auth-body">

    <div class="auth-container">

        <!-- LEFT SIDE -->

        <section class="auth-visual">

            <a href="../index.php" class="auth-brand">

                <span class="auth-brand-icon">
                    <i class="fa-solid fa-calendar-days"></i>
                </span>

                <span>School Events</span>

            </a>

            <div class="auth-visual-content">

                <span class="auth-eyebrow">
                    YOUR SCHOOL. YOUR EVENTS.
                </span>

                <h1>
                    Be Part of<br>
                    Every <span>Experience.</span>
                </h1>

                <p>
                    Discover exciting school activities,
                    connect with your community, and never
                    miss an important event.
                </p>

                <div class="auth-feature">

                    <i class="fa-solid fa-calendar-check"></i>

                    <span>Discover and join school events.</span>

                </div>

                <div class="auth-feature">

                    <i class="fa-solid fa-bell"></i>

                    <span>Stay updated with announcements.</span>

                </div>

                <div class="auth-feature">

                    <i class="fa-solid fa-users"></i>

                    <span>Be part of your school community.</span>

                </div>

            </div>

            <div class="auth-visual-footer">

                School Event Management System

            </div>

        </section>


        <!-- RIGHT SIDE -->

        <section class="auth-form-section">

            <div class="auth-form-wrapper">

                <div class="auth-mobile-brand">

                    <span class="auth-brand-icon">
                        <i class="fa-solid fa-calendar-days"></i>
                    </span>

                    <span>School Events</span>

                </div>

                <div class="auth-heading">

                    <span class="auth-form-label">
                        STUDENT PORTAL
                    </span>

                    <h2>Welcome Back!</h2>

                    <p>
                        Sign in to access your student dashboard.
                    </p>

                </div>


                <!-- LOGIN ERROR -->

                <?php if ($authError !== ''): ?>

                    <div role="alert"
                         style="padding: 12px 15px;
                                margin-bottom: 20px;
                                border-radius: 8px;
                                background: #ffe5e5;
                                color: #b42318;
                                font-size: 14px;">

                        <?php echo htmlspecialchars(
                            $authError,
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>

                    </div>

                <?php endif; ?>


                <!-- LOGIN FORM -->

                <form
                    class="auth-form"
                    action="process-login.php"
                    method="POST"
                >
                
                <?php echo csrfTokenField(); ?>

                    <div class="form-group">

                        <label for="student-identifier">
                            Student Email or Username
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-regular fa-envelope"></i>

                            <input
                                type="text"
                                id="student-identifier"
                                name="identifier"
                                placeholder="Enter your school email or username"
                                autocomplete="username"
                                required
                            >

                        </div>

                    </div>


                    <div class="form-group">

                        <div class="form-label-row">

                            <label for="student-password">
                                Password
                            </label>

                        </div>

                        <div class="input-wrapper">

                            <i class="fa-solid fa-lock"></i>

                            <input
                                type="password"
                                id="student-password"
                                name="password"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                data-password-toggle="student-password"
                                aria-label="Show password"
                            >
                                <i class="fa-regular fa-eye"></i>
                            </button>

                        </div>

                    </div>


                    <div class="form-options">

                        <label class="remember-option">

                            <input type="checkbox" name="remember">

                            <span>Remember me</span>

                        </label>

                        <a href="#" class="forgot-link">
                            Forgot Password?
                        </a>

                    </div>


                    <button type="submit" class="auth-submit">

                        Sign In

                        <i class="fa-solid fa-arrow-right"></i>

                    </button>

                </form>


                <div class="auth-divider">
                    <span>NEW TO THE PLATFORM?</span>
                </div>


                <p class="auth-switch">

                    Don't have an account?

                    <a href="register.php">
                        Create Account
                    </a>

                </p>


                <div class="auth-admin-link">

                    Are you a Student Council Admin?

                    <a href="admin-login.php">
                        Admin Login
                    </a>

                </div>


                <a href="../index.php" class="back-home">

                    <i class="fa-solid fa-arrow-left"></i>

                    Back to Home

                </a>

            </div>

        </section>

    </div>

    <div class="auth-toast" id="authToast" role="status" aria-live="polite"></div>

    <script src="../assets/js/main.js"></script>

</body>

</html>
