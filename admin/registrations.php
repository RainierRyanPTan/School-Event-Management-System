
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');

$basePath = '../';
$pageTitle = 'Manage Registrations';
$pageDescription = 'Review and manage student event registrations.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student Council Admin';
$activePage = 'registrations';

// Retrieve registration records from the database.
$registrations = $registrationService->getAllRegistrations();

// Prepare registration statistics.
$totalRegistrations = count($registrations);
$pendingCount = 0;
$approvedCount = 0;
$rejectedCount = 0;
$cancelledCount = 0;

foreach ($registrations as $registration) {
    switch ($registration['status']) {
        case 'pending':
            $pendingCount++;
            break;

        case 'approved':
            $approvedCount++;
            break;

        case 'rejected':
            $rejectedCount++;
            break;

        case 'cancelled':
            $cancelledCount++;
            break;
    }
}

// Retrieve page messages.
$registrationError = $_SESSION['registration_error'] ?? '';
$registrationSuccess = $_SESSION['registration_success'] ?? '';

unset(
    $_SESSION['registration_error'],
    $_SESSION['registration_success']
);

// Safely display database values.
$e = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

// Format registration dates.
$formatDate = static function ($date): string {
    if (empty($date)) {
        return 'Not available';
    }

    $timestamp = strtotime($date);

    return $timestamp
        ? date('M d, Y', $timestamp)
        : 'Not available';
};

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/admin-sidebar.php';

?>

<main class="portal-content">

    <div class="page-header">
        <div>
            <h1>Manage Registrations</h1>
            <p>Review and manage student event registrations.</p>
        </div>
    </div>

    <?php if ($registrationSuccess !== ''): ?>
        <div class="alert alert-success">
            <?= $e($registrationSuccess) ?>
        </div>
    <?php endif; ?>

    <?php if ($registrationError !== ''): ?>
        <div class="alert alert-danger">
            <?= $e($registrationError) ?>
        </div>
    <?php endif; ?>

    <!-- Registration Statistics -->
    <section class="stats-grid">

        <div class="stat-card">
            <div class="stat-card-content">
                <span class="stat-label">Total Registrations</span>
                <h2><?= $totalRegistrations ?></h2>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card-content">
                <span class="stat-label">Pending</span>
                <h2><?= $pendingCount ?></h2>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card-content">
                <span class="stat-label">Approved</span>
                <h2><?= $approvedCount ?></h2>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card-content">
                <span class="stat-label">Rejected</span>
                <h2><?= $rejectedCount ?></h2>
            </div>
        </div>

    </section>

    <!-- Registrations Table -->
    <section class="content-section">

        <div class="section-header">
            <div>
                <h2>Student Registrations</h2>
                <p>View registration details and their current status.</p>
            </div>
        </div>

        <!-- Search and Filter -->
        <div class="table-toolbar">

            <div class="search-box">
                <input
                    type="search"
                    id="registrationSearch"
                    placeholder="Search student, event, or reference number..."
                >
            </div>

            <div class="filter-group">
                <select id="statusFilter">
                    <option value="all">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>

        </div>

        <div class="table-container">

            <table class="data-table" id="registrationsTable">

                <thead>
                    <tr>
                        <th>Reference No.</th>
                        <th>Student</th>
                        <th>Event</th>
                        <th>Registration Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($registrations)): ?>

                        <tr>
                            <td colspan="6" class="empty-state">
                                No student registrations found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($registrations as $registration): ?>

                            <?php
                            $status = strtolower(
                                $registration['status'] ?? 'pending'
                            );

                            $statusClass = match ($status) {
                                'approved' => 'status-approved',
                                'rejected' => 'status-rejected',
                                'cancelled' => 'status-cancelled',
                                default => 'status-pending'
                            };

                            $studentName =
                                $registration['student_name'] ?? 'Unknown Student';

                            $studentId =
                                $registration['student_id_snapshot'] ?? '';

                            $eventTitle =
                                $registration['event_title'] ?? 'Unknown Event';

                            $referenceNumber =
                                $registration['reference_number'] ?? '';

                            $registrationId =
                                (int) ($registration['id'] ?? 0);
                            ?>

                            <tr
                                class="registration-row"
                                data-status="<?= $e($status) ?>"
                            >

                                <td>
                                    <strong>
                                        <?= $e($referenceNumber) ?>
                                    </strong>
                                </td>

                                <td>
                                    <strong><?= $e($studentName) ?></strong>

                                    <small>
                                        <?= $e($studentId) ?>
                                    </small>

                                    <small>
                                        <?= $e($registration['email_snapshot'] ?? '') ?>
                                    </small>
                                </td>

                                <td>
                                    <strong><?= $e($eventTitle) ?></strong>

                                    <small>
                                        <?= $e($formatDate(
                                            $registration['event_date'] ?? null
                                        )) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= $e($formatDate(
                                        $registration['registered_at'] ?? null
                                    )) ?>
                                </td>

                                <td>
                                    <span class="status-badge <?= $e($statusClass) ?>">
                                        <?= $e(ucfirst($status)) ?>
                                    </span>
                                </td>

                                <td>

                                    <?php if ($status === 'pending'): ?>

                                        <div class="action-buttons">

                                            <form
                                                action="update-registration.php"
                                                method="POST"
                                            >
                                                <?= csrfTokenField() ?>

                                                <input
                                                    type="hidden"
                                                    name="registration_id"
                                                    value="<?= $registrationId ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="approve"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-primary btn-sm"
                                                    onclick="return confirm('Approve this student registration?');"
                                                >
                                                    Approve
                                                </button>
                                            </form>

                                            <form
                                                action="update-registration.php"
                                                method="POST"
                                            >
                                                <?= csrfTokenField() ?>

                                                <input
                                                    type="hidden"
                                                    name="registration_id"
                                                    value="<?= $registrationId ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="reject"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Reject this student registration?');"
                                                >
                                                    Reject
                                                </button>
                                            </form>

                                        </div>

                                    <?php else: ?>

                                        <span class="text-muted">
                                            No actions available
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    <tr id="noSearchResults" style="display: none;">
                        <td colspan="6" class="empty-state">
                            No registrations match your search.
                        </td>
                    </tr>

                </tbody>

            </table>

        </div>

    </section>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('registrationSearch');
    const statusFilter = document.getElementById('statusFilter');
    const rows = document.querySelectorAll('.registration-row');
    const noResults = document.getElementById('noSearchResults');

    function filterRegistrations() {

        const searchValue = searchInput.value.toLowerCase().trim();
        const selectedStatus = statusFilter.value;

        let visibleCount = 0;

        rows.forEach(function (row) {

            const rowText = row.textContent.toLowerCase();
            const rowStatus = row.dataset.status;

            const matchesSearch = rowText.includes(searchValue);

            const matchesStatus =
                selectedStatus === 'all' ||
                rowStatus === selectedStatus;

            const visible = matchesSearch && matchesStatus;

            row.style.display = visible ? '' : 'none';

            if (visible) {
                visibleCount++;
            }

        });

        noResults.style.display =
            visibleCount === 0 && rows.length > 0 ? '' : 'none';
    }

    searchInput.addEventListener('input', filterRegistrations);
    statusFilter.addEventListener('change', filterRegistrations);

});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
