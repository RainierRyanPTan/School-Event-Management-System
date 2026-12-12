
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('student');

$basePath = '../';
$pageTitle = 'My Registrations';
$pageDescription = 'Track your school event registrations.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student';
$activePage = 'registrations';

$userId = (int) $_SESSION['user']['id'];

/*
 * Retrieve the logged-in student's registrations.
 */
$registrations = $registrationService->getStudentRegistrations($userId);

/*
 * Retrieve venue information using EventService.
 * RegistrationRepository does not currently include venue_name.
 */
foreach ($registrations as &$registration) {
    $event = $eventService->getEvent((int) $registration['event_id']);

    $registration['venue_name'] = (
        $event && !empty($event['venue_name'])
    ) ? $event['venue_name'] : 'Venue to be announced';
}
unset($registration);

/*
 * Convert database statuses into readable labels.
 */
function registrationStatusLabel(string $status): string
{
    $labels = [
        'approved' => 'Confirmed',
        'pending' => 'Pending',
        'cancelled' => 'Cancelled',
        'rejected' => 'Rejected'
    ];

    return $labels[$status] ?? ucfirst($status);
}

/*
 * Format database dates safely.
 */
function registrationFormatDate(?string $date, string $format = 'F d, Y'): string
{
    if (empty($date)) {
        return 'Not available';
    }

    $timestamp = strtotime($date);

    return $timestamp !== false
        ? date($format, $timestamp)
        : 'Not available';
}

/*
 * Search and filter values.
 */
$search = isset($_GET['search']) && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';

$statusFilter = isset($_GET['status']) && is_string($_GET['status'])
    ? $_GET['status']
    : 'all';

$allowedFilters = [
    'all',
    'approved',
    'pending',
    'cancelled',
    'rejected'
];

if (!in_array($statusFilter, $allowedFilters, true)) {
    $statusFilter = 'all';
}

/*
 * Registration summary counts.
 */
$totalRegistrations = count($registrations);
$confirmedCount = 0;
$pendingCount = 0;
$cancelledCount = 0;

foreach ($registrations as $registration) {
    switch ($registration['status']) {
        case 'approved':
            $confirmedCount++;
            break;

        case 'pending':
            $pendingCount++;
            break;

        case 'cancelled':
            $cancelledCount++;
            break;
    }
}

/*
 * Filter registrations.
 */
$filteredRegistrations = array_filter(
    $registrations,
    function ($registration) use ($search, $statusFilter) {

        $eventTitle = $registration['event_title'] ?? '';
        $reference = $registration['reference_number'] ?? '';

        $matchesSearch =
            $search === '' ||
            stripos($eventTitle, $search) !== false ||
            stripos($reference, $search) !== false;

        $matchesStatus =
            $statusFilter === 'all' ||
            $registration['status'] === $statusFilter;

        return $matchesSearch && $matchesStatus;
    }
);

/*
 * Retrieve cancellation feedback.
 */
$registrationSuccess = $_SESSION['registration_success'] ?? '';
$registrationError = $_SESSION['registration_error'] ?? '';

unset(
    $_SESSION['registration_success'],
    $_SESSION['registration_error']
);

include '../includes/header.php';
include '../includes/student-sidebar.php';
?>

<main class="portal-content">

    <div class="student-page-heading">
        <div>
            <span class="student-eyebrow">STUDENT PORTAL</span>
            <h1>My Registrations</h1>
            <p>Keep track of the events you've signed up for.</p>
        </div>

        <a href="events.php" class="student-primary-button">
            <i class="fa-solid fa-plus"></i>
            Explore Events
        </a>
    </div>

    <?php if ($registrationSuccess !== ''): ?>
        <div class="student-alert success" role="status">
            <i class="fa-solid fa-circle-check"></i>
            <?= htmlspecialchars($registrationSuccess, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php if ($registrationError !== ''): ?>
        <div class="student-alert error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?= htmlspecialchars($registrationError, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <!-- Registration Summary -->
    <section class="student-event-summary">

        <div class="student-summary-card">
            <div class="student-summary-icon blue">
                <i class="fa-solid fa-clipboard-list"></i>
            </div>

            <div>
                <span>Total Registrations</span>
                <h2><?= $totalRegistrations; ?></h2>
            </div>
        </div>

        <div class="student-summary-card">
            <div class="student-summary-icon green">
                <i class="fa-solid fa-circle-check"></i>
            </div>

            <div>
                <span>Confirmed</span>
                <h2><?= $confirmedCount; ?></h2>
            </div>
        </div>

        <div class="student-summary-card">
            <div class="student-summary-icon orange">
                <i class="fa-solid fa-clock"></i>
            </div>

            <div>
                <span>Pending</span>
                <h2><?= $pendingCount; ?></h2>
            </div>
        </div>

        <div class="student-summary-card">
            <div class="student-summary-icon">
                <i class="fa-solid fa-ban"></i>
            </div>

            <div>
                <span>Cancelled</span>
                <h2><?= $cancelledCount; ?></h2>
            </div>
        </div>

    </section>

    <!-- Registration History -->
    <section class="student-detail-panel student-registration-panel">

        <div class="student-section-heading">
            <div>
                <h2>Registration History</h2>
                <p>Your current and previous event registrations.</p>
            </div>
        </div>

        <!-- Search and Filter -->
        <form method="GET"
              action="my-registrations.php"
              class="student-registration-filters">

            <div class="student-registration-search">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="search"
                    name="search"
                    placeholder="Search event or reference number..."
                    value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                >
            </div>

            <select name="status">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : ''; ?>>
                    All Statuses
                </option>

                <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : ''; ?>>
                    Confirmed
                </option>

                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : ''; ?>>
                    Pending
                </option>

                <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : ''; ?>>
                    Cancelled
                </option>

                <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : ''; ?>>
                    Rejected
                </option>
            </select>

            <button type="submit" class="student-primary-button">
                Apply Filters
            </button>

            <a href="my-registrations.php" class="student-outline-button">
                Reset
            </a>

        </form>

        <?php if (empty($filteredRegistrations)): ?>

            <div class="student-empty-state">
                <i class="fa-regular fa-calendar-xmark"></i>

                <h2>No Registrations Found</h2>

                <p>
                    No registrations match your search or selected status.
                    Try changing your filters.
                </p>

                <a href="my-registrations.php" class="student-primary-button">
                    Clear Filters
                </a>
            </div>

        <?php else: ?>

            <div class="student-table-wrapper">

                <table class="student-registration-table">

                    <thead>
                        <tr>
                            <th>Reference Number</th>
                            <th>Event</th>
                            <th>Event Date</th>
                            <th>Venue</th>
                            <th>Date Registered</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($filteredRegistrations as $registration): ?>

                            <?php
                            $databaseStatus = $registration['status'];
                            $displayStatus = registrationStatusLabel($databaseStatus);

                            $canCancel = in_array(
                                $databaseStatus,
                                ['pending', 'approved'],
                                true
                            );
                            ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars(
                                            $registration['reference_number'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $registration['event_title'] ?? 'Untitled Event',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>
                                </td>

                                <td>
                                    <?= registrationFormatDate($registration['event_date'] ?? null); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $registration['venue_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>
                                </td>

                                <td>
                                    <?= registrationFormatDate(
                                        $registration['registered_at'] ?? null,
                                        'F d, Y'
                                    ); ?>
                                </td>

                                <td>
                                    <span class="student-status <?= htmlspecialchars($databaseStatus, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?= htmlspecialchars($displayStatus, ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($canCancel): ?>

                                        <form
                                            method="POST"
                                            action="process-cancellation.php"
                                            onsubmit="return confirm('Are you sure you want to cancel this event registration?');"
                                        >
                                            <?= csrfTokenField(); ?>

                                            <input
                                                type="hidden"
                                                name="registration_id"
                                                value="<?= (int) $registration['id']; ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="student-outline-button"
                                            >
                                                Cancel
                                            </button>
                                        </form>

                                    <?php else: ?>

                                        <span>—</span>

                                    <?php endif; ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <p class="student-registration-result-count">
                Showing <?= count($filteredRegistrations); ?>
                of <?= $totalRegistrations; ?> registrations.
            </p>

        <?php endif; ?>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
