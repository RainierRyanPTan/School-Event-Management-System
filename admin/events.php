
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');

// Page information.
$basePath = '../';
$pageTitle = 'Manage Events';
$pageDescription = 'Create, view, and manage school events.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student Council Admin';
$activePage = 'events';

// Retrieve database records.
$events = $eventService->getAllEvents();
$categories = $categoryService->getAllCategories();
$venues = $venueService->getAllVenues();
$registrations = $registrationService->getAllRegistrations();

// Retrieve flash messages.
$eventError = $_SESSION['event_error'] ?? '';
$eventSuccess = $_SESSION['event_success'] ?? '';

unset($_SESSION['event_error'], $_SESSION['event_success']);

// Helper for safely displaying text.
$e = function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};

// Count active registrations for each event.
$registrationCounts = [];

foreach ($registrations as $registration) {
    $eventId = (int) ($registration['event_id'] ?? 0);
    $registrationStatus = $registration['status'] ?? '';

    if (
        $eventId > 0 &&
        in_array($registrationStatus, ['pending', 'approved'], true)
    ) {
        $registrationCounts[$eventId] =
            ($registrationCounts[$eventId] ?? 0) + 1;
    }
}

// Calculate statistics.
$totalEvents = count($events);
$upcomingEvents = 0;
$completedEvents = 0;
$cancelledEvents = 0;

$today = date('Y-m-d');

foreach ($events as $event) {
    $status = $event['status'] ?? '';
    $eventDate = $event['event_date'] ?? '';

    if (
        $eventDate >= $today &&
        !in_array($status, ['cancelled', 'completed'], true)
    ) {
        $upcomingEvents++;
    }

    if ($status === 'completed') {
        $completedEvents++;
    }

    if ($status === 'cancelled') {
        $cancelledEvents++;
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/admin-sidebar.php';
?>

<main class="main-content">

    <div class="page-heading admin-events-heading">
        <div>
            <h1>Manage Events</h1>
            <p>Create, organize, and manage school events.</p>
        </div>

        <button type="button" class="btn btn-primary" id="addEventButton">
            <span>+</span> Add New Event
        </button>
    </div>

    <?php if ($eventSuccess !== ''): ?>
        <div class="alert alert-success" role="alert">
            <?= $e($eventSuccess) ?>
        </div>
    <?php endif; ?>

    <?php if ($eventError !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?= $e($eventError) ?>
        </div>
    <?php endif; ?>

    <!-- Event Statistics -->
    <section class="admin-event-statistics">

        <div class="admin-event-stat-card">
            <div class="admin-event-stat-icon total">▦</div>
            <div>
                <p>Total Events</p>
                <h2 id="totalEvents"><?= $totalEvents ?></h2>
            </div>
        </div>

        <div class="admin-event-stat-card">
            <div class="admin-event-stat-icon upcoming">◷</div>
            <div>
                <p>Upcoming Events</p>
                <h2 id="upcomingEvents"><?= $upcomingEvents ?></h2>
            </div>
        </div>

        <div class="admin-event-stat-card">
            <div class="admin-event-stat-icon completed">✓</div>
            <div>
                <p>Completed Events</p>
                <h2 id="completedEvents"><?= $completedEvents ?></h2>
            </div>
        </div>

        <div class="admin-event-stat-card">
            <div class="admin-event-stat-icon cancelled">×</div>
            <div>
                <p>Cancelled Events</p>
                <h2 id="cancelledEvents"><?= $cancelledEvents ?></h2>
            </div>
        </div>

    </section>

    <!-- Events Table -->
    <section class="content-card admin-events-card">

        <div class="content-card-header admin-events-card-header">
            <div>
                <h2>All Events</h2>
                <p>View and manage the events in your institution.</p>
            </div>

            <span class="admin-events-count" id="visibleEventsCount">
                <?= $totalEvents ?> Events
            </span>
        </div>

        <!-- Search and Filters -->
        <div class="admin-event-toolbar">

            <div class="admin-event-search">
                <span>⌕</span>
                <input
                    type="search"
                    id="eventSearch"
                    placeholder="Search event title or venue..."
                    aria-label="Search events"
                >
            </div>

            <select id="eventStatusFilter" aria-label="Filter by status">
                <option value="all">All Statuses</option>
                <option value="draft">Draft</option>
                <option value="open">Open</option>
                <option value="full">Full</option>
                <option value="cancelled">Cancelled</option>
                <option value="completed">Completed</option>
            </select>

            <select id="eventCategoryFilter" aria-label="Filter by category">
                <option value="all">All Categories</option>

                <?php foreach ($categories as $category): ?>
                    <option value="<?= $e($category['name']) ?>">
                        <?= $e($category['name']) ?>
                    </option>
                <?php endforeach; ?>

            </select>

        </div>

        <div class="admin-events-table-wrapper">
            <table class="data-table admin-events-table">

                <thead>
                    <tr>
                        <th>Event Details</th>
                        <th>Date and Time</th>
                        <th>Venue</th>
                        <th>Participants</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody id="adminEventsTableBody">

                    <?php foreach ($events as $event): ?>

                        <?php
                        $eventId = (int) $event['id'];
                        $registered = $registrationCounts[$eventId] ?? 0;
                        $capacity = (int) $event['capacity'];
                        $status = $event['status'] ?? 'draft';
                        $categoryName = $event['category_name'] ?? 'Uncategorized';
                        $venueName = $event['venue_name'] ?? 'No venue assigned';
                        $progress = $capacity > 0
                            ? min(100, ($registered / $capacity) * 100)
                            : 0;
                        ?>

                        <tr
                            data-id="<?= $eventId ?>"
                            data-title="<?= $e($event['title']) ?>"
                            data-category="<?= $e($categoryName) ?>"
                            data-category-id="<?= (int) ($event['category_id'] ?? 0) ?>"
                            data-date="<?= $e($event['event_date']) ?>"
                            data-start="<?= $e(substr($event['start_time'], 0, 5)) ?>"
                            data-end="<?= $e(substr($event['end_time'], 0, 5)) ?>"
                            data-venue="<?= $e($venueName) ?>"
                            data-venue-id="<?= (int) ($event['venue_id'] ?? 0) ?>"
                            data-capacity="<?= $capacity ?>"
                            data-registered="<?= $registered ?>"
                            data-status="<?= $e($status) ?>"
                            data-description="<?= $e($event['description']) ?>"
                        >

                            <td>
                                <div class="admin-event-name">
                                    <strong><?= $e($event['title']) ?></strong>
                                    <span><?= $e($categoryName) ?></span>
                                </div>
                            </td>

                            <td>
                                <div class="admin-event-date">
                                    <strong>
                                        <?= date('M d, Y', strtotime($event['event_date'])) ?>
                                    </strong>
                                    <span>
                                        <?= date('g:i A', strtotime($event['start_time'])) ?>
                                        -
                                        <?= date('g:i A', strtotime($event['end_time'])) ?>
                                    </span>
                                </div>
                            </td>

                            <td>
                                <span class="admin-event-venue">
                                    <?= $e($venueName) ?>
                                </span>
                            </td>

                            <td>
                                <div class="admin-event-participants">
                                    <strong class="participant-count">
                                        <?= $registered ?>
                                    </strong>
                                    <span>/ <?= $capacity ?> slots</span>
                                </div>

                                <div class="admin-event-progress">
                                    <span style="width: <?= $progress ?>%"></span>
                                </div>
                            </td>

                            <td>
                                <span class="admin-event-status status-<?= $e($status) ?>">
                                    <?= $e(ucfirst($status)) ?>
                                </span>
                            </td>

                            <td>
                                <div class="admin-event-actions">

                                    <button
                                        type="button"
                                        class="event-action-button edit-event-button"
                                        title="Edit Event"
                                        aria-label="Edit <?= $e($event['title']) ?>"
                                    >✎</button>

                                    <form
                                        method="POST"
                                        action="delete-event.php"
                                        onsubmit="return confirm('Are you sure you want to delete this event? This action may also affect its registrations.');"
                                    >
                                        <?= csrfTokenField() ?>

                                        <input
                                            type="hidden"
                                            name="event_id"
                                            value="<?= $eventId ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="event-action-button"
                                            title="Delete Event"
                                            aria-label="Delete <?= $e($event['title']) ?>"
                                        >×</button>
                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>
        </div>

        <div class="admin-events-empty" id="adminEventsEmpty" hidden>
            <div>▦</div>
            <h3>No events found</h3>
            <p>Try changing your search or filter options.</p>
        </div>

    </section>

</main>

<!-- Add / Edit Event Modal -->
<div class="admin-event-modal" id="eventModal" hidden>

    <div class="admin-event-modal-backdrop" data-close-modal></div>

    <section
        class="admin-event-modal-content"
        role="dialog"
        aria-modal="true"
        aria-labelledby="eventModalTitle"
    >

        <div class="admin-event-modal-header">
            <div>
                <h2 id="eventModalTitle">Add New Event</h2>
                <p>Enter the details of the school event.</p>
            </div>

            <button
                type="button"
                class="event-modal-close"
                id="closeEventModal"
                aria-label="Close modal"
            >×</button>
        </div>

        <form id="eventForm" method="POST" action="save-event.php">

            <?= csrfTokenField() ?>

            <input type="hidden" name="event_id" id="eventId">

            <div class="admin-event-form-grid">

                <div class="admin-event-form-group full">
                    <label for="eventTitle">Event Title *</label>
                    <input
                        type="text"
                        name="title"
                        id="eventTitle"
                        required
                        maxlength="200"
                        placeholder="Enter event title"
                    >
                </div>

                <div class="admin-event-form-group">
                    <label for="eventCategory">Category</label>
                    <select name="category_id" id="eventCategory">
                        <option value="">No category selected</option>

                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>">
                                <?= $e($category['name']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="admin-event-form-group">
                    <label for="eventStatus">Status *</label>
                    <select name="status" id="eventStatus" required>
                        <option value="draft">Draft</option>
                        <option value="open">Open</option>
                        <option value="full">Full</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>

                <div class="admin-event-form-group">
                    <label for="eventDate">Event Date *</label>
                    <input
                        type="date"
                        name="event_date"
                        id="eventDate"
                        required
                    >
                </div>

                <div class="admin-event-form-group">
                    <label for="eventVenue">Venue</label>
                    <select name="venue_id" id="eventVenue">
                        <option value="">No venue selected</option>

                        <?php foreach ($venues as $venue): ?>
                            <option value="<?= (int) $venue['id'] ?>">
                                <?= $e($venue['name']) ?>
                                (<?= $e(ucfirst($venue['status'])) ?>)
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="admin-event-form-group">
                    <label for="eventStartTime">Start Time *</label>
                    <input
                        type="time"
                        name="start_time"
                        id="eventStartTime"
                        required
                    >
                </div>

                <div class="admin-event-form-group">
                    <label for="eventEndTime">End Time *</label>
                    <input
                        type="time"
                        name="end_time"
                        id="eventEndTime"
                        required
                    >
                </div>

                <div class="admin-event-form-group">
                    <label for="eventCapacity">Maximum Participants *</label>
                    <input
                        type="number"
                        name="capacity"
                        id="eventCapacity"
                        required
                        min="1"
                        max="100000"
                        placeholder="e.g. 100"
                    >
                </div>

                <div class="admin-event-form-group full">
                    <label for="eventDescription">Event Description *</label>
                    <textarea
                        name="description"
                        id="eventDescription"
                        rows="4"
                        required
                        placeholder="Describe the event..."
                    ></textarea>
                </div>

            </div>

            <div class="admin-event-modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    id="cancelEventModal"
                >Cancel</button>

                <button
                    type="submit"
                    class="btn btn-primary"
                    id="saveEventButton"
                >Save Event</button>

            </div>

        </form>

    </section>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const modal = document.getElementById('eventModal');
    const form = document.getElementById('eventForm');
    const tableBody = document.getElementById('adminEventsTableBody');

    const searchInput = document.getElementById('eventSearch');
    const statusFilter = document.getElementById('eventStatusFilter');
    const categoryFilter = document.getElementById('eventCategoryFilter');

    const emptyState = document.getElementById('adminEventsEmpty');
    const visibleCount = document.getElementById('visibleEventsCount');

    const fields = {
        id: document.getElementById('eventId'),
        title: document.getElementById('eventTitle'),
        category: document.getElementById('eventCategory'),
        date: document.getElementById('eventDate'),
        start: document.getElementById('eventStartTime'),
        end: document.getElementById('eventEndTime'),
        venue: document.getElementById('eventVenue'),
        capacity: document.getElementById('eventCapacity'),
        status: document.getElementById('eventStatus'),
        description: document.getElementById('eventDescription')
    };

    function applyFilters() {

        const search = searchInput.value.toLowerCase().trim();
        const status = statusFilter.value;
        const category = categoryFilter.value;

        const rows = Array.from(tableBody.querySelectorAll('tr'));
        let shown = 0;

        rows.forEach(function (row) {

            const matchesSearch =
                row.dataset.title.toLowerCase().includes(search) ||
                row.dataset.venue.toLowerCase().includes(search);

            const matchesStatus =
                status === 'all' || row.dataset.status === status;

            const matchesCategory =
                category === 'all' || row.dataset.category === category;

            const show = matchesSearch && matchesStatus && matchesCategory;

            row.hidden = !show;

            if (show) {
                shown++;
            }

        });

        visibleCount.textContent =
            shown + (shown === 1 ? ' Event' : ' Events');

        emptyState.hidden = shown !== 0;
    }

    function openModal(mode, row = null) {

        form.reset();
        fields.id.value = '';

        if (mode === 'edit' && row) {

            document.getElementById('eventModalTitle').textContent = 'Edit Event';
            document.getElementById('saveEventButton').textContent = 'Save Changes';

            fields.id.value = row.dataset.id;
            fields.title.value = row.dataset.title;
            fields.category.value = row.dataset.categoryId || '';
            fields.date.value = row.dataset.date;
            fields.start.value = row.dataset.start;
            fields.end.value = row.dataset.end;
            fields.venue.value = row.dataset.venueId || '';
            fields.capacity.value = row.dataset.capacity;
            fields.status.value = row.dataset.status;
            fields.description.value = row.dataset.description;

        } else {

            document.getElementById('eventModalTitle').textContent = 'Add New Event';
            document.getElementById('saveEventButton').textContent = 'Save Event';

            fields.status.value = 'draft';

        }

        modal.hidden = false;
        document.body.classList.add('event-modal-open');
        fields.title.focus();
    }

    function closeModal() {

        modal.hidden = true;
        document.body.classList.remove('event-modal-open');
        form.reset();

    }

    document.getElementById('addEventButton').addEventListener('click', function () {
        openModal('add');
    });

    document.getElementById('closeEventModal').addEventListener('click', closeModal);
    document.getElementById('cancelEventModal').addEventListener('click', closeModal);

    modal.addEventListener('click', function (event) {

        if (event.target.hasAttribute('data-close-modal')) {
            closeModal();
        }

    });

    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }

    });

    tableBody.addEventListener('click', function (event) {

        const editButton = event.target.closest('.edit-event-button');
        const row = event.target.closest('tr');

        if (!row) {
            return;
        }

        if (editButton) {
            openModal('edit', row);
        }

    });

    searchInput.addEventListener('input', applyFilters);
    statusFilter.addEventListener('change', applyFilters);
    categoryFilter.addEventListener('change', applyFilters);

    applyFilters();

});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
