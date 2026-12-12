
<?php
// Student Sidebar Component

// Load the session, database, CSRF protection, repositories, and services.
require_once __DIR__ . '/../config/bootstrap.php';

$activePage = $activePage ?? 'dashboard';

$studentMenu = [
    [
        'section' => 'MAIN MENU',
        'items' => [
            [
                'label' => 'Dashboard',
                'icon' => 'fa-solid fa-house',
                'page' => 'dashboard.php',
                'key' => 'dashboard'
            ],
            [
                'label' => 'Browse Events',
                'icon' => 'fa-solid fa-calendar-days',
                'page' => 'events.php',
                'key' => 'events'
            ],
            [
                'label' => 'My Registrations',
                'icon' => 'fa-solid fa-clipboard-list',
                'page' => 'my-registrations.php',
                'key' => 'registrations'
            ],
        ]
    ],
    [
        'section' => 'PERSONAL',
        'items' => [
            [
                'label' => 'Notifications',
                'icon' => 'fa-regular fa-bell',
                'page' => 'notifications.php',
                'key' => 'notifications'
            ],
            [
                'label' => 'My Profile',
                'icon' => 'fa-regular fa-user',
                'page' => 'profile.php',
                'key' => 'profile'
            ],
        ]
    ]
];
?>

<aside class="portal-sidebar" id="portalSidebar">

    <div class="sidebar-heading">
        <span class="sidebar-label">STUDENT PORTAL</span>
    </div>

    <nav class="sidebar-navigation">

        <?php foreach ($studentMenu as $section): ?>

            <div class="sidebar-section">

                <p class="sidebar-section-title">
                    <?= htmlspecialchars($section['section']); ?>
                </p>

                <?php foreach ($section['items'] as $item): ?>

                    <a
                        href="<?= $basePath; ?>student/<?= htmlspecialchars($item['page']); ?>"
                        class="sidebar-link <?= $activePage === $item['key'] ? 'active' : ''; ?>"
                    >

                        <i class="<?= htmlspecialchars($item['icon']); ?>"></i>

                        <span>
                            <?= htmlspecialchars($item['label']); ?>
                        </span>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php endforeach; ?>

    </nav>

    <div class="sidebar-bottom">

        <div class="sidebar-help">

            <div class="help-icon">
                <i class="fa-regular fa-circle-question"></i>
            </div>

            <div>
                <strong>Need Help?</strong>
                <p>Contact the Student Council.</p>
            </div>

        </div>

        <!-- Secure Logout Form -->
        <form
            action="<?= $basePath; ?>auth/logout.php"
            method="POST"
        >

            <?= csrfTokenField(); ?>

            <button
                type="submit"
                class="sidebar-link logout-link"
                style="width: 100%; border: none; text-align: left; cursor: pointer;"
            >
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </button>

        </form>

    </div>

</aside>
