
<?php

// ==========================================
// STUDENT REGISTRATION PAGE
// AUTHENTICATION INTEGRATION
// ==========================================

require_once __DIR__ . '/../config/bootstrap.php';

$systemName = "School Event Management System";

// Retrieve registration messages.
$registrationError = $_SESSION['registration_error'] ?? '';
$registrationSuccess = $_SESSION['registration_success'] ?? '';

unset($_SESSION['registration_error']);
unset($_SESSION['registration_success']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Student Registration |
        <?php echo htmlspecialchars($systemName, ENT_QUOTES, 'UTF-8'); ?>
    </title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <link rel="stylesheet" href="../assets/css/auth.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>

<body class="auth-body">

    <div class="register-container">

        <!-- REGISTRATION HEADER -->

        <div class="register-header">

            <a href="../index.php" class="auth-brand">

                <span class="auth-brand-icon">
                    <i class="fa-solid fa-calendar-days"></i>
                </span>

                <span>School Events</span>

            </a>

            <a href="login.php" class="register-login-link">
                Already registered? Sign In
            </a>

        </div>


        <!-- REGISTRATION CONTENT -->

        <div class="register-content">

            <div class="auth-heading register-heading">

                <span class="auth-form-label">
                    STUDENT ACCOUNT
                </span>

                <h2>Create Your Account</h2>

                <p>
                    Join your school community and participate
                    in exciting school events.
                </p>

            </div>


            <!-- REGISTRATION ERROR -->

            <?php if ($registrationError !== ''): ?>

                <div role="alert"
                     style="padding: 12px 15px;
                            margin-bottom: 20px;
                            border-radius: 8px;
                            background: #ffe5e5;
                            color: #b42318;
                            font-size: 14px;">

                    <?php echo htmlspecialchars(
                        $registrationError,
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>

                </div>

            <?php endif; ?>


            <!-- REGISTRATION SUCCESS -->

            <?php if ($registrationSuccess !== ''): ?>

                <div role="status"
                     style="padding: 12px 15px;
                            margin-bottom: 20px;
                            border-radius: 8px;
                            background: #e5f7e9;
                            color: #18733b;
                            font-size: 14px;">

                    <?php echo htmlspecialchars(
                        $registrationSuccess,
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>

                </div>

            <?php endif; ?>


            <!-- REGISTRATION FORM -->

            <form
                class="auth-form register-form"
                action="process-register.php"
                method="POST"
            >

                <?php echo csrfTokenField(); ?>


                <!-- PERSONAL INFORMATION -->

                <div class="form-section-title">

                    <i class="fa-regular fa-user"></i>

                    Personal Information

                </div>


                <div class="form-grid">


                    <!-- FIRST NAME -->

                    <div class="form-group">

                        <label for="first-name">
                            First Name
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-regular fa-user"></i>

                            <input
                                type="text"
                                id="first-name"
                                name="first_name"
                                placeholder="Enter first name"
                                autocomplete="given-name"
                                required
                            >

                        </div>

                    </div>


                    <!-- MIDDLE NAME -->

                    <div class="form-group">

                        <label for="middle-name">
                            Middle Name
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-regular fa-user"></i>

                            <input
                                type="text"
                                id="middle-name"
                                name="middle_name"
                                placeholder="Enter middle name (optional)"
                                autocomplete="additional-name"
                            >

                        </div>

                    </div>


                    <!-- LAST NAME -->

                    <div class="form-group">

                        <label for="last-name">
                            Last Name
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-regular fa-user"></i>

                            <input
                                type="text"
                                id="last-name"
                                name="last_name"
                                placeholder="Enter last name"
                                autocomplete="family-name"
                                required
                            >

                        </div>

                    </div>


                    <!-- STUDENT ID -->

                    <div class="form-group">

                        <label for="student-id">
                            Student ID Number
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-solid fa-id-card"></i>

                            <input
                                type="text"
                                id="student-id"
                                name="student_id"
                                placeholder="Enter student ID"
                                required
                            >

                        </div>

                    </div>


                    <!-- CONTACT NUMBER -->

                    <div class="form-group">

                        <label for="contact-number">
                            Contact Number
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-solid fa-phone"></i>

                            <input
                                type="tel"
                                id="contact-number"
                                name="contact_number"
                                placeholder="Enter contact number"
                                autocomplete="tel"
                            >

                        </div>

                    </div>


                    <!-- USERNAME -->

                    <div class="form-group">

                        <label for="username">
                            Username
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-solid fa-user-tag"></i>

                            <input
                                type="text"
                                id="username"
                                name="username"
                                placeholder="Create a username"
                                autocomplete="username"
                                minlength="3"
                                maxlength="50"
                                required
                            >

                        </div>

                    </div>


                    <!-- EMAIL -->

                    <div class="form-group">

                        <label for="student-email">
                            Email Address
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-regular fa-envelope"></i>

                            <input
                                type="email"
                                id="student-email"
                                name="email"
                                placeholder="Enter email address"
                                autocomplete="email"
                                required
                            >

                        </div>

                    </div>


                    <!-- COURSE -->

                    <div class="form-group">

                        <label for="course">
                            Course / Program
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-solid fa-graduation-cap"></i>

                            <select id="course" name="course" required>

                                <option value="">Select course</option>

                                <option value="BSIT">
                                    BS Information Technology
                                </option>

                                <option value="BSCS">
                                    BS Computer Science
                                </option>

                                <option value="BSIS">
                                    BS Information Systems
                                </option>

                                <option value="BSA">
                                    BS Accountancy
                                </option>

                                <option value="BSBA">
                                    BS Business Administration
                                </option>

                                <option value="OTHER">
                                    Other
                                </option>

                            </select>

                        </div>

                    </div>


                    <!-- YEAR LEVEL -->

                    <div class="form-group">

                        <label for="year-level">
                            Year Level
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-solid fa-layer-group"></i>

                            <select
                                id="year-level"
                                name="year_level"
                                required
                            >

                                <option value="">Select year level</option>

                                <option value="1">1st Year</option>

                                <option value="2">2nd Year</option>

                                <option value="3">3rd Year</option>

                                <option value="4">4th Year</option>

                                <option value="5">5th Year</option>

                            </select>

                        </div>

                    </div>


                    <!-- SECTION -->

                    <div class="form-group">

                        <label for="section">
                            Section
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-solid fa-users"></i>

                            <input
                                type="text"
                                id="section"
                                name="section"
                                placeholder="Enter your section"
                            >

                        </div>

                    </div>


                    <!-- DEPARTMENT -->

                    <div class="form-group">

                        <label for="department">
                            Department
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-solid fa-building-columns"></i>

                            <select
                                id="department"
                                name="department"
                                required
                            >

                                <option value="">
                                    Select your department
                                </option>

                                <option value="Department of Engineering">
                                    Department of Engineering
                                </option>

                                <option value="College of Arts and Sciences">
                                    College of Arts and Sciences
                                </option>

                                <option value="Department of Maritime Engineering">
                                    Department of Maritime Engineering
                                </option>

                                <option value="Basic Education Department">
                                    Basic Education Department
                                </option>

                            </select>

                        </div>

                    </div>


                </div>


                <!-- ACCOUNT SECURITY -->

                <div class="form-section-title security-title">

                    <i class="fa-solid fa-shield-halved"></i>

                    Account Security

                </div>


                <div class="form-grid">


                    <!-- PASSWORD -->

                    <div class="form-group">

                        <label for="register-password">
                            Password
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-solid fa-lock"></i>

                            <input
                                type="password"
                                id="register-password"
                                name="password"
                                placeholder="Create password"
                                autocomplete="new-password"
                                minlength="8"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                data-password-toggle="register-password"
                                aria-label="Show password"
                            >

                                <i class="fa-regular fa-eye"></i>

                            </button>

                        </div>

                        <small class="field-hint">
                            Use at least 8 characters.
                        </small>

                    </div>


                    <!-- CONFIRM PASSWORD -->

                    <div class="form-group">

                        <label for="confirm-password">
                            Confirm Password
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-solid fa-lock"></i>

                            <input
                                type="password"
                                id="confirm-password"
                                name="confirm_password"
                                placeholder="Confirm password"
                                autocomplete="new-password"
                                minlength="8"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                data-password-toggle="confirm-password"
                                aria-label="Show password"
                            >

                                <i class="fa-regular fa-eye"></i>

                            </button>

                        </div>

                    </div>


                </div>


                <!-- TERMS AND CONDITIONS -->

                <label class="terms-option">

                    <input
                        type="checkbox"
                        name="terms"
                        value="1"
                        required
                    >

                    <span>
                        I confirm that the information provided
                        is accurate and I agree to the school's
                        event registration policies.
                    </span>

                </label>


                <!-- SUBMIT -->

                <button type="submit" class="auth-submit">

                    Create Student Account

                    <i class="fa-solid fa-arrow-right"></i>

                </button>


                <!-- LOGIN LINK -->

                <p class="auth-switch register-switch">

                    Already have an account?

                    <a href="login.php">
                        Sign In Here
                    </a>

                </p>


            </form>

        </div>


        <!-- FOOTER -->

        <footer class="register-footer">

            &copy; <?php echo date('Y'); ?>

            School Event Management System. All Rights Reserved.

        </footer>

    </div>


    <div class="auth-toast"
         id="authToast"
         role="status"
         aria-live="polite">
    </div>


    <script src="../assets/js/main.js"></script>

</body>

</html>
