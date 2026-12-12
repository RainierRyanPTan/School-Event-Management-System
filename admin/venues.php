
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');

$basePath = '../';
$pageTitle = 'Manage Venues';
$pageDescription = 'Manage school event locations and facilities.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student Council Admin';
$activePage = 'venues';

// Handle venue actions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfRequest()) {
        $_SESSION['venue_error'] =
            'Your session expired or the security token is invalid. Please try again.';

        header('Location: venues.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {

        $venueData = [
            'name' => $_POST['name'] ?? '',
            'location' => $_POST['location'] ?? '',
            'capacity' => $_POST['capacity'] ?? '',
            'status' => $_POST['status'] ?? 'available'
        ];

        if ($action === 'create') {

            $result = $venueService->createVenue($venueData);

        } else {

            $venueId = filter_var(
                $_POST['venue_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$venueId || $venueId <= 0) {
                $result = [
                    'success' => false,
                    'message' => 'Invalid venue selected.'
                ];
            } else {
                $result = $venueService->updateVenue(
                    $venueId,
                    $venueData
                );
            }
        }

    } elseif ($action === 'delete') {

        $venueId = filter_var(
            $_POST['venue_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$venueId || $venueId <= 0) {

            $result = [
                'success' => false,
                'message' => 'Invalid venue selected.'
            ];

        } else {

            // Prevent deleting a venue assigned to an event.
            $events = $eventService->getAllEvents();

            $assignedEvents = array_filter(
                $events,
                static function ($event) use ($venueId) {
                    return (int) ($event['venue_id'] ?? 0) === $venueId;
                }
            );

            if (count($assignedEvents) > 0) {

                $result = [
                    'success' => false,
                    'message' => 'This venue is assigned to an event. Reassign those events before deleting it.'
                ];

            } else {
                $result = $venueService->deleteVenue($venueId);
            }
        }

    } else {

        $result = [
            'success' => false,
            'message' => 'Invalid venue action.'
        ];
    }

    if (!empty($result['success'])) {
        $_SESSION['venue_success'] = $result['message'];
    } else {
        $_SESSION['venue_error'] = $result['message'];
    }

    header('Location: venues.php');
    exit;
}

// Retrieve messages.
$venueError = $_SESSION['venue_error'] ?? '';
$venueSuccess = $_SESSION['venue_success'] ?? '';

unset(
    $_SESSION['venue_error'],
    $_SESSION['venue_success']
);

// Retrieve venues from database.
$venues = $venueService->getAllVenues();

// Calculate statistics.
$totalVenues = count($venues);

$availableVenues = 0;
$maintenanceVenues = 0;
$unavailableVenues = 0;

foreach ($venues as &$venue) {

    $venue['status'] = strtolower($venue['status'] ?? 'unavailable');

    if ($venue['status'] === 'available') {
        $availableVenues++;
    } elseif ($venue['status'] === 'maintenance') {
        $maintenanceVenues++;
    } elseif ($venue['status'] === 'unavailable') {
        $unavailableVenues++;
    }
}
unset($venue);

include '../includes/header.php';
include '../includes/admin-sidebar.php';
?>

<main class="portal-content">

    <div class="page-heading venue-page-heading">
        <div>
            <h1>Manage Venues</h1>
            <p>Manage the locations and facilities available for school events.</p>
        </div>

        <button
            type="button"
            class="btn btn-primary"
            onclick="openVenueModal()"
        >
            + Add Venue
        </button>
    </div>

    <?php if ($venueError !== ''): ?>
        <div class="auth-error-message" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?= htmlspecialchars($venueError, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php if ($venueSuccess !== ''): ?>
        <div class="auth-success-message" role="status">
            <i class="fa-solid fa-circle-check"></i>
            <?= htmlspecialchars($venueSuccess, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <!-- Venue Statistics -->
    <section class="venue-stats">

        <div class="venue-stat-card">
            <div class="venue-stat-icon">▣</div>
            <div>
                <p>Total Venues</p>
                <h2 id="totalVenues"><?= $totalVenues; ?></h2>
            </div>
        </div>

        <div class="venue-stat-card">
            <div class="venue-stat-icon available-icon">✓</div>
            <div>
                <p>Available</p>
                <h2 id="availableVenues"><?= $availableVenues; ?></h2>
            </div>
        </div>

        <div class="venue-stat-card">
            <div class="venue-stat-icon maintenance-icon">⚙</div>
            <div>
                <p>Maintenance</p>
                <h2 id="maintenanceVenues"><?= $maintenanceVenues; ?></h2>
            </div>
        </div>

        <div class="venue-stat-card">
            <div class="venue-stat-icon unavailable-icon">×</div>
            <div>
                <p>Unavailable</p>
                <h2 id="unavailableVenues"><?= $unavailableVenues; ?></h2>
            </div>
        </div>

    </section>

    <!-- Venue List -->
    <section class="content-card venue-section">

        <div class="venue-toolbar">
            <div>
                <h2>School Venues</h2>
                <p>View and manage your school's event locations.</p>
            </div>

            <div class="venue-search">
                <span>⌕</span>
                <input
                    type="search"
                    id="venueSearch"
                    placeholder="Search venues..."
                >
            </div>
        </div>

        <div class="venue-filters">

            <select id="venueStatusFilter">
                <option value="all">All Status</option>
                <option value="available">Available</option>
                <option value="maintenance">Maintenance</option>
                <option value="unavailable">Unavailable</option>
            </select>

        </div>

        <div class="venue-table-wrapper">

            <table class="data-table venue-table">

                <thead>
                    <tr>
                        <th>Venue</th>
                        <th>Location</th>
                        <th>Capacity</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody id="venueTableBody">

                    <?php foreach ($venues as $venue): ?>

                        <?php
                        $venueStatus = $venue['status'];
                        $venueStatusLabel = ucfirst($venueStatus);
                        ?>

                        <tr
                            data-id="<?= (int) $venue['id']; ?>"
                            data-name="<?= htmlspecialchars(
                                strtolower($venue['name']),
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                            data-location="<?= htmlspecialchars(
                                strtolower($venue['location']),
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                            data-status="<?= htmlspecialchars(
                                $venueStatus,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                            data-capacity="<?= (int) $venue['capacity']; ?>"
                        >

                            <td>
                                <div class="venue-name-cell">
                                    <div class="venue-avatar">⌂</div>

                                    <strong>
                                        <?= htmlspecialchars(
                                            $venue['name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>
                                    </strong>
                                </div>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $venue['location'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </td>

                            <td>
                                <strong>
                                    <?= number_format((int) $venue['capacity']); ?>
                                </strong>
                                <small>People</small>
                            </td>

                            <td>
                                <span class="venue-status <?= $venueStatus; ?>">
                                    <?= htmlspecialchars($venueStatusLabel); ?>
                                </span>
                            </td>

                            <td>
                                <div class="venue-actions">

                                    <button
                                        type="button"
                                        onclick="viewVenue(this)"
                                        title="View venue"
                                    >View</button>

                                    <button
                                        type="button"
                                        onclick="editVenue(this)"
                                        title="Edit venue"
                                    >Edit</button>

                                    <form
                                        method="POST"
                                        action="venues.php"
                                        onsubmit="return confirmVenueDelete(this);"
                                    >

                                        <?= csrfTokenField(); ?>

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >

                                        <input
                                            type="hidden"
                                            name="venue_id"
                                            value="<?= (int) $venue['id']; ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="venue-delete-btn"
                                            title="Delete venue"
                                        >Delete</button>

                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

            <div id="venueEmptyState" class="venue-empty"
                 <?= count($venues) > 0 ? 'hidden' : ''; ?>>

                <div>⌂</div>
                <h3>No venues found</h3>
                <p>Try changing your search or filters.</p>

            </div>

        </div>

        <div class="venue-note">
            <strong>Reminder:</strong> Venues marked as Maintenance or Unavailable
            should not be assigned to new events.
        </div>

    </section>

</main>

<!-- Add/Edit Venue Modal -->
<div class="venue-modal-overlay" id="venueModal" hidden>

    <div class="venue-modal">

        <div class="venue-modal-header">
            <div>
                <h2 id="venueModalTitle">Add Venue</h2>
                <p>Provide the details of the school venue.</p>
            </div>

            <button
                type="button"
                onclick="closeVenueModal()"
            >×</button>
        </div>

        <form
            id="venueForm"
            method="POST"
            action="venues.php"
        >

            <?= csrfTokenField(); ?>

            <input type="hidden" name="action" id="venueAction" value="create">

            <input type="hidden" name="venue_id" id="venueId">

            <div class="venue-form-group">

                <label for="venueName">Venue Name *</label>

                <input
                    type="text"
                    id="venueName"
                    name="name"
                    maxlength="150"
                    placeholder="e.g. School Auditorium"
                    required
                >

            </div>

            <div class="venue-form-group">

                <label for="venueLocation">Location *</label>

                <input
                    type="text"
                    id="venueLocation"
                    name="location"
                    maxlength="255"
                    placeholder="e.g. Main Building, Ground Floor"
                    required
                >

            </div>

            <div class="venue-form-group">

                <label for="venueCapacity">Maximum Capacity *</label>

                <input
                    type="number"
                    id="venueCapacity"
                    name="capacity"
                    min="1"
                    step="1"
                    placeholder="e.g. 100"
                    required
                >

            </div>

            <div class="venue-form-group">

                <label for="venueStatus">Venue Status *</label>

                <select
                    id="venueStatus"
                    name="status"
                    required
                >
                    <option value="available">Available</option>
                    <option value="maintenance">Maintenance</option>
                    <option value="unavailable">Unavailable</option>
                </select>

            </div>

            <div class="venue-modal-actions">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="closeVenueModal()"
                >Cancel</button>

                <button
                    type="submit"
                    class="btn btn-primary"
                    id="saveVenueBtn"
                >
                    Save Venue
                </button>

            </div>

        </form>

    </div>

</div>

<!-- View Venue Modal -->
<div class="venue-modal-overlay" id="venueDetailsModal" hidden>

    <div class="venue-modal venue-details-modal">

        <div class="venue-modal-header">
            <div>
                <h2>Venue Details</h2>
                <p>Review the selected venue information.</p>
            </div>

            <button
                type="button"
                onclick="closeVenueDetails()"
            >×</button>
        </div>

        <div id="venueDetailsContent"></div>

        <div class="venue-modal-actions">

            <button
                type="button"
                class="btn btn-secondary"
                onclick="closeVenueDetails()"
            >Close</button>

        </div>

    </div>

</div>

<script>

const venueModal = document.getElementById('venueModal');
const venueForm = document.getElementById('venueForm');
const venueTableBody = document.getElementById('venueTableBody');

function openVenueModal() {

    venueForm.reset();

    document.getElementById('venueId').value = '';
    document.getElementById('venueAction').value = 'create';

    document.getElementById('venueModalTitle').textContent = 'Add Venue';
    document.getElementById('saveVenueBtn').textContent = 'Save Venue';

    document.getElementById('venueStatus').value = 'available';

    venueModal.hidden = false;

    document.getElementById('venueName').focus();
}

function closeVenueModal() {
    venueModal.hidden = true;
}

function editVenue(button) {

    const row = button.closest('tr');

    document.getElementById('venueId').value = row.dataset.id;
    document.getElementById('venueAction').value = 'update';

    document.getElementById('venueName').value =
        row.querySelector('.venue-name-cell strong').textContent.trim();

    document.getElementById('venueLocation').value =
        row.querySelectorAll('td')[1].textContent.trim();

    document.getElementById('venueCapacity').value =
        row.dataset.capacity;

    document.getElementById('venueStatus').value =
        row.dataset.status;

    document.getElementById('venueModalTitle').textContent = 'Edit Venue';
    document.getElementById('saveVenueBtn').textContent = 'Update Venue';

    venueModal.hidden = false;

    document.getElementById('venueName').focus();
}

function confirmVenueDelete(form) {

    const row = form.closest('tr');

    const name = row.querySelector('.venue-name-cell strong')
        .textContent.trim();

    return confirm(
        'Are you sure you want to delete "' + name + '"?'
    );
}

function viewVenue(button) {

    const row = button.closest('tr');

    const name = row.querySelector('.venue-name-cell strong')
        .textContent.trim();

    const details = document.getElementById('venueDetailsContent');

    const fields = [
        ['Venue Name', name],
        ['Location', row.querySelectorAll('td')[1].textContent.trim()],
        ['Capacity', Number(row.dataset.capacity).toLocaleString() + ' people'],
        ['Status', row.dataset.status.charAt(0).toUpperCase() + row.dataset.status.slice(1)]
    ];

    details.replaceChildren();

    fields.forEach(([label, value]) => {

        const item = document.createElement('div');
        item.className = 'venue-detail-item';

        const heading = document.createElement('span');
        heading.textContent = label;

        const content = document.createElement('strong');
        content.textContent = value;

        item.append(heading, content);

        details.appendChild(item);
    });

    document.getElementById('venueDetailsModal').hidden = false;
}

function closeVenueDetails() {
    document.getElementById('venueDetailsModal').hidden = true;
}

function filterVenues() {

    const search = document.getElementById('venueSearch')
        .value.toLowerCase();

    const status = document.getElementById('venueStatusFilter').value;

    const rows = venueTableBody.querySelectorAll('tr');

    let visible = 0;

    rows.forEach(row => {

        const matchesSearch =
            row.dataset.name.includes(search) ||
            row.dataset.location.includes(search);

        const matchesStatus =
            status === 'all' || row.dataset.status === status;

        const shouldShow = matchesSearch && matchesStatus;

        row.style.display = shouldShow ? '' : 'none';

        if (shouldShow) {
            visible++;
        }
    });

    document.getElementById('venueEmptyState').hidden =
        visible > 0;
}

document.getElementById('venueSearch')
    .addEventListener('input', filterVenues);

document.getElementById('venueStatusFilter')
    .addEventListener('change', filterVenues);

document.querySelectorAll('.venue-modal-overlay').forEach(modal => {

    modal.addEventListener('click', function(event) {

        if (event.target === modal) {
            modal.hidden = true;
        }

    });

});

document.addEventListener('keydown', function(event) {

    if (event.key === 'Escape') {
        venueModal.hidden = true;
        document.getElementById('venueDetailsModal').hidden = true;
    }

});

</script>

<?php include '../includes/footer.php'; ?>
