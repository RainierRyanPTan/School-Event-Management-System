<?php
require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');

// ==========================================
// ADMIN DASHBOARD
// PRESENTATION LAYER
// ==========================================

// Temporary sample administrator information.

$basePath = '../';

$pageTitle = 'Admin Dashboard';

$pageDescription = 'Monitor school events, registrations, and student participation.';

$userName = $_SESSION['user']['name'];
$userRole = 'Student Council Admin';

$activePage = 'dashboard';


// Shared Header
include '../includes/header.php';

// Admin Sidebar
include '../includes/admin-sidebar.php';

?>

<!-- MAIN CONTENT -->

<main class="main-content">

    <div class="page-heading">

        <h1>Admin Dashboard</h1>

        <p>
            Welcome back, <?php echo htmlspecialchars($userName); ?>!
            Here is your school event management overview.
        </p>

    </div>


    <!-- ADMIN STATISTICS -->

    <section class="stats-grid">

        <div class="stat-card">

            <div class="stat-icon blue">
                <i class="fa-solid fa-calendar-days"></i>
            </div>

            <div class="stat-info">

                <p>Total Events</p>

                <h3>12</h3>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon green">
                <i class="fa-solid fa-users"></i>
            </div>

            <div class="stat-info">

                <p>Total Participants</p>

                <h3>350</h3>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon orange">
                <i class="fa-solid fa-clock"></i>
            </div>

            <div class="stat-info">

                <p>Pending Registrations</p>

                <h3>28</h3>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon purple">
                <i class="fa-solid fa-chart-line"></i>
            </div>

            <div class="stat-info">

                <p>Completed Events</p>

                <h3>08</h3>

            </div>

        </div>

    </section>


    <!-- ADMIN DASHBOARD CONTENT -->

    <section class="dashboard-grid">

        <!-- RECENT EVENTS -->

        <div class="content-card">

            <div class="content-card-header">

                <h2>Recent School Events</h2>

                <a href="events.php">
                    Manage Events
                </a>

            </div>

            <div style="overflow-x: auto;">

                <table class="data-table">

                    <thead>

                        <tr>
                            <th>Event Name</th>
                            <th>Participants</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                        <tr>
                            <td>University Foundation Day</td>
                            <td>120</td>
                            <td>
                                <span class="status-badge status-upcoming">
                                    Upcoming
                                </span>
                            </td>
                        </tr>

                        <tr>
                            <td>IT Week 2027</td>
                            <td>85</td>
                            <td>
                                <span class="status-badge status-pending">
                                    Planning
                                </span>
                            </td>
                        </tr>

                        <tr>
                            <td>Sports Festival</td>
                            <td>145</td>
                            <td>
                                <span class="status-badge status-confirmed">
                                    Confirmed
                                </span>
                            </td>
                        </tr>

                    </tbody>

                </table>

            </div>

        </div>


        <!-- QUICK OVERVIEW -->

        <div class="content-card">

            <div class="content-card-header">

                <h2>System Overview</h2>

            </div>

            <div class="empty-state">

                <i class="fa-solid fa-chart-pie"></i>

                <h3>Event Management</h3>

                <p>
                    Monitor event capacity, student registrations,
                    and attendance records in one place.
                </p>

            </div>

        </div>

    </section>

</main>


<?php

// Shared Footer
include '../includes/footer.php';

?>
