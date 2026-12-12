
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('student');

$basePath = '../';
$pageTitle = 'Registration Confirmation';
$pageDescription = 'Review your submitted registration information.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student';
$activePage = 'registrations';

$userId = (int) $_SESSION['user']['id'];

$registrationId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

$registration = false;
$event = false;

if ($registrationId && $registrationId > 0) {

    $registration = $registrationService->getRegistration(
        $registrationId
    );

    // Verify that this registration belongs to the logged-in student.
    if (
        $registration &&
        (int) $registration['user_id'] === $userId
    ) {
        $event = $eventService->getEvent(
            (int) $registration['event_id']
        );
    } else {
        $registration = false;
    }
}

$e = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$formatDate = static function ($date): string {
    $timestamp = strtotime($date ?? '');

    return $timestamp
        ? date('F j, Y', $timestamp)
        : 'Date unavailable';
};

$formatTime = static function ($time): string {
    $timestamp = strtotime($time ?? '');

    return $timestamp
        ? date('g:i A', $timestamp)
        : 'Time unavailable';
};

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/student-sidebar.php';

?>

<main class="portal-content">

    <?php if (!$registration || !$event): ?>

        <section class="student-empty-state">

            <i class="fa-solid fa-circle-exclamation"></i>

            <h2>Registration Not Found</h2>

            <p>
                We could not find this registration in your account.
                It may not exist or may belong to another student.
            </p>

            <a href="my-registrations.php" class="student-primary-button">
                View My Registrations
            </a>

        </section>

    <?php else: ?>

        <section class="student-confirmation-card">

            <div class="student-confirmation-icon">
                <i class="fa-solid fa-check"></i>
            </div>

            <span class="student-eyebrow">
                REGISTRATION SUCCESSFULLY SUBMITTED
            </span>

            <h1>Thank You for Registering!</h1>

            <p class="student-confirmation-description">
                Your registration has been saved successfully.
                Please keep your reference number for future reference.
            </p>

            <div class="student-confirmation-status">
                <i class="fa-solid fa-clock"></i>
                <?= $e(ucfirst($registration['status'])) ?> — Awaiting administrative review
            </div>

            <div class="student-confirmation-details">

                <h2>Registration Reference</h2>

                <div class="student-confirmation-row">
                    <span>Reference Number</span>
                    <strong><?= $e($registration['reference_number']) ?></strong>
                </div>

                <h2>Event Information</h2>

                <div class="student-confirmation-row">
                    <span>Event</span>
                    <strong><?= $e($event['title']) ?></strong>
                </div>

                <div class="student-confirmation-row">
                    <span>Date</span>
                    <strong>
                        <?= $e($formatDate($event['event_date'])) ?>
                    </strong>
                </div>

                <div class="student-confirmation-row">
                    <span>Time</span>
                    <strong>
                        <?= $e($formatTime($event['start_time'] ?? null)) ?>

                        <?php if (!empty($event['end_time'])): ?>
                            - <?= $e($formatTime($event['end_time'])) ?>
                        <?php endif; ?>
                    </strong>
                </div>

                <div class="student-confirmation-row">
                    <span>Venue</span>
                    <strong>
                        <?= $e($event['venue_name'] ?? 'To be announced') ?>
                    </strong>
                </div>

                <h2 class="student-confirmation-subheading">
                    Submitted Student Information
                </h2>

                <div class="student-confirmation-row">
                    <span>Student Name</span>
                    <strong><?= $e($registration['student_name']) ?></strong>
                </div>

                <div class="student-confirmation-row">
                    <span>Student ID</span>
                    <strong><?= $e($registration['student_id_snapshot']) ?></strong>
                </div>

                <div class="student-confirmation-row">
                    <span>Email</span>
                    <strong><?= $e($registration['email_snapshot']) ?></strong>
                </div>

                <div class="student-confirmation-row">
                    <span>Course</span>
                    <strong><?= $e($registration['course_snapshot']) ?></strong>
                </div>

                <div class="student-confirmation-row">
                    <span>Year Level</span>
                    <strong><?= $e($registration['year_level_snapshot']) ?></strong>
                </div>

                <div class="student-confirmation-row">
                    <span>Contact Number</span>
                    <strong><?= $e($registration['contact_number_snapshot']) ?></strong>
                </div>

                <?php if (!empty($registration['remarks'])): ?>

                    <div class="student-confirmation-row">
                        <span>Additional Notes</span>
                        <strong><?= $e($registration['remarks']) ?></strong>
                    </div>

                <?php endif; ?>

            </div>

            <div class="student-confirmation-actions">

                <a
                    href="my-registrations.php"
                    class="student-outline-button"
                >
                    My Registrations
                </a>

                <a
                    href="events.php"
                    class="student-primary-button"
                >
                    Browse More Events
                </a>

            </div>

        </section>

    <?php endif; ?>

</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
