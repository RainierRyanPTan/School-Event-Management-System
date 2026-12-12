
<?php
// Admin Sidebar Component

// Load the application configuration and CSRF protection.
require_once __DIR__ . '/../config/bootstrap.php';

$activePage = $activePage ?? 'dashboard';

$adminMenu = [
    [
        'section' => 'OVERVIEW',
        'items' => [
            [
                'label' => 'Dashboard',
                'icon' => 'fa-solid fa-gauge-high',
                'page' => 'dashboard.php',
                'key' => 'dashboard'
            ]
        ]
    ],
    [
        'section' => 'EVENT MANAGEMENT',
        'items' => [
            [
                'label' => 'Manage Events',
                'icon' => 'fa-solid fa-calendar-days',
                'page' => 'events.php',
                'key' => 'events'
            ],
            [
                'label' => 'Participants',
                'icon' => 'fa-solid fa-users',
                'page' => 'participants.php',
                'key' => 'participants'
            ],
            [
                'label' => 'Attendance',
                'icon' => 'fa-solid fa-clipboard-check',
                'page' => 'attendance.php',
                'key' => 'attendance'
            ]
        ]
    ],
    [
        'section' => 'CONFIGURATION',
        'items' => [
            [
                'label' => 'Categories',
                'icon' => 'fa-solid fa-layer-group',
                'page' => 'categories.php',
                'key' => 'categories'
            ],
            [
                'label' => 'Venues',
                'icon' => 'fa-solid fa-location-dot',
                'page' => 'venues.php',
                'key' => 'venues'
            ]
        ]
    ],
    [
        'section' => 'ANALYTICS',
        'items' => [
            [
                'label' => 'Reports',
                'icon' => 'fa-solid fa-chart-column',
                'page' => 'reports.php',
                'key' => 'reports'
            ],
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
            ]
        ]
    ]
];
?>

<aside class="portal-sidebar" id="portalSidebar">

    <div class="sidebar-heading">
        <span class="sidebar-label">ADMINISTRATION</span>
    </div>

    <nav class="sidebar-navigation">

        <?php foreach ($adminMenu as $section): ?>

            <div class="sidebar-section">

                <p class="sidebar-section-title">
                    <?php echo htmlspecialchars($section['section']); ?>
                </p>

                <?php foreach ($section['items'] as $item): ?>

                    <a
                        href="<?php echo $basePath; ?>admin/<?php echo htmlspecialchars($item['page']); ?>"
                        class="sidebar-link <?php echo $activePage === $item['key'] ? 'active' : ''; ?>"
                    >

                        <i class="<?php echo htmlspecialchars($item['icon']); ?>"></i>

                        <span>
                            <?php echo htmlspecialchars($item['label']); ?>
                        </span>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php endforeach; ?>

    </nav>

    <div class="sidebar-bottom">

        <div class="sidebar-help">

            <div class="help-icon">
                <i class="fa-solid fa-shield-halved"></i>
            </div>

            <div>
                <strong>Admin Support</strong>
                <p>Manage school activities.</p>
            </div>

        </div>

        <!-- Secure Logout Form -->
        <form
            action="<?php echo $basePath; ?>auth/logout.php"
            method="POST"
        >

            <?php echo csrfTokenField(); ?>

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
