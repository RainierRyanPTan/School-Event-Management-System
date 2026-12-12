
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');

// Page information.
$basePath = '../';
$pageTitle = 'Reports & Analytics';
$pageDescription = 'Monitor event performance, registrations, and attendance.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student Council Admin';
$activePage = 'reports';

// Retrieve actual database records.
$allEvents = $eventService->getAllEvents();
$allRegistrations = $registrationService->getAllRegistrations();
$allAttendance = $attendanceService->getAllAttendance();

// Escape output safely.
function reportEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Read report filters.
$selectedEvent = isset($_GET['event']) && is_string($_GET['event'])
    ? trim($_GET['event'])
    : 'all';

$selectedPeriod = isset($_GET['period']) && is_string($_GET['period'])
    ? trim($_GET['period'])
    : 'all';

$allowedPeriods = ['all', '30', '90', '365'];

if (!in_array($selectedPeriod, $allowedPeriods, true)) {
    $selectedPeriod = 'all';
}

if ($selectedEvent !== 'all' &&
    (!ctype_digit($selectedEvent) || (int) $selectedEvent <= 0)) {
    $selectedEvent = 'all';
}

// Calculate the reporting date cutoff.
$cutoffDate = null;

if ($selectedPeriod !== 'all') {
    $cutoffDate = strtotime('-' . (int) $selectedPeriod . ' days');
}

// Filter registrations by event and reporting period.
$filteredRegistrations = array_values(array_filter(
    $allRegistrations,
    function ($registration) use (
        $selectedEvent,
        $cutoffDate
    ) {
        $eventId = (int) ($registration['event_id'] ?? 0);

        if ($selectedEvent !== 'all' &&
            $eventId !== (int) $selectedEvent) {
            return false;
        }

        if ($cutoffDate !== null) {
            $registeredAt = strtotime(
                $registration['registered_at'] ?? ''
            );

            if ($registeredAt === false || $registeredAt < $cutoffDate) {
                return false;
            }
        }

        return true;
    }
));

// Index filtered registrations by their IDs.
$registrationIds = [];

foreach ($filteredRegistrations as $registration) {
    $registrationIds[(int) $registration['id']] = true;
}

// Filter attendance to the registrations included in this report.
$filteredAttendance = array_values(array_filter(
    $allAttendance,
    function ($attendance) use ($registrationIds) {
        $registrationId = (int) ($attendance['registration_id'] ?? 0);

        return isset($registrationIds[$registrationId]);
    }
));

// Filter events.
$filteredEvents = array_values(array_filter(
    $allEvents,
    function ($event) use ($selectedEvent) {
        return $selectedEvent === 'all' ||
            (int) $event['id'] === (int) $selectedEvent;
    }
));

// ---------------------------------------------------------
// REPORT STATISTICS
// ---------------------------------------------------------

$totalEvents = count($filteredEvents);
$totalRegistrations = count($filteredRegistrations);

$pendingCount = 0;
$approvedCount = 0;
$rejectedCount = 0;
$cancelledCount = 0;

foreach ($filteredRegistrations as $registration) {
    $status = strtolower($registration['status'] ?? '');

    if ($status === 'pending') {
        $pendingCount++;
    } elseif ($status === 'approved') {
        $approvedCount++;
    } elseif ($status === 'rejected') {
        $rejectedCount++;
    } elseif ($status === 'cancelled') {
        $cancelledCount++;
    }
}

$presentCount = 0;
$absentCount = 0;

foreach ($filteredAttendance as $attendance) {
    $status = strtolower($attendance['status'] ?? '');

    if ($status === 'present') {
        $presentCount++;
    } elseif ($status === 'absent') {
        $absentCount++;
    }
}

$totalMarkedAttendance = $presentCount + $absentCount;

$attendanceRate = $totalMarkedAttendance > 0
    ? round(($presentCount / $totalMarkedAttendance) * 100)
    : 0;

$absentRate = $totalMarkedAttendance > 0
    ? round(($absentCount / $totalMarkedAttendance) * 100)
    : 0;

// ---------------------------------------------------------
// MONTHLY REGISTRATION TRENDS
// ---------------------------------------------------------

$registrationTrend = [];

for ($i = 5; $i >= 0; $i--) {
    $monthTimestamp = strtotime(date('Y-m-01') . " -$i months");
    $monthKey = date('Y-m', $monthTimestamp);

    $registrationTrend[$monthKey] = [
        'month' => date('M', $monthTimestamp),
        'count' => 0
    ];
}

foreach ($filteredRegistrations as $registration) {
    $registeredAt = strtotime(
        $registration['registered_at'] ?? ''
    );

    if ($registeredAt === false) {
        continue;
    }

    $monthKey = date('Y-m', $registeredAt);

    if (isset($registrationTrend[$monthKey])) {
        $registrationTrend[$monthKey]['count']++;
    }
}

$registrationTrend = array_values($registrationTrend);

$maxRegistrations = 0;

foreach ($registrationTrend as $trend) {
    $maxRegistrations = max(
        $maxRegistrations,
        $trend['count']
    );
}

// ---------------------------------------------------------
// EVENT PERFORMANCE
// ---------------------------------------------------------

$eventPerformance = [];

foreach ($filteredEvents as $event) {
    $eventId = (int) $event['id'];

    $eventRegistrations = array_filter(
        $filteredRegistrations,
        function ($registration) use ($eventId) {
            return (int) ($registration['event_id'] ?? 0) === $eventId;
        }
    );

    $eventApproved = 0;
    $eventPresent = 0;
    $eventAbsent = 0;

    $eventRegistrationIds = [];

    foreach ($eventRegistrations as $registration) {
        $eventRegistrationIds[(int) $registration['id']] = true;

        if (strtolower($registration['status'] ?? '') === 'approved') {
            $eventApproved++;
        }
    }

    foreach ($filteredAttendance as $attendance) {
        $registrationId = (int) ($attendance['registration_id'] ?? 0);

        if (!isset($eventRegistrationIds[$registrationId])) {
            continue;
        }

        $attendanceStatus = strtolower($attendance['status'] ?? '');

        if ($attendanceStatus === 'present') {
            $eventPresent++;
        } elseif ($attendanceStatus === 'absent') {
            $eventAbsent++;
        }
    }

    $eventPerformance[] = [
        'id' => $eventId,
        'event' => $event['title'] ?? 'Untitled Event',
        'category' => $event['category_name'] ?? 'Uncategorized',
        'registrations' => count($eventRegistrations),
        'approved' => $eventApproved,
        'present' => $eventPresent,
        'absent' => $eventAbsent,
        'status' => ucfirst($event['status'] ?? 'unknown')
    ];
}

// ---------------------------------------------------------
// RECENT ACTIVITIES
// ---------------------------------------------------------

$recentActivities = [];

foreach ($filteredRegistrations as $registration) {
    $timestamp = strtotime($registration['registered_at'] ?? '');

    if ($timestamp === false) {
        continue;
    }

    $recentActivities[] = [
        'activity' => 'New registration received',
        'details' =>
            ($registration['student_name'] ?? 'A student') .
            ' registered for ' .
            ($registration['event_title'] ?? 'an event') . '.',
        'timestamp' => $timestamp,
        'type' => 'Registration'
    ];
}

foreach ($filteredAttendance as $attendance) {
    $timestamp = strtotime($attendance['marked_at'] ?? '');

    if ($timestamp === false) {
        continue;
    }

    $recentActivities[] = [
        'activity' => 'Event attendance updated',
        'details' =>
            'Attendance marked as ' .
            strtolower($attendance['status'] ?? 'unknown') .
            ' for ' .
            ($attendance['student_name'] ?? 'a participant') .
            ' in ' .
            ($attendance['event_title'] ?? 'an event') . '.',
        'timestamp' => $timestamp,
        'type' => 'Attendance'
    ];
}

usort(
    $recentActivities,
    function ($a, $b) {
        return $b['timestamp'] <=> $a['timestamp'];
    }
);

$recentActivities = array_slice($recentActivities, 0, 5);

$reportPeriodLabel = $selectedPeriod === 'all'
    ? 'All Available Data'
    : 'Last ' . $selectedPeriod . ' Days';

include '../includes/header.php';
include '../includes/admin-sidebar.php';
?>

<main class="portal-content">

    <div class="admin-reports-page">

        <!-- Page Heading -->
        <div class="page-heading admin-reports-heading">
            <div>
                <h1>Reports & Analytics</h1>
                <p>Monitor event performance, registrations, and attendance.</p>
            </div>

            <button type="button"
                    class="btn btn-primary"
                    onclick="exportReports()">
                <span>↓</span> Export Report
            </button>
        </div>

        <!-- Report Filters -->
        <section class="content-card admin-report-filters">

            <div class="admin-report-filter-heading">
                <div>
                    <h3>Report Filters</h3>
                    <p>Choose the information you want to review.</p>
                </div>
            </div>

            <form method="GET"
                  action="reports.php"
                  class="admin-report-filter-controls">

                <div class="admin-report-filter-field">
                    <label for="reportEventFilter">Event</label>

                    <select name="event" id="reportEventFilter">
                        <option value="all">All Events</option>

                        <?php foreach ($allEvents as $event): ?>
                            <option
                                value="<?= (int) $event['id']; ?>"
                                <?= $selectedEvent === (string) $event['id'] ? 'selected' : ''; ?>>
                                <?= reportEscape($event['title']); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="admin-report-filter-field">
                    <label for="reportDateFilter">Reporting Period</label>

                    <select name="period" id="reportDateFilter">
                        <option value="all" <?= $selectedPeriod === 'all' ? 'selected' : ''; ?>>
                            All Available Data
                        </option>

                        <option value="30" <?= $selectedPeriod === '30' ? 'selected' : ''; ?>>
                            Last 30 Days
                        </option>

                        <option value="90" <?= $selectedPeriod === '90' ? 'selected' : ''; ?>>
                            Last 90 Days
                        </option>

                        <option value="365" <?= $selectedPeriod === '365' ? 'selected' : ''; ?>>
                            Last 12 Months
                        </option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    Apply Filters
                </button>

                <a href="reports.php" class="btn btn-secondary">
                    Reset Filters
                </a>

            </form>

        </section>

        <!-- Statistics -->
        <section class="admin-report-stats">

            <div class="admin-report-stat-card">
                <div class="admin-report-stat-icon">▣</div>
                <div>
                    <span>Total Events</span>
                    <h2><?= number_format($totalEvents); ?></h2>
                    <small>Events in report</small>
                </div>
            </div>

            <div class="admin-report-stat-card">
                <div class="admin-report-stat-icon">♙</div>
                <div>
                    <span>Total Registrations</span>
                    <h2><?= number_format($totalRegistrations); ?></h2>
                    <small>Submitted registrations</small>
                </div>
            </div>

            <div class="admin-report-stat-card">
                <div class="admin-report-stat-icon">✓</div>
                <div>
                    <span>Approved Participants</span>
                    <h2><?= number_format($approvedCount); ?></h2>
                    <small>Approved registrations</small>
                </div>
            </div>

            <div class="admin-report-stat-card">
                <div class="admin-report-stat-icon">◷</div>
                <div>
                    <span>Attendance Rate</span>
                    <h2><?= $attendanceRate; ?>%</h2>
                    <small>Based on marked attendance</small>
                </div>
            </div>

        </section>

        <!-- Charts -->
        <section class="admin-report-chart-grid">

            <!-- Registration Trends -->
            <div class="content-card admin-report-chart-card">

                <div class="admin-report-section-heading">
                    <div>
                        <h3>Registration Trends</h3>
                        <p>Actual registrations across the last six months.</p>
                    </div>

                    <span class="admin-report-chart-tag">Monthly</span>
                </div>

                <div class="admin-report-bar-chart">

                    <?php foreach ($registrationTrend as $trend): ?>

                        <?php
                        $barHeight = $maxRegistrations > 0
                            ? ($trend['count'] / $maxRegistrations) * 100
                            : 0;
                        ?>

                        <div class="admin-report-bar-item">

                            <span class="admin-report-bar-value">
                                <?= $trend['count']; ?>
                            </span>

                            <div class="admin-report-bar-track">
                                <div
                                    class="admin-report-bar"
                                    style="height: <?= $barHeight; ?>%;"
                                    title="<?= $trend['count']; ?> registrations">
                                </div>
                            </div>

                            <span class="admin-report-bar-label">
                                <?= reportEscape($trend['month']); ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

            <!-- Attendance Summary -->
            <div class="content-card admin-report-chart-card">

                <div class="admin-report-section-heading">
                    <div>
                        <h3>Attendance Summary</h3>
                        <p>Overview of recorded participant attendance.</p>
                    </div>

                    <span class="admin-report-chart-tag">Overall</span>
                </div>

                <div class="admin-report-attendance-summary">

                    <div class="admin-report-attendance-circle"
                         style="--attendance-rate: <?= $attendanceRate; ?>%;">

                        <div>
                            <strong><?= $attendanceRate; ?>%</strong>
                            <span>Attendance</span>
                        </div>

                    </div>

                    <div class="admin-report-attendance-legend">

                        <div>
                            <span class="admin-report-legend-dot present"></span>
                            <span>Present</span>
                            <strong><?= $presentCount; ?></strong>
                        </div>

                        <div>
                            <span class="admin-report-legend-dot absent"></span>
                            <span>Absent</span>
                            <strong><?= $absentCount; ?></strong>
                        </div>

                        <div>
                            <span>Marked Attendance</span>
                            <strong><?= $totalMarkedAttendance; ?></strong>
                        </div>

                    </div>

                </div>

            </div>

        </section>

        <!-- Registration Status Summary -->
        <section class="content-card admin-report-performance-card">

            <div class="admin-report-section-heading">
                <div>
                    <h3>Registration Status Summary</h3>
                    <p>Breakdown of registration decisions.</p>
                </div>
            </div>

            <div class="admin-report-status-summary">

                <div>
                    <span>Pending</span>
                    <strong><?= number_format($pendingCount); ?></strong>
                </div>

                <div>
                    <span>Approved</span>
                    <strong><?= number_format($approvedCount); ?></strong>
                </div>

                <div>
                    <span>Rejected</span>
                    <strong><?= number_format($rejectedCount); ?></strong>
                </div>

                <div>
                    <span>Cancelled</span>
                    <strong><?= number_format($cancelledCount); ?></strong>
                </div>

            </div>

        </section>

        <!-- Event Performance -->
        <section class="content-card admin-report-performance-card">

            <div class="admin-report-section-heading">
                <div>
                    <h3>Event Performance</h3>
                    <p>Compare registrations and attendance for each event.</p>
                </div>

                <span class="admin-report-chart-tag">Event Overview</span>
            </div>

            <div class="table-responsive">

                <table class="data-table admin-report-table"
                       id="eventPerformanceTable">

                    <thead>
                        <tr>
                            <th>Event Name</th>
                            <th>Category</th>
                            <th>Registrations</th>
                            <th>Approved</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($eventPerformance as $event): ?>

                            <tr>
                                <td>
                                    <strong><?= reportEscape($event['event']); ?></strong>
                                </td>

                                <td><?= reportEscape($event['category']); ?></td>
                                <td><?= number_format($event['registrations']); ?></td>
                                <td><?= number_format($event['approved']); ?></td>
                                <td><?= number_format($event['present']); ?></td>
                                <td><?= number_format($event['absent']); ?></td>

                                <td>
                                    <span class="admin-report-status <?= strtolower(reportEscape($event['status'])); ?>">
                                        <?= reportEscape($event['status']); ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <?php if (empty($eventPerformance)): ?>
                <div class="admin-report-empty">
                    No event records match the selected filters.
                </div>
            <?php endif; ?>

        </section>

        <!-- Recent Activities -->
        <section class="content-card admin-report-activity-card">

            <div class="admin-report-section-heading">
                <div>
                    <h3>Recent Activities</h3>
                    <p>Latest registration and attendance updates.</p>
                </div>
            </div>

            <div class="admin-report-activity-list">

                <?php if (empty($recentActivities)): ?>

                    <div class="admin-report-empty">
                        No recent registration or attendance activities found.
                    </div>

                <?php else: ?>

                    <?php foreach ($recentActivities as $activity): ?>

                        <div class="admin-report-activity-item">

                            <div class="admin-report-activity-icon">
                                <?= $activity['type'] === 'Registration' ? '♙' : '✓'; ?>
                            </div>

                            <div class="admin-report-activity-details">
                                <strong>
                                    <?= reportEscape($activity['activity']); ?>
                                </strong>

                                <p>
                                    <?= reportEscape($activity['details']); ?>
                                </p>
                            </div>

                            <div class="admin-report-activity-meta">
                                <span><?= reportEscape($activity['type']); ?></span>

                                <small>
                                    <?= date('M d, Y h:i A', $activity['timestamp']); ?>
                                </small>
                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </section>

        <div class="admin-report-demo-note">
            <strong>Report Period:</strong>
            <?= reportEscape($reportPeriodLabel); ?>.
            All figures are calculated from actual database records.
        </div>

    </div>

</main>

<script>
function exportReports() {
    const table = document.getElementById('eventPerformanceTable');

    if (!table) {
        alert('No report table is available to export.');
        return;
    }

    const rows = Array.from(table.querySelectorAll('tr'));

    const csvRows = rows.map(function (row) {
        return Array.from(row.querySelectorAll('th, td')).map(function (cell) {
            return '"' + cell.innerText.trim().replace(/"/g, '""') + '"';
        }).join(',');
    });

    const csvContent = '\uFEFF' + csvRows.join('\n');

    const blob = new Blob([csvContent], {
        type: 'text/csv;charset=utf-8;'
    });

    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = 'school-event-report.csv';

    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    setTimeout(function () {
        URL.revokeObjectURL(url);
    }, 1000);
}
</script>

<?php include '../includes/footer.php'; ?>
