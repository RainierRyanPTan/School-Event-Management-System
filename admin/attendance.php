
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');

$basePath = '../';
$pageTitle = 'Attendance Management';
$pageDescription = 'Monitor and manage event attendance.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student Council Admin';
$activePage = 'attendance';

// Retrieve all registrations and saved attendance records.
$allRegistrations = $registrationService->getAllRegistrations();
$savedAttendance = $attendanceService->getAllAttendance();

// Index saved attendance by registration ID.
$attendanceByRegistration = [];

foreach ($savedAttendance as $record) {
    $attendanceByRegistration[
        (int) $record['registration_id']
    ] = strtolower($record['status']);
}

// Only approved registrations are eligible for attendance tracking.
$attendanceRecords = [];
$eventOptions = [];

foreach ($allRegistrations as $registration) {

    if ($registration['status'] !== 'approved') {
        continue;
    }

    $registrationId = (int) $registration['id'];

    $attendanceStatus = $attendanceByRegistration[$registrationId]
        ?? 'not_marked';

    $eventTitle = $registration['event_title'] ?? 'Unknown Event';

    $attendanceRecords[] = [
        'registration_id' => $registrationId,
        'student' => $registration['student_name'] ?? 'Unknown Student',
        'student_id' => $registration['student_id_snapshot'] ?? '',
        'course' => $registration['course_snapshot'] ?? '',
        'event' => $eventTitle,
        'reference' => $registration['reference_number'] ?? '',
        'status' => $attendanceStatus
    ];

    $eventOptions[$eventTitle] = $eventTitle;
}

// Sort event names alphabetically.
sort($eventOptions);

// Calculate attendance statistics.
$totalParticipants = count($attendanceRecords);

$presentCount = count(array_filter(
    $attendanceRecords,
    fn($record) => $record['status'] === 'present'
));

$absentCount = count(array_filter(
    $attendanceRecords,
    fn($record) => $record['status'] === 'absent'
));

$unmarkedCount = count(array_filter(
    $attendanceRecords,
    fn($record) => $record['status'] === 'not_marked'
));

// Retrieve page messages.
$attendanceError = $_SESSION['attendance_error'] ?? '';
$attendanceSuccess = $_SESSION['attendance_success'] ?? '';

unset(
    $_SESSION['attendance_error'],
    $_SESSION['attendance_success']
);

// Safe HTML output.
$e = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

// Convert attendance status into a display label.
$statusLabel = static function ($status): string {
    return match ($status) {
        'present' => 'Present',
        'absent' => 'Absent',
        default => 'Not Marked'
    };
};

// Generate student initials.
$getInitials = static function ($name): string {
    $parts = preg_split('/\s+/', trim($name));

    if (!$parts || $parts[0] === '') {
        return 'NA';
    }

    $first = strtoupper(substr($parts[0], 0, 1));
    $last = strtoupper(substr(end($parts), 0, 1));

    return $first . $last;
};

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/admin-sidebar.php';

?>

<main class="portal-content">

    <div class="page-heading">
        <div>
            <h1>Attendance Management</h1>
            <p>Track participant attendance across your school events.</p>
        </div>
    </div>

    <?php if ($attendanceSuccess !== ''): ?>
        <div class="alert alert-success">
            <?= $e($attendanceSuccess) ?>
        </div>
    <?php endif; ?>

    <?php if ($attendanceError !== ''): ?>
        <div class="alert alert-danger">
            <?= $e($attendanceError) ?>
        </div>
    <?php endif; ?>

    <!-- Attendance Statistics -->
    <section class="attendance-stats">

        <div class="attendance-stat-card">
            <div class="attendance-stat-icon total-icon">👥</div>
            <div>
                <p>Total Participants</p>
                <h2 id="totalCount"><?= $totalParticipants ?></h2>
            </div>
        </div>

        <div class="attendance-stat-card">
            <div class="attendance-stat-icon present-icon">✓</div>
            <div>
                <p>Present</p>
                <h2 id="presentCount"><?= $presentCount ?></h2>
            </div>
        </div>

        <div class="attendance-stat-card">
            <div class="attendance-stat-icon absent-icon">✕</div>
            <div>
                <p>Absent</p>
                <h2 id="absentCount"><?= $absentCount ?></h2>
            </div>
        </div>

        <div class="attendance-stat-card">
            <div class="attendance-stat-icon unmarked-icon">◷</div>
            <div>
                <p>Not Marked</p>
                <h2 id="unmarkedCount"><?= $unmarkedCount ?></h2>
            </div>
        </div>

    </section>

    <!-- Attendance Records -->
    <section class="content-card attendance-section">

        <div class="attendance-section-heading">
            <div>
                <h2>Participant Attendance</h2>
                <p>Mark each approved participant as present or absent.</p>
            </div>
        </div>

        <!-- Search and Filters -->
        <div class="attendance-toolbar">

            <div class="attendance-search">
                <span>⌕</span>

                <input
                    type="text"
                    id="attendanceSearch"
                    placeholder="Search student or ID..."
                >
            </div>

            <select id="eventFilter">
                <option value="all">All Events</option>

                <?php foreach ($eventOptions as $event): ?>
                    <option value="<?= $e($event) ?>">
                        <?= $e($event) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select id="statusFilter">
                <option value="all">All Status</option>
                <option value="present">Present</option>
                <option value="absent">Absent</option>
                <option value="not_marked">Not Marked</option>
            </select>

        </div>

        <div class="attendance-table-wrapper">

            <table class="data-table attendance-table">

                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Event</th>
                        <th>Registration Ref.</th>
                        <th>Attendance</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody id="attendanceTableBody">

                    <?php if (empty($attendanceRecords)): ?>

                        <tr>
                            <td colspan="5" class="attendance-empty">
                                No approved student registrations found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($attendanceRecords as $record): ?>

                            <?php
                            $status = $record['status'];

                            $statusClass = match ($status) {
                                'present' => 'present',
                                'absent' => 'absent',
                                default => 'not-marked'
                            };
                            ?>

                            <tr
                                data-student="<?= $e(strtolower($record['student'])) ?>"
                                data-student-id="<?= $e(strtolower($record['student_id'])) ?>"
                                data-event="<?= $e($record['event']) ?>"
                                data-status="<?= $e($status) ?>"
                            >

                                <td>
                                    <div class="attendance-student">

                                        <div class="attendance-avatar">
                                            <?= $e($getInitials($record['student'])) ?>
                                        </div>

                                        <div>
                                            <strong>
                                                <?= $e($record['student']) ?>
                                            </strong>

                                            <small>
                                                <?= $e($record['student_id']) ?>
                                            </small>
                                        </div>

                                    </div>
                                </td>

                                <td>
                                    <strong><?= $e($record['event']) ?></strong>

                                    <small class="attendance-course">
                                        <?= $e($record['course']) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= $e($record['reference']) ?>
                                </td>

                                <td>
                                    <span class="attendance-status <?= $statusClass ?>">
                                        <?= $e($statusLabel($status)) ?>
                                    </span>
                                </td>

                                <td>

                                    <div class="attendance-actions">

                                        <form
                                            action="update-attendance.php"
                                            method="POST"
                                        >
                                            <?= csrfTokenField() ?>

                                            <input
                                                type="hidden"
                                                name="registration_id"
                                                value="<?= (int) $record['registration_id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="status"
                                                value="present"
                                            >

                                            <button
                                                type="submit"
                                                class="attendance-action-btn mark-present"
                                                onclick="return confirm('Mark this student as present?');"
                                                title="Mark as present"
                                            >
                                                Present
                                            </button>
                                        </form>

                                        <form
                                            action="update-attendance.php"
                                            method="POST"
                                        >
                                            <?= csrfTokenField() ?>

                                            <input
                                                type="hidden"
                                                name="registration_id"
                                                value="<?= (int) $record['registration_id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="status"
                                                value="absent"
                                            >

                                            <button
                                                type="submit"
                                                class="attendance-action-btn mark-absent"
                                                onclick="return confirm('Mark this student as absent?');"
                                                title="Mark as absent"
                                            >
                                                Absent
                                            </button>
                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

            <div id="attendanceEmptyState" class="attendance-empty" hidden>
                <div>📋</div>
                <h3>No attendance records found</h3>
                <p>Try changing your search or filter.</p>
            </div>

        </div>

        <div class="attendance-note">
            <strong>Note:</strong> Attendance changes are saved to the database.
            You can update a student's attendance whenever necessary.
        </div>

    </section>

</main>

<script>
function filterAttendance() {

    const search = document
        .getElementById('attendanceSearch')
        .value.toLowerCase().trim();

    const selectedEvent =
        document.getElementById('eventFilter').value;

    const selectedStatus =
        document.getElementById('statusFilter').value;

    const rows = document.querySelectorAll(
        '#attendanceTableBody tr[data-student]'
    );

    let visibleCount = 0;

    rows.forEach(row => {

        const student = row.dataset.student;
        const studentId = row.dataset.studentId;
        const event = row.dataset.event;
        const status = row.dataset.status;

        const matchesSearch =
            student.includes(search) ||
            studentId.includes(search);

        const matchesEvent =
            selectedEvent === 'all' ||
            event === selectedEvent;

        const matchesStatus =
            selectedStatus === 'all' ||
            status === selectedStatus;

        const shouldShow =
            matchesSearch && matchesEvent && matchesStatus;

        row.style.display = shouldShow ? '' : 'none';

        if (shouldShow) {
            visibleCount++;
        }
    });

    const emptyState = document.getElementById(
        'attendanceEmptyState'
    );

    emptyState.hidden = visibleCount > 0;
}

document.addEventListener('DOMContentLoaded', function () {

    document
        .getElementById('attendanceSearch')
        .addEventListener('input', filterAttendance);

    document
        .getElementById('eventFilter')
        .addEventListener('change', filterAttendance);

    document
        .getElementById('statusFilter')
        .addEventListener('change', filterAttendance);

});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
