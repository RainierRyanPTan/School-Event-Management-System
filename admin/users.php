
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');

// Admin User Management Page

$basePath = '../';
$pageTitle = 'User Management';
$pageDescription = 'Manage student and administrator accounts.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student Council Admin';
$activePage = 'users';

$actingAdminId = (int) $_SESSION['user']['id'];

/*
 * Retrieve users from the database.
 */
$users = $userService->getAllUsers();

/*
 * Helper: safely display user information.
 */
function userPageEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/*
 * Helper: combine first, middle, and last names.
 */
function userPageFullName(array $user): string
{
    $parts = array_filter([
        $user['first_name'] ?? '',
        $user['middle_name'] ?? '',
        $user['last_name'] ?? ''
    ], function ($part) {
        return trim((string) $part) !== '';
    });

    return implode(' ', $parts) ?: 'Unnamed User';
}

/*
 * Search and filter values.
 */
$search = isset($_GET['search']) && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';

$roleFilter = isset($_GET['role']) && is_string($_GET['role'])
    ? strtolower(trim($_GET['role']))
    : 'all';

$statusFilter = isset($_GET['status']) && is_string($_GET['status'])
    ? strtolower(trim($_GET['status']))
    : 'all';

if (!in_array($roleFilter, ['all', 'student', 'admin'], true)) {
    $roleFilter = 'all';
}

if (!in_array($statusFilter, ['all', 'active', 'inactive'], true)) {
    $statusFilter = 'all';
}

/*
 * Calculate account statistics.
 */
$totalUsers = count($users);
$studentCount = 0;
$adminCount = 0;
$activeCount = 0;
$inactiveCount = 0;

foreach ($users as $user) {
    if (($user['role'] ?? '') === 'student') {
        $studentCount++;
    } elseif (($user['role'] ?? '') === 'admin') {
        $adminCount++;
    }

    if (($user['status'] ?? '') === 'active') {
        $activeCount++;
    } elseif (($user['status'] ?? '') === 'inactive') {
        $inactiveCount++;
    }
}

/*
 * Filter users.
 */
$filteredUsers = array_filter(
    $users,
    function ($user) use ($search, $roleFilter, $statusFilter) {

        $fullName = userPageFullName($user);

        $matchesSearch =
            $search === '' ||
            stripos($fullName, $search) !== false ||
            stripos($user['username'] ?? '', $search) !== false ||
            stripos($user['email'] ?? '', $search) !== false;

        $matchesRole =
            $roleFilter === 'all' ||
            ($user['role'] ?? '') === $roleFilter;

        $matchesStatus =
            $statusFilter === 'all' ||
            ($user['status'] ?? '') === $statusFilter;

        return $matchesSearch && $matchesRole && $matchesStatus;
    }
);

/*
 * Flash messages.
 */
$successMessage = $_SESSION['user_management_success'] ?? '';
$errorMessage = $_SESSION['user_management_error'] ?? '';

unset(
    $_SESSION['user_management_success'],
    $_SESSION['user_management_error']
);

include '../includes/header.php';
include '../includes/admin-sidebar.php';
?>

<main class="main-content">

    <!-- Page Heading -->
    <div class="page-heading admin-users-heading">
        <div>
            <span class="admin-eyebrow">ADMINISTRATION</span>
            <h1>User Management</h1>
            <p>View and manage student and administrator accounts.</p>
        </div>
    </div>

    <!-- Flash Messages -->
    <?php if ($successMessage !== ''): ?>
        <div class="admin-user-alert success" role="status">
            <i class="fa-solid fa-circle-check"></i>
            <?= userPageEscape($successMessage); ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
        <div class="admin-user-alert error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?= userPageEscape($errorMessage); ?>
        </div>
    <?php endif; ?>

    <!-- User Statistics -->
    <section class="admin-user-statistics">

        <div class="admin-user-stat-card">
            <div class="admin-user-stat-icon blue">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <p>Total Users</p>
                <h2><?= $totalUsers; ?></h2>
            </div>
        </div>

        <div class="admin-user-stat-card">
            <div class="admin-user-stat-icon green">
                <i class="fa-solid fa-user-graduate"></i>
            </div>
            <div>
                <p>Students</p>
                <h2><?= $studentCount; ?></h2>
            </div>
        </div>

        <div class="admin-user-stat-card">
            <div class="admin-user-stat-icon purple">
                <i class="fa-solid fa-user-shield"></i>
            </div>
            <div>
                <p>Administrators</p>
                <h2><?= $adminCount; ?></h2>
            </div>
        </div>

        <div class="admin-user-stat-card">
            <div class="admin-user-stat-icon orange">
                <i class="fa-solid fa-user-check"></i>
            </div>
            <div>
                <p>Active Accounts</p>
                <h2><?= $activeCount; ?></h2>
            </div>
        </div>

        <div class="admin-user-stat-card">
            <div class="admin-user-stat-icon red">
                <i class="fa-solid fa-user-slash"></i>
            </div>
            <div>
                <p>Inactive Accounts</p>
                <h2><?= $inactiveCount; ?></h2>
            </div>
        </div>

    </section>

    <!-- User Management Table -->
    <section class="content-card admin-users-card">

        <div class="admin-users-card-header">
            <div>
                <h2>Registered Accounts</h2>
                <p>Manage account access and review registered users.</p>
            </div>

            <span class="admin-users-total">
                <?= $totalUsers; ?> Accounts
            </span>
        </div>

        <!-- Search and Filters -->
        <form method="GET"
              action="users.php"
              class="admin-users-toolbar">

            <div class="admin-users-search">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="search"
                    name="search"
                    placeholder="Search name, username, or email..."
                    value="<?= userPageEscape($search); ?>"
                >
            </div>

            <select name="role">
                <option value="all" <?= $roleFilter === 'all' ? 'selected' : ''; ?>>
                    All Roles
                </option>
                <option value="student" <?= $roleFilter === 'student' ? 'selected' : ''; ?>>
                    Students
                </option>
                <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : ''; ?>>
                    Administrators
                </option>
            </select>

            <select name="status">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : ''; ?>>
                    All Statuses
                </option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : ''; ?>>
                    Active
                </option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : ''; ?>>
                    Inactive
                </option>
            </select>

            <button type="submit" class="btn btn-primary">
                Apply Filters
            </button>

            <a href="users.php" class="btn btn-secondary">
                Reset
            </a>

        </form>

        <?php if (empty($filteredUsers)): ?>

            <div class="admin-users-empty">
                <i class="fa-solid fa-users-slash"></i>
                <h3>No Accounts Found</h3>
                <p>No accounts match your search or selected filters.</p>
                <a href="users.php" class="btn btn-secondary">
                    Clear Filters
                </a>
            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="data-table admin-users-table">

                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Account Status</th>
                            <th>Date Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($filteredUsers as $user): ?>

                            <?php
                            $userId = (int) $user['id'];
                            $role = strtolower($user['role'] ?? 'student');
                            $status = strtolower($user['status'] ?? 'inactive');
                            $isCurrentAdmin = $userId === $actingAdminId;

                            $fullName = userPageFullName($user);

                            $initials = '';
                            foreach (preg_split('/\s+/', trim($fullName)) as $namePart) {
                                if ($namePart !== '') {
                                    $initials .= strtoupper(substr($namePart, 0, 1));
                                }
                            }
                            $initials = substr($initials ?: 'U', 0, 2);

                            $registeredDate = !empty($user['created_at'])
                                ? date('M d, Y', strtotime($user['created_at']))
                                : 'Not available';
                            ?>

                            <tr>

                                <td>
                                    <div class="admin-user-identity">
                                        <div class="admin-user-avatar">
                                            <?= userPageEscape($initials); ?>
                                        </div>

                                        <div>
                                            <strong>
                                                <?= userPageEscape($fullName); ?>
                                            </strong>

                                            <?php if ($isCurrentAdmin): ?>
                                                <small>You</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <?= userPageEscape($user['username'] ?? '—'); ?>
                                </td>

                                <td>
                                    <?= userPageEscape($user['email'] ?? '—'); ?>
                                </td>

                                <td>
                                    <span class="admin-user-role <?= userPageEscape($role); ?>">
                                        <?= userPageEscape(ucfirst($role)); ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="admin-user-status <?= userPageEscape($status); ?>">
                                        <?= userPageEscape(ucfirst($status)); ?>
                                    </span>
                                </td>

                                <td>
                                    <?= userPageEscape($registeredDate); ?>
                                </td>

                                <td>
                                    <div class="admin-user-actions">

                                        <?php if (!$isCurrentAdmin): ?>

                                            <form
                                                method="POST"
                                                action="update-user-status.php"
                                                onsubmit="return confirm('Are you sure you want to <?= $status === 'active' ? 'deactivate' : 'activate'; ?> this account?');"
                                            >

                                                <?= csrfTokenField(); ?>

                                                <input
                                                    type="hidden"
                                                    name="user_id"
                                                    value="<?= $userId; ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="status"
                                                    value="<?= $status === 'active' ? 'inactive' : 'active'; ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-secondary admin-user-action-button"
                                                >
                                                    <?= $status === 'active' ? 'Deactivate' : 'Activate'; ?>
                                                </button>

                                            </form>

                                            <form
                                                method="POST"
                                                action="delete-user.php"
                                                onsubmit="return confirm('Are you sure you want to permanently delete this account? This action cannot be undone.');"
                                            >

                                                <?= csrfTokenField(); ?>

                                                <input
                                                    type="hidden"
                                                    name="user_id"
                                                    value="<?= $userId; ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-danger admin-user-action-button"
                                                >
                                                    Delete
                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <span class="admin-user-self-label">
                                                Current Account
                                            </span>

                                        <?php endif; ?>

                                    </div>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <div class="admin-users-result-count">
                Showing <?= count($filteredUsers); ?>
                of <?= $totalUsers; ?> accounts.
            </div>

        <?php endif; ?>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
