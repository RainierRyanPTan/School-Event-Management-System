
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');

$basePath = '../';
$pageTitle = 'Notifications';
$pageDescription = 'Stay updated with school event activities.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student Council Admin';
$activePage = 'notifications';

$userId = (int) $_SESSION['user']['id'];

// Retrieve notifications belonging to this administrator,
// including shared notifications.
$notifications = $notificationService->getUserNotifications($userId);

// Calculate statistics.
$totalNotifications = count($notifications);

$unreadNotifications = count(array_filter(
    $notifications,
    fn($notification) => (int) $notification['is_read'] === 0
));

$readNotifications = $totalNotifications - $unreadNotifications;

// Retrieve feedback messages.
$notificationError = $_SESSION['notification_error'] ?? '';
$notificationSuccess = $_SESSION['notification_success'] ?? '';

unset(
    $_SESSION['notification_error'],
    $_SESSION['notification_success']
);

// Escape HTML output.
$e = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

// Notification type labels and icons.
$typeLabels = [
    'success' => 'Success',
    'warning' => 'Warning',
    'info' => 'Information',
    'reminder' => 'Reminder',
    'danger' => 'Important'
];

$typeIcons = [
    'success' => '✓',
    'warning' => '⚠',
    'info' => '●',
    'reminder' => '◷',
    'danger' => '!'
];

// Format notification dates.
$formatTime = static function ($date): string {
    if (empty($date)) {
        return 'Unknown date';
    }

    try {
        $notificationDate = new DateTime($date);
        $now = new DateTime();
        $difference = $now->diff($notificationDate);

        if ($difference->y > 0) {
            return $difference->y . ' year(s) ago';
        }

        if ($difference->m > 0) {
            return $difference->m . ' month(s) ago';
        }

        if ($difference->d > 0) {
            return $difference->d === 1
                ? 'Yesterday'
                : $difference->d . ' days ago';
        }

        if ($difference->h > 0) {
            return $difference->h . ' hour(s) ago';
        }

        if ($difference->i > 0) {
            return $difference->i . ' minute(s) ago';
        }

        return 'Just now';

    } catch (Exception $e) {
        return 'Unknown date';
    }
};

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/admin-sidebar.php';

?>

<main class="portal-content">

    <div class="page-heading admin-notification-heading">

        <div>
            <h1>Notifications</h1>
            <p>Stay informed about registrations, events, and system activities.</p>
        </div>

        <div class="admin-notification-heading-actions">

            <form
                action="mark-all-notifications-read.php"
                method="POST"
            >
                <?= csrfTokenField() ?>

                <button
                    type="submit"
                    class="btn btn-secondary"
                    onclick="return confirm('Mark all your personal notifications as read?');"
                >
                    Mark All as Read
                </button>
            </form>

        </div>

    </div>

    <?php if ($notificationSuccess !== ''): ?>
        <div class="alert alert-success">
            <?= $e($notificationSuccess) ?>
        </div>
    <?php endif; ?>

    <?php if ($notificationError !== ''): ?>
        <div class="alert alert-danger">
            <?= $e($notificationError) ?>
        </div>
    <?php endif; ?>

    <!-- Notification Statistics -->
    <section class="admin-notification-stats">

        <div class="admin-notification-stat">
            <div class="admin-notification-stat-icon">▣</div>

            <div>
                <p>Total Notifications</p>
                <h2 id="totalNotifications">
                    <?= $totalNotifications ?>
                </h2>
            </div>
        </div>

        <div class="admin-notification-stat">
            <div class="admin-notification-stat-icon unread-stat-icon">●</div>

            <div>
                <p>Unread</p>
                <h2 id="unreadNotifications">
                    <?= $unreadNotifications ?>
                </h2>
            </div>
        </div>

        <div class="admin-notification-stat">
            <div class="admin-notification-stat-icon read-stat-icon">✓</div>

            <div>
                <p>Read</p>
                <h2 id="readNotifications">
                    <?= $readNotifications ?>
                </h2>
            </div>
        </div>

    </section>

    <!-- Notifications List -->
    <section class="content-card admin-notification-section">

        <div class="admin-notification-toolbar">

            <div>
                <h2>Recent Activity</h2>
                <p>Review and manage your system notifications.</p>
            </div>

            <div class="admin-notification-filters">

                <div class="admin-notification-search">
                    <span>⌕</span>

                    <input
                        type="search"
                        id="notificationSearch"
                        placeholder="Search notifications..."
                    >
                </div>

                <select id="notificationTypeFilter">
                    <option value="all">All Types</option>
                    <option value="success">Success</option>
                    <option value="warning">Warning</option>
                    <option value="info">Information</option>
                    <option value="reminder">Reminder</option>
                    <option value="danger">Important</option>
                </select>

                <select id="notificationReadFilter">
                    <option value="all">All Notifications</option>
                    <option value="unread">Unread</option>
                    <option value="read">Read</option>
                </select>

            </div>

        </div>

        <div id="adminNotificationList" class="admin-notification-list">

            <?php foreach ($notifications as $notification): ?>

                <?php
                $isRead = (int) $notification['is_read'] === 1;
                $isShared = $notification['user_id'] === null;

                $type = $notification['type'] ?? 'info';

                if (!isset($typeLabels[$type])) {
                    $type = 'info';
                }

                $readLabel = $isRead ? 'read' : 'unread';
                ?>

                <article
                    class="admin-notification-item <?= $isRead ? 'is-read' : 'is-unread' ?>"
                    data-id="<?= (int) $notification['id'] ?>"
                    data-title="<?= $e(strtolower($notification['title'])) ?>"
                    data-message="<?= $e(strtolower($notification['message'])) ?>"
                    data-type="<?= $e($type) ?>"
                    data-read="<?= $readLabel ?>"
                >

                    <div class="admin-notification-icon <?= $e($type) ?>">
                        <?= $typeIcons[$type] ?>
                    </div>

                    <div class="admin-notification-content">

                        <div class="admin-notification-title-row">

                            <h3><?= $e($notification['title']) ?></h3>

                            <span class="notification-type-label <?= $e($type) ?>">
                                <?= $e($typeLabels[$type]) ?>
                            </span>

                        </div>

                        <p><?= $e($notification['message']) ?></p>

                        <?php if (!empty($notification['event_title'])): ?>
                            <small>
                                Event: <?= $e($notification['event_title']) ?>
                            </small>
                        <?php endif; ?>

                        <small>
                            <?= $e($formatTime($notification['created_at'])) ?>
                        </small>

                        <?php if ($isShared): ?>
                            <small class="notification-read-label">
                                Shared notification
                            </small>
                        <?php endif; ?>

                    </div>

                    <div class="admin-notification-actions">

                        <?php if (!$isRead): ?>

                            <?php if (!$isShared): ?>

                                <form
                                    action="mark-notification-read.php"
                                    method="POST"
                                >
                                    <?= csrfTokenField() ?>

                                    <input
                                        type="hidden"
                                        name="notification_id"
                                        value="<?= (int) $notification['id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="notification-read-btn"
                                    >
                                        Mark Read
                                    </button>

                                </form>

                            <?php else: ?>

                                <span class="notification-read-label">
                                    Shared
                                </span>

                            <?php endif; ?>

                        <?php else: ?>

                            <span class="notification-read-label">
                                Read
                            </span>

                        <?php endif; ?>

                        <?php if (!$isShared): ?>

                            <form
                                action="delete-notification.php"
                                method="POST"
                            >
                                <?= csrfTokenField() ?>

                                <input
                                    type="hidden"
                                    name="notification_id"
                                    value="<?= (int) $notification['id'] ?>"
                                >

                                <button
                                    type="submit"
                                    class="notification-delete-btn"
                                    onclick="return confirm('Delete this notification?');"
                                    title="Delete notification"
                                >
                                    ×
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

        <div
            id="adminNotificationEmpty"
            class="admin-notification-empty"
            <?= empty($notifications) ? '' : 'hidden' ?>
        >
            <div>▣</div>
            <h3>No notifications found</h3>
            <p>There are no notifications matching your search or filter.</p>
        </div>

        <div class="admin-notification-footer">
            Showing
            <strong id="visibleNotificationCount">
                <?= $totalNotifications ?>
            </strong>
            notifications
        </div>

    </section>

</main>

<script>
const notificationList = document.getElementById(
    'adminNotificationList'
);

function filterAdminNotifications() {

    const search = document
        .getElementById('notificationSearch')
        .value.toLowerCase();

    const selectedType =
        document.getElementById('notificationTypeFilter').value;

    const selectedRead =
        document.getElementById('notificationReadFilter').value;

    const items = notificationList.querySelectorAll(
        '.admin-notification-item'
    );

    let visible = 0;

    items.forEach(item => {

        const matchesSearch =
            item.dataset.title.includes(search) ||
            item.dataset.message.includes(search);

        const matchesType =
            selectedType === 'all' ||
            item.dataset.type === selectedType;

        const matchesRead =
            selectedRead === 'all' ||
            item.dataset.read === selectedRead;

        const shouldShow =
            matchesSearch && matchesType && matchesRead;

        item.style.display = shouldShow ? '' : 'none';

        if (shouldShow) {
            visible++;
        }
    });

    document.getElementById(
        'adminNotificationEmpty'
    ).hidden = visible > 0;

    document.getElementById(
        'visibleNotificationCount'
    ).textContent = visible;
}

document.getElementById('notificationSearch')
    .addEventListener('input', filterAdminNotifications);

document.getElementById('notificationTypeFilter')
    .addEventListener('change', filterAdminNotifications);

document.getElementById('notificationReadFilter')
    .addEventListener('change', filterAdminNotifications);
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
