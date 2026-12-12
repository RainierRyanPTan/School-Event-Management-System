<?php
require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');
// Admin Manage Participants Page

$basePath = '../';
$pageTitle = 'Manage Participants';
$pageDescription = 'Review and manage student event registrations.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student Council Admin';
$activePage = 'participants';

/*
 * Temporary sample participant registrations.
 * These will eventually come from the database.
 */
$participants = [
    [
        'id' => 1,
        'reference' => 'REG-2026-001',
        'student_id' => '2026-00125',
        'name' => 'Alex Morgan',
        'email' => 'alex.morgan@school.edu',
        'course' => 'BSIT',
        'year' => '3rd Year',
        'event' => 'IT Week 2026',
        'event_id' => 1,
        'registered_on' => '2026-12-08',
        'status' => 'Confirmed'
    ],
    [
        'id' => 2,
        'reference' => 'REG-2026-002',
        'student_id' => '2026-00126',
        'name' => 'Sophia Carter',
        'email' => 'sophia.carter@school.edu',
        'course' => 'BSCS',
        'year' => '2nd Year',
        'event' => 'Web Development Seminar',
        'event_id' => 2,
        'registered_on' => '2026-12-09',
        'status' => 'Pending'
    ],
    [
        'id' => 3,
        'reference' => 'REG-2026-003',
        'student_id' => '2026-00127',
        'name' => 'Daniel Reyes',
        'email' => 'daniel.reyes@school.edu',
        'course' => 'BSIT',
        'year' => '4th Year',
        'event' => 'IT Week 2026',
        'event_id' => 1,
        'registered_on' => '2026-12-09',
        'status' => 'Confirmed'
    ],
    [
        'id' => 4,
        'reference' => 'REG-2026-004',
        'student_id' => '2026-00128',
        'name' => 'Olivia Bennett',
        'email' => 'olivia.bennett@school.edu',
        'course' => 'BSIT',
        'year' => '1st Year',
        'event' => 'Cybersecurity Awareness Seminar',
        'event_id' => 3,
        'registered_on' => '2026-12-10',
        'status' => 'Pending'
    ],
    [
        'id' => 5,
        'reference' => 'REG-2026-005',
        'student_id' => '2026-00129',
        'name' => 'Ethan Cruz',
        'email' => 'ethan.cruz@school.edu',
        'course' => 'BSCS',
        'year' => '3rd Year',
        'event' => 'Programming Competition',
        'event_id' => 5,
        'registered_on' => '2026-12-10',
        'status' => 'Rejected'
    ],
    [
        'id' => 6,
        'reference' => 'REG-2026-006',
        'student_id' => '2026-00130',
        'name' => 'Isabella Flores',
        'email' => 'isabella.flores@school.edu',
        'course' => 'BSIT',
        'year' => '2nd Year',
        'event' => 'Student Leadership Workshop',
        'event_id' => 4,
        'registered_on' => '2026-12-11',
        'status' => 'Confirmed'
    ],
    [
        'id' => 7,
        'reference' => 'REG-2026-007',
        'student_id' => '2026-00131',
        'name' => 'Liam Santos',
        'email' => 'liam.santos@school.edu',
        'course' => 'BSIT',
        'year' => '3rd Year',
        'event' => 'Web Development Seminar',
        'event_id' => 2,
        'registered_on' => '2026-12-11',
        'status' => 'Pending'
    ],
    [
        'id' => 8,
        'reference' => 'REG-2026-008',
        'student_id' => '2026-00132',
        'name' => 'Mia Garcia',
        'email' => 'mia.garcia@school.edu',
        'course' => 'BSCS',
        'year' => '4th Year',
        'event' => 'IT Week 2026',
        'event_id' => 1,
        'registered_on' => '2026-12-12',
        'status' => 'Confirmed'
    ]
];

$totalParticipants = count($participants);
$confirmedCount = count(array_filter($participants, fn($p) => $p['status'] === 'Confirmed'));
$pendingCount = count(array_filter($participants, fn($p) => $p['status'] === 'Pending'));
$rejectedCount = count(array_filter($participants, fn($p) => $p['status'] === 'Rejected'));

$events = array_values(array_unique(array_column($participants, 'event')));

include '../includes/header.php';
include '../includes/admin-sidebar.php';
?>

<main class="main-content">

    <!-- Page Heading -->
    <div class="page-heading admin-participants-heading">
        <div>
            <h1>Manage Participants</h1>
            <p>Review student registrations and manage participation.</p>
        </div>
    </div>

    <!-- Statistics -->
    <section class="participant-statistics">

        <div class="participant-stat-card">
            <div class="participant-stat-icon total">♙</div>
            <div>
                <p>Total Registrations</p>
                <h2 id="totalParticipants"><?= $totalParticipants ?></h2>
            </div>
        </div>

        <div class="participant-stat-card">
            <div class="participant-stat-icon confirmed">✓</div>
            <div>
                <p>Confirmed</p>
                <h2 id="confirmedParticipants"><?= $confirmedCount ?></h2>
            </div>
        </div>

        <div class="participant-stat-card">
            <div class="participant-stat-icon pending">◷</div>
            <div>
                <p>Pending Approval</p>
                <h2 id="pendingParticipants"><?= $pendingCount ?></h2>
            </div>
        </div>

        <div class="participant-stat-card">
            <div class="participant-stat-icon rejected">×</div>
            <div>
                <p>Rejected</p>
                <h2 id="rejectedParticipants"><?= $rejectedCount ?></h2>
            </div>
        </div>

    </section>

    <!-- Participant Records -->
    <section class="content-card participant-records-card">

        <div class="content-card-header participant-records-header">
            <div>
                <h2>Student Registrations</h2>
                <p>View and review submitted event registrations.</p>
            </div>

            <span class="participant-record-count" id="visibleParticipantCount">
                <?= $totalParticipants ?> Registrations
            </span>
        </div>

        <!-- Search and Filters -->
        <div class="participant-toolbar">

            <div class="participant-search">
                <span>⌕</span>
                <input
                    type="search"
                    id="participantSearch"
                    placeholder="Search student, ID, or event..."
                    aria-label="Search participants"
                >
            </div>

            <select id="participantEventFilter" aria-label="Filter by event">
                <option value="all">All Events</option>

                <?php foreach ($events as $event): ?>
                    <option value="<?= htmlspecialchars($event, ENT_QUOTES) ?>">
                        <?= htmlspecialchars($event) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <select id="participantStatusFilter" aria-label="Filter by status">
                <option value="all">All Statuses</option>
                <option value="Confirmed">Confirmed</option>
                <option value="Pending">Pending</option>
                <option value="Rejected">Rejected</option>
            </select>

        </div>

        <!-- Participants Table -->
        <div class="participant-table-wrapper">

            <table class="data-table participant-table">

                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Event</th>
                        <th>Registration Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody id="participantTableBody">

                    <?php foreach ($participants as $participant): ?>

                        <tr
                            data-id="<?= (int) $participant['id'] ?>"
                            data-reference="<?= htmlspecialchars($participant['reference'], ENT_QUOTES) ?>"
                            data-student-id="<?= htmlspecialchars($participant['student_id'], ENT_QUOTES) ?>"
                            data-name="<?= htmlspecialchars($participant['name'], ENT_QUOTES) ?>"
                            data-email="<?= htmlspecialchars($participant['email'], ENT_QUOTES) ?>"
                            data-course="<?= htmlspecialchars($participant['course'], ENT_QUOTES) ?>"
                            data-year="<?= htmlspecialchars($participant['year'], ENT_QUOTES) ?>"
                            data-event="<?= htmlspecialchars($participant['event'], ENT_QUOTES) ?>"
                            data-event-id="<?= (int) $participant['event_id'] ?>"
                            data-date="<?= htmlspecialchars($participant['registered_on'], ENT_QUOTES) ?>"
                            data-status="<?= htmlspecialchars($participant['status'], ENT_QUOTES) ?>"
                        >

                            <td>
                                <div class="participant-student-info">
                                    <div class="participant-avatar">
                                        <?= strtoupper(substr($participant['name'], 0, 1)) ?>
                                    </div>

                                    <div>
                                        <strong>
                                            <?= htmlspecialchars($participant['name']) ?>
                                        </strong>
                                        <span>
                                            <?= htmlspecialchars($participant['student_id']) ?>
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <div class="participant-event-info">
                                    <strong>
                                        <?= htmlspecialchars($participant['event']) ?>
                                    </strong>
                                    <span>
                                        <?= htmlspecialchars($participant['reference']) ?>
                                    </span>
                                </div>
                            </td>

                            <td>
                                <?= date('M d, Y', strtotime($participant['registered_on'])) ?>
                            </td>

                            <td>
                                <span class="participant-status status-<?= strtolower($participant['status']) ?>">
                                    <?= htmlspecialchars($participant['status']) ?>
                                </span>
                            </td>

                            <td>
                                <div class="participant-actions">

                                    <button
                                        type="button"
                                        class="participant-action-button view-participant"
                                        title="View Details"
                                        aria-label="View participant details"
                                    >⌕</button>

                                    <?php if ($participant['status'] === 'Pending'): ?>

                                        <button
                                            type="button"
                                            class="participant-action-button approve-participant"
                                            title="Approve Registration"
                                            aria-label="Approve registration"
                                        >✓</button>

                                        <button
                                            type="button"
                                            class="participant-action-button reject-participant"
                                            title="Reject Registration"
                                            aria-label="Reject registration"
                                        >×</button>

                                    <?php endif; ?>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <div class="participant-empty-state" id="participantEmpty" hidden>
            <div>♙</div>
            <h3>No registrations found</h3>
            <p>Try another search term or change your filters.</p>
        </div>

    </section>

    <div class="participant-demo-note">
        <strong>Demo Mode:</strong>
        Participant records are temporary sample data.
        Approval and rejection actions only update the current page.
        Changes will not be saved after refreshing.
    </div>

</main>

<!-- Participant Details Modal -->
<div class="participant-modal" id="participantModal" hidden>

    <div class="participant-modal-backdrop" data-close-participant></div>

    <section
        class="participant-modal-content"
        role="dialog"
        aria-modal="true"
        aria-labelledby="participantModalTitle"
    >

        <div class="participant-modal-header">
            <div>
                <h2 id="participantModalTitle">Participant Details</h2>
                <p>Registration information</p>
            </div>

            <button type="button" id="closeParticipantModal"
                    class="participant-modal-close"
                    aria-label="Close modal">×</button>
        </div>

        <div id="participantDetails" class="participant-details"></div>

        <div class="participant-modal-footer">
            <button type="button" class="btn btn-secondary"
                    id="closeParticipantDetails">Close</button>
        </div>

    </section>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const tableBody = document.getElementById('participantTableBody');
    const searchInput = document.getElementById('participantSearch');
    const eventFilter = document.getElementById('participantEventFilter');
    const statusFilter = document.getElementById('participantStatusFilter');
    const emptyState = document.getElementById('participantEmpty');
    const visibleCount = document.getElementById('visibleParticipantCount');

    const modal = document.getElementById('participantModal');
    const detailsContainer = document.getElementById('participantDetails');

    function updateStatistics() {
        const rows = Array.from(tableBody.querySelectorAll('tr'));

        const counts = {
            Confirmed: 0,
            Pending: 0,
            Rejected: 0
        };

        rows.forEach(function (row) {
            const status = row.dataset.status;
            if (Object.prototype.hasOwnProperty.call(counts, status)) {
                counts[status]++;
            }
        });

        document.getElementById('totalParticipants').textContent = rows.length;
        document.getElementById('confirmedParticipants').textContent = counts.Confirmed;
        document.getElementById('pendingParticipants').textContent = counts.Pending;
        document.getElementById('rejectedParticipants').textContent = counts.Rejected;
    }

    function applyFilters() {
        const search = searchInput.value.toLowerCase().trim();
        const selectedEvent = eventFilter.value;
        const selectedStatus = statusFilter.value;

        const rows = Array.from(tableBody.querySelectorAll('tr'));
        let shown = 0;

        rows.forEach(function (row) {
            const searchText = [
                row.dataset.name,
                row.dataset.studentId,
                row.dataset.event,
                row.dataset.reference
            ].join(' ').toLowerCase();

            const matchesSearch = searchText.includes(search);
            const matchesEvent =
                selectedEvent === 'all' || row.dataset.event === selectedEvent;
            const matchesStatus =
                selectedStatus === 'all' || row.dataset.status === selectedStatus;

            const show = matchesSearch && matchesEvent && matchesStatus;

            row.hidden = !show;
            if (show) shown++;
        });

        visibleCount.textContent =
            shown + (shown === 1 ? ' Registration' : ' Registrations');

        emptyState.hidden = shown !== 0;
    }

    function createStatusBadge(status) {
        const badge = document.createElement('span');
        badge.className = 'participant-status status-' + status.toLowerCase();
        badge.textContent = status;
        return badge;
    }

    function updateRowStatus(row, status) {
        row.dataset.status = status;

        const statusCell = row.children[3];
        statusCell.replaceChildren(createStatusBadge(status));

        const actionsCell = row.children[4];
        const actions = actionsCell.querySelector('.participant-actions');

        actions.querySelectorAll('.approve-participant, .reject-participant')
            .forEach(function (button) {
                button.remove();
            });

        updateStatistics();
        applyFilters();
    }

    function showParticipantDetails(row) {
        const details = [
            ['Registration Reference', row.dataset.reference],
            ['Student Name', row.dataset.name],
            ['Student ID', row.dataset.studentId],
            ['Email Address', row.dataset.email],
            ['Course', row.dataset.course],
            ['Year Level', row.dataset.year],
            ['Registered Event', row.dataset.event],
            ['Event ID', row.dataset.eventId],
            ['Registration Date', row.dataset.date],
            ['Registration Status', row.dataset.status]
        ];

        detailsContainer.replaceChildren();

        details.forEach(function (detail) {
            const item = document.createElement('div');
            item.className = 'participant-detail-item';

            const label = document.createElement('span');
            label.textContent = detail[0];

            const value = document.createElement('strong');
            value.textContent = detail[1];

            item.append(label, value);
            detailsContainer.appendChild(item);
        });

        modal.hidden = false;
        document.body.classList.add('participant-modal-open');
    }

    function closeModal() {
        modal.hidden = true;
        document.body.classList.remove('participant-modal-open');
    }

    tableBody.addEventListener('click', function (event) {
        const row = event.target.closest('tr');
        if (!row) return;

        if (event.target.closest('.view-participant')) {
            showParticipantDetails(row);
            return;
        }

        if (event.target.closest('.approve-participant')) {
            if (confirm('Approve this student registration?')) {
                updateRowStatus(row, 'Confirmed');
            }
            return;
        }

        if (event.target.closest('.reject-participant')) {
            if (confirm('Reject this student registration?')) {
                updateRowStatus(row, 'Rejected');
            }
        }
    });

    document.getElementById('closeParticipantModal')
        .addEventListener('click', closeModal);

    document.getElementById('closeParticipantDetails')
        .addEventListener('click', closeModal);

    modal.addEventListener('click', function (event) {
        if (event.target.hasAttribute('data-close-participant')) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }
    });

    searchInput.addEventListener('input', applyFilters);
    eventFilter.addEventListener('change', applyFilters);
    statusFilter.addEventListener('change', applyFilters);

    updateStatistics();
    applyFilters();

});
</script>

<?php include '../includes/footer.php'; ?>
