
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('student');

$basePath = '../';
$pageTitle = 'Browse Events';
$pageDescription = 'Discover upcoming school events.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student';
$activePage = 'events';

// Retrieve events and registrations from the database.
$allEvents = $eventService->getAllEvents();
$allRegistrations = $registrationService->getAllRegistrations();

$today = date('Y-m-d');

// Count registrations by event.
// Pending and approved registrations occupy event slots.
$registrationCounts = [];

foreach ($allRegistrations as $registration) {
    if (
        in_array(
            $registration['status'],
            ['pending', 'approved'],
            true
        )
    ) {
        $eventId = (int) $registration['event_id'];

        if (!isset($registrationCounts[$eventId])) {
            $registrationCounts[$eventId] = 0;
        }

        $registrationCounts[$eventId]++;
    }
}

// Only display upcoming events that students can browse.
$events = array_values(array_filter(
    $allEvents,
    function ($event) use ($today) {
        return
            in_array($event['status'], ['open', 'full'], true) &&
            $event['event_date'] >= $today;
    }
));

// Sort upcoming events by date and start time.
usort($events, function ($a, $b) {
    $dateComparison = strcmp(
        $a['event_date'],
        $b['event_date']
    );

    if ($dateComparison !== 0) {
        return $dateComparison;
    }

    return strcmp(
        $a['start_time'] ?? '',
        $b['start_time'] ?? ''
    );
});

// Calculate summary statistics.
$totalUpcoming = count($events);

$openEvents = count(array_filter(
    $events,
    fn($event) => $event['status'] === 'open'
));

$fullEvents = count(array_filter(
    $events,
    fn($event) => $event['status'] === 'full'
));

// HTML escaping helper.
$e = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

// Format event date.
$formatEventDate = static function ($date): string {
    if (empty($date)) {
        return 'Date unavailable';
    }

    $timestamp = strtotime($date);

    return $timestamp
        ? date('F j, Y', $timestamp)
        : 'Date unavailable';
};

// Format event time.
$formatEventTime = static function ($time): string {
    if (empty($time)) {
        return 'Time unavailable';
    }

    $timestamp = strtotime($time);

    return $timestamp
        ? date('g:i A', $timestamp)
        : 'Time unavailable';
};

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/student-sidebar.php';

?>

<main class="portal-content">

    <!-- Page Heading -->
    <section class="student-page-heading">

        <div>
            <span class="student-eyebrow">DISCOVER AND PARTICIPATE</span>

            <h1>Browse Events</h1>

            <p>
                Explore upcoming school activities and find events
                that interest you.
            </p>
        </div>

        <a
            href="my-registrations.php"
            class="student-outline-button"
        >
            My Registrations
        </a>

    </section>

    <!-- Event Summary -->
    <section class="student-event-summary">

        <div class="student-summary-card">
            <div>
                <span>Upcoming Events</span>
                <h2><?= $totalUpcoming ?></h2>
            </div>
        </div>

        <div class="student-summary-card">
            <div>
                <span>Open for Registration</span>
                <h2><?= $openEvents ?></h2>
            </div>
        </div>

        <div class="student-summary-card">
            <div>
                <span>Fully Booked</span>
                <h2><?= $fullEvents ?></h2>
            </div>
        </div>

    </section>

    <!-- Events -->
    <section class="student-event-section">

        <div class="student-section-heading">
            <div>
                <h2>Upcoming School Events</h2>
                <p>Browse the available activities and event details.</p>
            </div>
        </div>

        <?php if (empty($events)): ?>

            <div class="student-empty-state">
                <h3>No Upcoming Events</h3>

                <p>
                    There are currently no upcoming events available.
                    Please check again later.
                </p>
            </div>

        <?php else: ?>

            <div class="student-event-grid">

                <?php foreach ($events as $event): ?>

                    <?php
                    $eventId = (int) $event['id'];

                    $capacity = (int) ($event['capacity'] ?? 0);

                    $registered = $registrationCounts[$eventId] ?? 0;

                    $remainingSlots = max(
                        0,
                        $capacity - $registered
                    );

                    $progress = $capacity > 0
                        ? min(100, ($registered / $capacity) * 100)
                        : 0;

                    $isFull =
                        $event['status'] === 'full' ||
                        ($capacity > 0 && $remainingSlots <= 0);

                    $statusClass = $isFull ? 'full' : 'open';

                    $statusLabel = $isFull
                        ? 'Fully Booked'
                        : 'Open for Registration';
                    ?>

                    <article class="student-event-card">

                        <div class="student-event-card-top">

                            <span class="student-category">
                                <?= $e($event['category_name'] ?? 'General') ?>
                            </span>

                            <span class="student-status <?= $statusClass ?>">
                                <?= $e($statusLabel) ?>
                            </span>

                        </div>

                        <div class="student-event-card-content">

                            <h3><?= $e($event['title']) ?></h3>

                            <p>
                                <?= $e(
                                    !empty($event['description'])
                                        ? $event['description']
                                        : 'No event description available.'
                                ) ?>
                            </p>

                            <div class="student-event-information">

                                <div>
                                    <span>Date</span>
                                    <strong>
                                        <?= $e($formatEventDate($event['event_date'])) ?>
                                    </strong>
                                </div>

                                <div>
                                    <span>Time</span>
                                    <strong>
                                        <?= $e($formatEventTime($event['start_time'] ?? null)) ?>

                                        <?php if (!empty($event['end_time'])): ?>
                                            -
                                            <?= $e($formatEventTime($event['end_time'])) ?>
                                        <?php endif; ?>
                                    </strong>
                                </div>

                                <div>
                                    <span>Venue</span>
                                    <strong>
                                        <?= $e($event['venue_name'] ?? 'To be announced') ?>
                                    </strong>
                                </div>

                            </div>

                            <div class="student-capacity">

                                <div class="student-capacity-heading">
                                    <span>Registration</span>

                                    <strong>
                                        <?= $registered ?> / <?= $capacity ?>
                                    </strong>
                                </div>

                                <div class="student-progress">
                                    <div
                                        class="student-progress-bar"
                                        style="width: <?= $progress ?>%;"
                                    ></div>
                                </div>

                                <small>
                                    <?php if ($capacity > 0): ?>
                                        <?= $remainingSlots ?> slot(s) remaining
                                    <?php else: ?>
                                        Capacity not specified
                                    <?php endif; ?>
                                </small>

                            </div>

                        </div>

                        <div class="student-event-card-footer">

                            <a
                                href="event-details.php?id=<?= $eventId ?>"
                                class="student-view-button"
                            >
                                View Event Details
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
