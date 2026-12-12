
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('student');

$basePath = '../';
$pageTitle = 'Event Details';
$pageDescription = 'View school event information.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student';
$activePage = 'events';

$userId = (int) $_SESSION['user']['id'];

// Validate the event ID.
$eventId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$event = null;
$registrations = [];
$eventRegistrations = [];
$studentRegistration = null;

if ($eventId && $eventId > 0) {

    // Retrieve the selected event.
    $event = $eventService->getEvent($eventId);

    if ($event) {

        // Retrieve registrations belonging to this student.
        $registrations = $registrationService->getStudentRegistrations(
            $userId
        );

        // Retrieve all registrations to calculate event capacity.
        $allRegistrations = $registrationService->getAllRegistrations();

        foreach ($allRegistrations as $registration) {

            if (
                (int) $registration['event_id'] === (int) $eventId &&
                in_array(
                    $registration['status'],
                    ['pending', 'approved'],
                    true
                )
            ) {
                $eventRegistrations[] = $registration;
            }
        }

        // Check whether the current student already has a registration.
        foreach ($registrations as $registration) {

            if ((int) $registration['event_id'] === (int) $eventId) {
                $studentRegistration = $registration;
                break;
            }
        }
    }
}

// Calculate registration information.
$capacity = $event ? (int) ($event['capacity'] ?? 0) : 0;

$registered = count($eventRegistrations);

$remaining = $capacity > 0
    ? max(0, $capacity - $registered)
    : 0;

$percentage = $capacity > 0
    ? min(100, ($registered / $capacity) * 100)
    : 0;

$today = date('Y-m-d');

$isPastEvent = $event
    ? $event['event_date'] < $today
    : false;

$isFull = $event
    ? (
        $event['status'] === 'full' ||
        ($capacity > 0 && $remaining <= 0)
    )
    : false;

$canRegister = $event
    ? (
        $event['status'] === 'open' &&
        !$isPastEvent &&
        !$isFull &&
        $studentRegistration === null
    )
    : false;

// Format dates.
$formatEventDate = static function ($date): string {
    if (empty($date)) {
        return 'Date unavailable';
    }

    $timestamp = strtotime($date);

    return $timestamp
        ? date('F j, Y', $timestamp)
        : 'Date unavailable';
};

// Format times.
$formatEventTime = static function ($time): string {
    if (empty($time)) {
        return 'Time unavailable';
    }

    $timestamp = strtotime($time);

    return $timestamp
        ? date('g:i A', $timestamp)
        : 'Time unavailable';
};

// Escape HTML output.
$e = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

// Determine displayed status.
$displayStatus = '';

if ($event) {

    if ($isPastEvent || in_array(
        $event['status'],
        ['cancelled', 'completed', 'draft'],
        true
    )) {
        $displayStatus = ucfirst($event['status']);

    } elseif ($isFull) {
        $displayStatus = 'Full';

    } else {
        $displayStatus = 'Open';
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/student-sidebar.php';

?>

<main class="portal-content">

    <a href="events.php" class="student-back-link">
        <i class="fa-solid fa-arrow-left"></i>
        Back to Events
    </a>

    <?php if (!$event): ?>

        <section class="student-empty-state">

            <i class="fa-regular fa-calendar-xmark"></i>

            <h2>Event Not Found</h2>

            <p>
                The event you're looking for does not exist
                or may no longer be available.
            </p>

            <a href="events.php" class="student-primary-button">
                Browse Events
            </a>

        </section>

    <?php else: ?>

        <section class="student-detail-banner">

            <span class="student-eyebrow">
                EVENT INFORMATION
            </span>

            <h1>
                <?= $e($event['title']) ?>
            </h1>

            <p>
                <?= $e($event['category_name'] ?? 'General') ?> Event
            </p>

            <span class="student-status <?= $e(strtolower($displayStatus)) ?>">
                <?= $e($displayStatus) ?>
            </span>

        </section>

        <div class="student-detail-layout">

            <section class="student-detail-main">

                <!-- Event Description -->
                <div class="student-detail-panel">

                    <h2>About This Event</h2>

                    <p>
                        <?= nl2br($e(
                            $event['description']
                            ?? 'No event description available.'
                        )) ?>
                    </p>

                </div>

                <!-- Event Information -->
                <div class="student-detail-panel">

                    <h2>Event Information</h2>

                    <div class="student-detail-information-grid">

                        <div>
                            <i class="fa-regular fa-calendar"></i>

                            <div>
                                <small>Date</small>

                                <strong>
                                    <?= $e($formatEventDate($event['event_date'])) ?>
                                </strong>
                            </div>
                        </div>

                        <div>
                            <i class="fa-regular fa-clock"></i>

                            <div>
                                <small>Time</small>

                                <strong>
                                    <?= $e($formatEventTime($event['start_time'] ?? null)) ?>

                                    <?php if (!empty($event['end_time'])): ?>
                                        -
                                        <?= $e($formatEventTime($event['end_time'])) ?>
                                    <?php endif; ?>
                                </strong>
                            </div>
                        </div>

                        <div>
                            <i class="fa-solid fa-location-dot"></i>

                            <div>
                                <small>Venue</small>

                                <strong>
                                    <?= $e($event['venue_name'] ?? 'To be announced') ?>
                                </strong>
                            </div>
                        </div>

                        <div>
                            <i class="fa-solid fa-layer-group"></i>

                            <div>
                                <small>Category</small>

                                <strong>
                                    <?= $e($event['category_name'] ?? 'General') ?>
                                </strong>
                            </div>
                        </div>

                    </div>

                </div>

            </section>

            <!-- Registration Information -->
            <aside class="student-detail-sidebar">

                <div class="student-detail-panel">

                    <h2>Registration Information</h2>

                    <div class="student-registration-number">

                        <strong>
                            <?= $capacity > 0 ? $remaining : '—' ?>
                        </strong>

                        <span>Available Slots</span>

                    </div>

                    <div class="student-capacity">

                        <div class="student-capacity-label">

                            <span>Registration Capacity</span>

                            <span>
                                <?= $capacity > 0
                                    ? round($percentage) . '%'
                                    : 'Not specified'
                                ?>
                            </span>

                        </div>

                        <div class="student-progress">

                            <div
                                style="width: <?= $percentage ?>%;"
                            ></div>

                        </div>

                        <small>
                            <?= $registered ?>
                            /
                            <?= $capacity > 0 ? $capacity : 'Unlimited' ?>
                            registrations
                        </small>

                    </div>

                    <?php if ($studentRegistration !== null): ?>

                        <div class="student-registration-notice">

                            <strong>Registration Already Exists</strong>

                            <p>
                                Your current registration status is:
                                <strong>
                                    <?= $e(ucfirst($studentRegistration['status'])) ?>
                                </strong>
                            </p>

                            <a
                                href="my-registrations.php"
                                class="student-primary-button"
                            >
                                View My Registrations
                            </a>

                        </div>

                    <?php elseif ($canRegister): ?>

                        <a
                            href="register-event.php?id=<?= (int) $eventId ?>"
                            class="student-primary-button"
                        >
                            <i class="fa-solid fa-clipboard-check"></i>
                            Register for This Event
                        </a>

                    <?php else: ?>

                        <button
                            type="button"
                            class="student-primary-button"
                            disabled
                        >
                            <i class="fa-solid fa-lock"></i>

                            <?php if ($isPastEvent): ?>
                                Event Has Passed
                            <?php elseif ($isFull): ?>
                                Registration Full
                            <?php else: ?>
                                Registration Closed
                            <?php endif; ?>

                        </button>

                    <?php endif; ?>

                </div>

            </aside>

        </div>

    <?php endif; ?>

</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
