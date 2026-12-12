
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('student');

$basePath = '../';
$pageTitle = 'Register for Event';
$pageDescription = 'Complete your school event registration.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student';
$activePage = 'events';

$userId = (int) $_SESSION['user']['id'];

$eventId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$event = false;

if ($eventId && $eventId > 0) {
    $event = $eventService->getEvent($eventId);
}

// Retrieve existing registrations.
$studentRegistrations = $registrationService->getStudentRegistrations(
    $userId
);

$allRegistrations = $registrationService->getAllRegistrations();

$registeredCount = 0;

if ($event) {
    foreach ($allRegistrations as $registration) {
        if (
            (int) $registration['event_id'] === (int) $eventId &&
            in_array($registration['status'], ['pending', 'approved'], true)
        ) {
            $registeredCount++;
        }
    }
}

// Check whether this student already registered.
$existingRegistration = false;

foreach ($studentRegistrations as $registration) {
    if ((int) $registration['event_id'] === (int) $eventId) {
        $existingRegistration = true;
        break;
    }
}

$capacity = $event ? (int) $event['capacity'] : 0;

$remaining = $capacity > 0
    ? max(0, $capacity - $registeredCount)
    : 0;

$isPastEvent = $event
    ? $event['event_date'] < date('Y-m-d')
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
        !$existingRegistration
    )
    : false;

// Retrieve account information for form defaults.
$student = $_SESSION['user'];

$studentId = $student['student_id'] ?? '';
$course = $student['course'] ?? '';
$yearLevel = $student['year_level'] ?? '';
$contactNumber = $student['contact_number'] ?? '';

$registrationError = $_SESSION['registration_error'] ?? '';
unset($_SESSION['registration_error']);

$e = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$formatDate = static function ($date): string {
    $timestamp = strtotime($date ?? '');

    return $timestamp ? date('F j, Y', $timestamp) : 'Date unavailable';
};

$formatTime = static function ($time): string {
    $timestamp = strtotime($time ?? '');

    return $timestamp ? date('g:i A', $timestamp) : 'Time unavailable';
};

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
            <i class="fa-solid fa-calendar-xmark"></i>
            <h2>Event Not Found</h2>
            <p>The event you selected does not exist.</p>

            <a href="events.php" class="student-primary-button">
                Browse Events
            </a>
        </section>

    <?php elseif ($existingRegistration): ?>

        <section class="student-empty-state">
            <i class="fa-solid fa-circle-check"></i>
            <h2>Already Registered</h2>
            <p>You already have a registration record for this event.</p>

            <a href="my-registrations.php" class="student-primary-button">
                View My Registrations
            </a>
        </section>

    <?php elseif (!$canRegister): ?>

        <section class="student-empty-state">
            <i class="fa-solid fa-lock"></i>
            <h2>Registration Unavailable</h2>
            <p>
                Registration for this event is closed, the event has passed,
                or all available slots have been filled.
            </p>

            <a href="events.php" class="student-primary-button">
                Browse Other Events
            </a>
        </section>

    <?php else: ?>

        <section class="student-page-heading">
            <span class="student-eyebrow">EVENT REGISTRATION</span>
            <h1>Register for an Event</h1>
            <p>Review the event and complete the required information.</p>
        </section>

        <?php if ($registrationError !== ''): ?>
            <div class="alert alert-danger">
                <?= $e($registrationError) ?>
            </div>
        <?php endif; ?>

        <section class="student-detail-panel">

            <h2><?= $e($event['title']) ?></h2>

            <div class="student-detail-information-grid">

                <div>
                    <i class="fa-regular fa-calendar"></i>
                    <div>
                        <small>Date</small>
                        <strong><?= $e($formatDate($event['event_date'])) ?></strong>
                    </div>
                </div>

                <div>
                    <i class="fa-regular fa-clock"></i>
                    <div>
                        <small>Time</small>
                        <strong>
                            <?= $e($formatTime($event['start_time'] ?? null)) ?>
                            <?php if (!empty($event['end_time'])): ?>
                                - <?= $e($formatTime($event['end_time'])) ?>
                            <?php endif; ?>
                        </strong>
                    </div>
                </div>

                <div>
                    <i class="fa-solid fa-location-dot"></i>
                    <div>
                        <small>Venue</small>
                        <strong><?= $e($event['venue_name'] ?? 'To be announced') ?></strong>
                    </div>
                </div>

                <div>
                    <i class="fa-solid fa-users"></i>
                    <div>
                        <small>Available Slots</small>
                        <strong><?= $remaining ?></strong>
                    </div>
                </div>

            </div>

        </section>

        <section class="student-detail-panel" style="margin-top: 24px;">

            <h2>Student Information</h2>

            <p class="student-confirmation-description">
                Your name and email address will be retrieved from your
                student account. Please complete or verify the remaining
                information.
            </p>

            <div class="student-detail-information-grid">

                <div>
                    <label>Student Name</label>
                    <strong><?= $e($student['name'] ?? $userName) ?></strong>
                </div>

                <div>
                    <label>Email Address</label>
                    <strong><?= $e($student['email'] ?? '') ?></strong>
                </div>

            </div>

            <form action="process-registration.php" method="POST">

                <?= csrfTokenField() ?>

                <input
                    type="hidden"
                    name="event_id"
                    value="<?= (int) $eventId ?>"
                >

                <div class="student-detail-information-grid">

                    <div>
                        <label for="student_id">Student ID</label>
                        <input
                            type="text"
                            id="student_id"
                            name="student_id"
                            maxlength="50"
                            value="<?= $e($studentId) ?>"
                            required
                        >
                    </div>

                    <div>
                        <label for="course">Course / Program</label>
                        <input
                            type="text"
                            id="course"
                            name="course"
                            maxlength="100"
                            value="<?= $e($course) ?>"
                            required
                        >
                    </div>

                    <div>
                        <label for="year_level">Year Level</label>
                        <select id="year_level" name="year_level" required>
                            <option value="">Select Year Level</option>

                            <?php
                            $yearOptions = [
                                '1st Year',
                                '2nd Year',
                                '3rd Year',
                                '4th Year',
                                '5th Year'
                            ];
                            ?>

                            <?php foreach ($yearOptions as $year): ?>
                                <option
                                    value="<?= $e($year) ?>"
                                    <?= $yearLevel === $year ? 'selected' : '' ?>
                                >
                                    <?= $e($year) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div>
                        <label for="contact_number">Contact Number</label>
                        <input
                            type="tel"
                            id="contact_number"
                            name="contact_number"
                            maxlength="20"
                            value="<?= $e($contactNumber) ?>"
                            required
                        >
                    </div>

                    <div>
                        <label for="remarks">Additional Notes (Optional)</label>
                        <textarea
                            id="remarks"
                            name="remarks"
                            rows="3"
                            maxlength="1000"
                        ></textarea>
                    </div>

                </div>

                <div style="margin-top: 24px;">

                    <label>
                        <input
                            type="checkbox"
                            name="agree"
                            value="yes"
                            required
                        >
                        I confirm that the information I provided is accurate.
                    </label>

                </div>

                <div class="student-confirmation-actions">

                    <a
                        href="event-details.php?id=<?= (int) $eventId ?>"
                        class="student-outline-button"
                    >
                        Cancel
                    </a>

                    <button type="submit" class="student-primary-button">
                        <i class="fa-solid fa-paper-plane"></i>
                        Submit Registration
                    </button>

                </div>

            </form>

        </section>

    <?php endif; ?>

</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
