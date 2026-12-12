
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('student');

// ==========================================
// STUDENT DASHBOARD
// DATABASE INTEGRATION
// ==========================================

$basePath = '../';
$pageTitle = 'Student Dashboard';
$pageDescription = 'Welcome back! Here is what is happening with your school events.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student';
$activePage = 'dashboard';

$userId = (int) $_SESSION['user']['id'];

// Retrieve this student's records.
$studentRegistrations = $registrationService->getStudentRegistrations($userId);
$studentNotifications = $notificationService->getUserNotifications($userId);
$allEvents = $eventService->getAllEvents();

// Create an event lookup using event IDs.
$eventLookup = [];

foreach ($allEvents as $event) {
    $eventLookup[(int) $event['id']] = $event;
}

// Sort registrations from newest to oldest.
usort(
    $studentRegistrations,
    function ($a, $b) {
        return strtotime($b['registered_at'] ?? '') <=>
            strtotime($a['registered_at'] ?? '');
    }
);

// ==========================================
// REGISTRATION STATISTICS
// ==========================================

$totalRegistrations = count($studentRegistrations);

$approvedRegistrations = 0;
$pendingRegistrations = 0;
$upcomingEvents = [];

$today = date('Y-m-d');

foreach ($studentRegistrations as $registration) {

    $status = strtolower($registration['status'] ?? '');

    if ($status === 'approved') {
        $approvedRegistrations++;
    } elseif ($status === 'pending') {
        $pendingRegistrations++;
    }

    $eventId = (int) ($registration['event_id'] ?? 0);

    if (!isset($eventLookup[$eventId])) {
        continue;
    }

    $event = $eventLookup[$eventId];

    $eventDate = $event['event_date'] ?? '';
    $eventStatus = strtolower($event['status'] ?? '');

    // Only approved or pending registrations for future events
    // are included in the student's upcoming event list.
    if (
        in_array($status, ['approved', 'pending'], true) &&
        in_array($eventStatus, ['open', 'full'], true) &&
        $eventDate >= $today
    ) {
        $upcomingEvents[$eventId] = $event;
    }
}

$upcomingEvents = array_values($upcomingEvents);

usort(
    $upcomingEvents,
    function ($a, $b) {
        return strcmp(
            $a['event_date'] ?? '',
            $b['event_date'] ?? ''
        );
    }
);

// ==========================================
// NOTIFICATION STATISTICS
// ==========================================

$totalNotifications = count($studentNotifications);

// ==========================================
// RECENT REGISTRATIONS
// ==========================================

$recentRegistrations = array_slice($studentRegistrations, 0, 5);

// ==========================================
// SAFE OUTPUT HELPER
// ==========================================

function studentDashboardEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Shared Header
include '../includes/header.php';

// Student Sidebar
include '../includes/student-sidebar.php';

?>

<main class="main-content">

    <div class="page-heading">

        <h1>Student Dashboard</h1>

        <p>
            Welcome back, <?= studentDashboardEscape($userName); ?>!
            Stay updated with your school activities and events.
        </p>

    </div>

    <!-- STATISTICS -->

    <section class="stats-grid">

        <div class="stat-card">

            <div class="stat-icon blue">
                <i class="fa-solid fa-calendar-check"></i>
            </div>

            <div class="stat-info">

                <p>Registered Events</p>

                <h3><?= number_format($totalRegistrations); ?></h3>

            </div>

        </div>

        <div class="stat-card">

            <div class="stat-icon green">
                <i class="fa-solid fa-circle-check"></i>
            </div>

            <div class="stat-info">

                <p>Confirmed Registrations</p>

                <h3><?= number_format($approvedRegistrations); ?></h3>

            </div>

        </div>

        <div class="stat-card">

            <div class="stat-icon orange">
                <i class="fa-solid fa-clock"></i>
            </div>

            <div class="stat-info">

                <p>Upcoming Events</p>

                <h3><?= number_format(count($upcomingEvents)); ?></h3>

            </div>

        </div>

        <div class="stat-card">

            <div class="stat-icon purple">
                <i class="fa-solid fa-bell"></i>
            </div>

            <div class="stat-info">

                <p>Notifications</p>

                <h3><?= number_format($totalNotifications); ?></h3>

            </div>

        </div>

    </section>

    <!-- DASHBOARD CONTENT -->

    <section class="dashboard-grid">

        <!-- RECENT REGISTRATIONS -->

        <div class="content-card">

            <div class="content-card-header">

                <h2>My Recent Registrations</h2>

                <a href="my-registrations.php">
                    View All
                </a>

            </div>

            <div style="overflow-x: auto;">

                <table class="data-table">

                    <thead>

                        <tr>
                            <th>Event Name</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($recentRegistrations)): ?>

                            <tr>
                                <td colspan="3" style="text-align: center; padding: 30px;">
                                    You haven't registered for any events yet.

                                    <br><br>

                                    <a href="events.php">
                                        Explore Events
                                    </a>
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($recentRegistrations as $registration): ?>

                                <?php

                                $eventId = (int) ($registration['event_id'] ?? 0);

                                $event = $eventLookup[$eventId] ?? null;

                                $eventTitle = $event['title'] ??
                                    ($registration['event_title'] ?? 'Event unavailable');

                                $eventDate = $event['event_date'] ?? '';

                                $status = strtolower(
                                    $registration['status'] ?? 'pending'
                                );

                                $statusLabel = ucfirst($status);

                                $statusClass = match ($status) {
                                    'approved' => 'status-confirmed',
                                    'pending' => 'status-pending',
                                    'rejected' => 'status-rejected',
                                    'cancelled' => 'status-cancelled',
                                    default => 'status-pending'
                                };

                                ?>

                                <tr>

                                    <td>
                                        <?= studentDashboardEscape($eventTitle); ?>
                                    </td>

                                    <td>
                                        <?= $eventDate
                                            ? date('M d, Y', strtotime($eventDate))
                                            : 'Not available'; ?>
                                    </td>

                                    <td>
                                        <span class="status-badge <?= $statusClass; ?>">
                                            <?= studentDashboardEscape($statusLabel); ?>
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

        <!-- UPCOMING EVENTS -->

        <div class="content-card">

            <div class="content-card-header">

                <h2>Upcoming Events</h2>

                <a href="my-registrations.php">
                    View All
                </a>

            </div>

            <?php if (empty($upcomingEvents)): ?>

                <div class="empty-state">

                    <i class="fa-solid fa-calendar-days"></i>

                    <h3>No Upcoming Events</h3>

                    <p>
                        You don't have any upcoming registered events.
                        Explore available school activities.
                    </p>

                    <a href="events.php" class="btn btn-primary">
                        Explore Events
                    </a>

                </div>

            <?php else: ?>

                <div class="student-dashboard-upcoming-list">

                    <?php foreach (array_slice($upcomingEvents, 0, 4) as $event): ?>

                        <div class="student-dashboard-upcoming-item">

                            <div class="student-dashboard-event-date">

                                <strong>
                                    <?= date('d', strtotime($event['event_date'])); ?>
                                </strong>

                                <span>
                                    <?= date('M', strtotime($event['event_date'])); ?>
                                </span>

                            </div>

                            <div class="student-dashboard-event-info">

                                <h3>
                                    <?= studentDashboardEscape($event['title']); ?>
                                </h3>

                                <p>
                                    <i class="fa-solid fa-location-dot"></i>

                                    <?= studentDashboardEscape(
                                        $event['venue_name'] ?? 'Venue to be announced'
                                    ); ?>
                                </p>

                                <a href="event-details.php?id=<?= (int) $event['id']; ?>">
                                    View Event Details
                                </a>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
