
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('student');

// Student Notifications Page

$basePath = '../';
$pageTitle = 'Notifications';
$pageDescription = 'Stay updated with your school event activities.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student';
$activePage = 'notifications';

$userId = (int) $_SESSION['user']['id'];

/*
 * Retrieve the student's personal notifications
 * and shared administrator announcements.
 */
$notifications = $notificationService->getUserNotifications($userId);

/*
 * Count notifications.
 */
$totalNotifications = count($notifications);
$unreadNotifications = 0;
$readNotifications = 0;
$personalUnreadNotifications = 0;

foreach ($notifications as $notification) {
    $isRead = (int) $notification['is_read'] === 1;

    if ($isRead) {
        $readNotifications++;
    } else {
        $unreadNotifications++;

        // Shared notifications cannot be individually marked as read.
        if ($notification['user_id'] !== null) {
            $personalUnreadNotifications++;
        }
    }
}

/*
 * Notification category labels.
 */
$notificationCategories = [
    'success' => 'Success Update',
    'warning' => 'Important Update',
    'info' => 'Announcement',
    'reminder' => 'Reminder',
    'danger' => 'Alert'
];

/*
 * Notification icons.
 */
$notificationIcons = [
    'success' => '✓',
    'warning' => '!',
    'info' => 'i',
    'reminder' => '◷',
    'danger' => '×'
];

/*
 * Flash messages.
 */
$notificationSuccess = $_SESSION['notification_success'] ?? '';
$notificationError = $_SESSION['notification_error'] ?? '';

unset(
    $_SESSION['notification_success'],
    $_SESSION['notification_error']
);

include '../includes/header.php';
include '../includes/student-sidebar.php';
?>

<main class="portal-content">

    <div class="page-heading">
        <div>
            <h1>Notifications</h1>
            <p>Stay updated with your school event activities.</p>
        </div>

        <form method="POST" action="mark-all-notifications-read.php">
            <?= csrfTokenField(); ?>

            <button
                type="submit"
                class="btn btn-outline"
                id="markAllReadButton"
                <?= $personalUnreadNotifications === 0 ? 'disabled' : ''; ?>
            >
                Mark All as Read
            </button>
        </form>
    </div>

    <?php if ($notificationSuccess !== ''): ?>
        <div class="notification-alert success" role="status">
            <?= htmlspecialchars($notificationSuccess, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php if ($notificationError !== ''): ?>
        <div class="notification-alert error" role="alert">
            <?= htmlspecialchars($notificationError, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <!-- Notification Statistics -->
    <section class="notification-statistics">

        <div class="notification-stat-card">
            <div class="notification-stat-icon total-icon">◎</div>
            <div>
                <p>Total Notifications</p>
                <h2><?= $totalNotifications; ?></h2>
            </div>
        </div>

        <div class="notification-stat-card">
            <div class="notification-stat-icon unread-icon">●</div>
            <div>
                <p>Unread Notifications</p>
                <h2 id="unreadCount"><?= $unreadNotifications; ?></h2>
            </div>
        </div>

        <div class="notification-stat-card">
            <div class="notification-stat-icon read-icon">✓</div>
            <div>
                <p>Read Notifications</p>
                <h2 id="readCount"><?= $readNotifications; ?></h2>
            </div>
        </div>

    </section>

    <!-- Notification Filters -->
    <section class="notification-panel">

        <div class="notification-panel-header">
            <div>
                <h2>Your Notifications</h2>
                <p>Manage your recent updates and announcements.</p>
            </div>

            <span class="notification-total-label">
                <?= $totalNotifications; ?> Notifications
            </span>
        </div>

        <div class="notification-filters"
             role="group"
             aria-label="Filter notifications">

            <button type="button"
                    class="notification-filter active"
                    data-filter="all">
                All
                <span><?= $totalNotifications; ?></span>
            </button>

            <button type="button"
                    class="notification-filter"
                    data-filter="unread">
                Unread
                <span><?= $unreadNotifications; ?></span>
            </button>

            <button type="button"
                    class="notification-filter"
                    data-filter="read">
                Read
                <span><?= $readNotifications; ?></span>
            </button>

        </div>

        <!-- Notification List -->
        <div class="notification-list" id="notificationList">

            <?php foreach ($notifications as $notification): ?>

                <?php
                $isRead = (int) $notification['is_read'] === 1;
                $isPersonal = $notification['user_id'] !== null;

                $type = $notification['type'] ?? 'info';

                if (!isset($notificationIcons[$type])) {
                    $type = 'info';
                }

                $category = $notificationCategories[$type];

                $createdTimestamp = strtotime($notification['created_at']);

                $notificationDate = $createdTimestamp !== false
                    ? date('F d, Y', $createdTimestamp)
                    : 'Date unavailable';

                $notificationTime = $createdTimestamp !== false
                    ? date('g:i A', $createdTimestamp)
                    : '';

                $eventId = !empty($notification['event_id'])
                    ? (int) $notification['event_id']
                    : 0;
                ?>

                <article
                    class="student-notification <?= $isRead ? 'is-read' : 'is-unread'; ?>"
                    data-read="<?= $isRead ? 'read' : 'unread'; ?>"
                    data-id="<?= (int) $notification['id']; ?>"
                >

                    <div class="notification-type-icon <?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8'); ?>">
                        <?= $notificationIcons[$type]; ?>
                    </div>

                    <div class="notification-content">

                        <div class="notification-title-row">
                            <div>

                                <span class="notification-category">
                                    <?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>
                                </span>

                                <h3>
                                    <?= htmlspecialchars($notification['title'], ENT_QUOTES, 'UTF-8'); ?>
                                </h3>

                            </div>

                            <?php if (!$isRead): ?>
                                <span
                                    class="notification-unread-indicator"
                                    title="Unread notification"
                                ></span>
                            <?php endif; ?>

                        </div>

                        <p class="notification-message">
                            <?= nl2br(htmlspecialchars($notification['message'], ENT_QUOTES, 'UTF-8')); ?>
                        </p>

                        <div class="notification-meta">
                            <span>
                                <?= htmlspecialchars($notificationDate, ENT_QUOTES, 'UTF-8'); ?>
                            </span>

                            <span>
                                <?= htmlspecialchars($notificationTime, ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>

                        <div class="notification-actions">

                            <?php if ($eventId > 0): ?>
                                <a
                                    href="event-details.php?id=<?= $eventId; ?>"
                                    class="notification-view-link"
                                >
                                    View Event
                                </a>
                            <?php endif; ?>

                            <?php if (!$isRead && $isPersonal): ?>

                                <form method="POST"
                                      action="mark-notification-read.php">

                                    <?= csrfTokenField(); ?>

                                    <input
                                        type="hidden"
                                        name="notification_id"
                                        value="<?= (int) $notification['id']; ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="notification-mark-read"
                                    >
                                        Mark as Read
                                    </button>

                                </form>

                            <?php elseif ($isRead): ?>

                                <span class="notification-read-label">
                                    <span>✓</span> Read
                                </span>

                            <?php else: ?>

                                <span class="notification-read-label">
                                    Shared Announcement
                                </span>

                            <?php endif; ?>

                            <?php if ($isPersonal): ?>

                                <form
                                    method="POST"
                                    action="delete-notification.php"
                                    onsubmit="return confirm('Are you sure you want to delete this notification?');"
                                >

                                    <?= csrfTokenField(); ?>

                                    <input
                                        type="hidden"
                                        name="notification_id"
                                        value="<?= (int) $notification['id']; ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="notification-mark-read"
                                    >
                                        Delete
                                    </button>

                                </form>

                            <?php endif; ?>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

        <div class="notification-empty-state"
             id="notificationEmpty"
             <?= $totalNotifications > 0 ? 'hidden' : ''; ?>>

            <div class="notification-empty-icon">◎</div>

            <h3>No notifications found</h3>

            <p>
                There are no notifications in this category right now.
            </p>

        </div>

    </section>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const notificationList = document.getElementById('notificationList');

    const notifications = Array.from(
        document.querySelectorAll('.student-notification')
    );

    const filterButtons = document.querySelectorAll(
        '.notification-filter'
    );

    const emptyState = document.getElementById('notificationEmpty');

    let currentFilter = 'all';

    function applyFilter(filter) {

        currentFilter = filter;

        let visibleCount = 0;

        notifications.forEach(function (item) {

            const status = item.dataset.read;

            const shouldShow =
                filter === 'all' ||
                status === filter;

            item.hidden = !shouldShow;

            if (shouldShow) {
                visibleCount++;
            }

        });

        emptyState.hidden = visibleCount !== 0;
        notificationList.hidden = visibleCount === 0;

        filterButtons.forEach(function (button) {

            button.classList.toggle(
                'active',
                button.dataset.filter === filter
            );

        });

    }

    filterButtons.forEach(function (button) {

        button.addEventListener('click', function () {

            applyFilter(button.dataset.filter);

        });

    });

    applyFilter('all');

});
</script>

<?php include '../includes/footer.php'; ?>
