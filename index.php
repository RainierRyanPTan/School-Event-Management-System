<?php
// School Event Management System
// Presentation Layer - Main Entry Point
//add 
<meta name="google-site-verification" content="YOUR_CODE_HERE">

$systemName = "School Event Management System";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo $systemName; ?></title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header class="main-header">
        <div class="container">
            <div class="logo">
                <span class="logo-icon">SE</span>
                <span>School Events</span>
            </div>

            <nav>
                <a href="index.php">Home</a>
                <a href="student/index.php">Student Portal</a>
                <a href="auth/login.php">Login</a>
            </nav>
        </div>
    </header>

    <main class="hero">
        <div class="hero-content">

            <span class="hero-label">
                SCHOOL EVENT MANAGEMENT SYSTEM
            </span>

            <h1>
                Every Event.<br>
                Every Experience.<br>
                <span>One Platform.</span>
            </h1>

            <p>
                Discover upcoming school activities, register for events,
                and stay updated with everything happening in your school.
            </p>

            <div class="hero-buttons">
                <a href="student/index.php" class="btn btn-primary">
                    Explore Events
                </a>

                <a href="auth/login.php" class="btn btn-secondary">
                    Sign In
                </a>
            </div>

        </div>
    </main>

    <footer class="main-footer">
        <p>
            &copy; <?php echo date("Y"); ?>
            School Event Management System.
            All Rights Reserved.
        </p>
    </footer>

</body>
</html>
