
<?php

// ==========================================
// SHARED HEADER COMPONENT
// AUTHENTICATED USER INFORMATION
// ==========================================

require_once __DIR__ . '/../config/session.php';

// ==========================================
// 1. DEFAULT PAGE INFORMATION
// ==========================================

$basePath = $basePath ?? '../';
$pageTitle = $pageTitle ?? 'Dashboard';
$pageDescription = $pageDescription ?? 'Welcome to your dashboard.';

$userName = 'Guest User';
$userRole = 'Guest';
$userId = null;
$userAccountRole = null;

if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {

    $user = $_SESSION['user'];

    $userName = $user['name'] ?? 'User';
    $userId = (int) ($user['id'] ?? 0);
    $userAccountRole = $user['role'] ?? null;

    if ($userAccountRole === 'admin') {
        $userRole = 'Student Council Admin';
    } elseif ($userAccountRole === 'student') {
        $userRole = 'Student';
    }
}

// ==========================================
// 2. GENERATE USER INITIALS
// ==========================================

$userInitials = '';

$nameParts = preg_split('/\s+/', trim($userName));

foreach ($nameParts as $word) {
    if ($word !== '') {
        $userInitials .= strtoupper(substr($word, 0, 1));
    }
}

$userInitials = substr($userInitials, 0, 2);

// ==========================================
// 3. RETRIEVE NOTIFICATIONS
// ==========================================

$headerNotifications = [];
$headerUnreadCount = 0;

if (
    $userId &&
    in_array($userAccountRole, ['student', 'admin'], true) &&
    isset($notificationService)
) {
    try {
        $headerNotifications = $notificationService->getUserNotifications($userId);
        $headerUnreadCount = $notificationService->countUnreadNotifications($userId);

        if (!is_array($headerNotifications)) {
            $headerNotifications = [];
        }

        // Display only the five most recent notifications.
        $headerNotifications = array_slice($headerNotifications, 0, 5);

    } catch (Throwable $e) {
        error_log('Header notification retrieval failed: ' . $e->getMessage());

        $headerNotifications = [];
        $headerUnreadCount = 0;
    }
}

// ==========================================
// 4. NOTIFICATION DISPLAY HELPERS
// ==========================================

$headerFormatDate = function ($date): string {

    if (empty($date)) {
        return 'Date unavailable';
    }

    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return 'Date unavailable';
    }

    return date('M d, Y • h:i A', $timestamp);
};

$headerEscape = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= $headerEscape($pageTitle); ?>
        | School Event Management System
    </title>

    <link rel="stylesheet"
          href="<?= $headerEscape($basePath); ?>assets/css/style.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>

<body class="portal-body">

<div class="portal-layout">

    <!-- TOP NAVIGATION -->
    <header class="topbar">

        <div class="topbar-left">

            <button class="menu-toggle"
                    id="menuToggle"
                    type="button"
                    aria-label="Toggle sidebar">

                <i class="fa-solid fa-bars"></i>

            </button>

            <a href="<?= $headerEscape($basePath); ?>index.php"
               class="topbar-brand">

                <span class="brand-icon">
                    <i class="fa-solid fa-calendar-days"></i>
                </span>

                <span>School Events</span>

            </a>

        </div>

        <div class="topbar-right">

            <!-- NOTIFICATION DROPDOWN -->
            <div class="header-notification-wrapper">

                <button
                    class="notification-button"
                    id="headerNotificationButton"
                    type="button"
                    aria-label="Notifications"
                    aria-expanded="false"
                    aria-controls="headerNotificationDropdown"
                >

                    <i class="fa-regular fa-bell"></i>

                    <?php if ($headerUnreadCount > 0): ?>

                        <span class="notification-indicator"></span>

                        <span class="header-notification-count">
                            <?= $headerUnreadCount > 99 ? '99+' : $headerUnreadCount; ?>
                        </span>

                    <?php endif; ?>

                </button>

                <div
                    class="header-notification-dropdown"
                    id="headerNotificationDropdown"
                    aria-label="Recent notifications"
                    hidden
                >

                    <div class="header-notification-heading">

                        <div>
                            <h3>Notifications</h3>

                            <p>
                                <?= (int) $headerUnreadCount; ?>
                                unread notification<?= $headerUnreadCount === 1 ? '' : 's'; ?>
                            </p>
                        </div>

                        <i class="fa-regular fa-bell"></i>

                    </div>

                    <div class="header-notification-list">

                        <?php if (empty($headerNotifications)): ?>

                            <div class="header-notification-empty">

                                <i class="fa-regular fa-bell-slash"></i>

                                <p>No notifications yet.</p>

                            </div>

                        <?php else: ?>

                            <?php foreach ($headerNotifications as $notification): ?>

                                <?php
                                $isUnread = (int) ($notification['is_read'] ?? 0) === 0;
                                $notificationType = $notification['type'] ?? 'info';
                                ?>

                                <a
                                    href="notifications.php"
                                    class="header-notification-item <?= $isUnread ? 'unread' : ''; ?>"
                                >

                                    <span class="header-notification-icon <?= $headerEscape($notificationType); ?>">

                                        <?php if ($notificationType === 'success'): ?>
                                            <i class="fa-solid fa-circle-check"></i>
                                        <?php elseif ($notificationType === 'warning'): ?>
                                            <i class="fa-solid fa-triangle-exclamation"></i>
                                        <?php elseif ($notificationType === 'danger'): ?>
                                            <i class="fa-solid fa-circle-exclamation"></i>
                                        <?php elseif ($notificationType === 'reminder'): ?>
                                            <i class="fa-solid fa-clock"></i>
                                        <?php else: ?>
                                            <i class="fa-solid fa-circle-info"></i>
                                        <?php endif; ?>

                                    </span>

                                    <span class="header-notification-content">

                                        <strong>
                                            <?= $headerEscape($notification['title'] ?? 'Notification'); ?>
                                        </strong>

                                        <span>
                                            <?= $headerEscape($notification['message'] ?? ''); ?>
                                        </span>

                                        <small>
                                            <?= $headerEscape($headerFormatDate($notification['created_at'] ?? null)); ?>
                                        </small>

                                    </span>

                                    <?php if ($isUnread): ?>
                                        <span class="header-notification-unread-dot"></span>
                                    <?php endif; ?>

                                </a>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                    <a href="notifications.php" class="header-notification-footer">
                        View All Notifications
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                </div>

            </div>

            <!-- USER INFORMATION -->
            <div class="topbar-user">

                <div class="user-avatar">
                    <?= $headerEscape($userInitials); ?>
                </div>

                <div class="user-details">

                    <span class="user-name">
                        <?= $headerEscape($userName); ?>
                    </span>

                    <span class="user-role">
                        <?= $headerEscape($userRole); ?>
                    </span>

                </div>

            </div>

        </div>

    </header>

    <!-- NOTIFICATION DROPDOWN INTERACTION -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {

        const button = document.getElementById('headerNotificationButton');
        const dropdown = document.getElementById('headerNotificationDropdown');

        if (!button || !dropdown) {
            return;
        }

        button.addEventListener('click', function (event) {

            event.stopPropagation();

            const isOpening = dropdown.hidden;

            dropdown.hidden = !isOpening;
            button.setAttribute('aria-expanded', String(isOpening));

        });

        dropdown.addEventListener('click', function (event) {
            event.stopPropagation();
        });

        document.addEventListener('click', function () {

            dropdown.hidden = true;
            button.setAttribute('aria-expanded', 'false');

        });

        document.addEventListener('keydown', function (event) {

            if (event.key === 'Escape') {
                dropdown.hidden = true;
                button.setAttribute('aria-expanded', 'false');
            }

        });

    });
    </script>

    <!-- MAIN PORTAL LAYOUT -->
    <div class="portal-workspace">
