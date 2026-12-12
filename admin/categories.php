
<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');

$basePath = '../';
$pageTitle = 'Manage Categories';
$pageDescription = 'Organize and manage school event categories.';
$userName = $_SESSION['user']['name'];
$userRole = 'Student Council Admin';
$activePage = 'categories';

// Category colors are presentation-only because the database
// currently stores category names and descriptions.
$categoryColors = [
    '#3B82F6',
    '#8B5CF6',
    '#E59A28',
    '#16A36A',
    '#DB5360',
    '#0891B2'
];

// Handle category actions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfRequest()) {
        $_SESSION['category_error'] =
            'Your session expired or the security token is invalid. Please try again.';

        header('Location: categories.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {

        $categoryData = [
            'name' => $_POST['name'] ?? '',
            'description' => $_POST['description'] ?? ''
        ];

        if ($action === 'create') {
            $result = $categoryService->createCategory($categoryData);
        } else {
            $categoryId = filter_var(
                $_POST['category_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$categoryId || $categoryId <= 0) {
                $result = [
                    'success' => false,
                    'message' => 'Invalid category selected.'
                ];
            } else {
                $result = $categoryService->updateCategory(
                    $categoryId,
                    $categoryData
                );
            }
        }

    } elseif ($action === 'delete') {

        $categoryId = filter_var(
            $_POST['category_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$categoryId || $categoryId <= 0) {
            $result = [
                'success' => false,
                'message' => 'Invalid category selected.'
            ];
        } else {

            // Prevent deletion while events are assigned.
            $events = $eventService->getAllEvents();

            $assignedEvents = array_filter(
                $events,
                static function ($event) use ($categoryId) {
                    return (int) ($event['category_id'] ?? 0) === $categoryId;
                }
            );

            if (count($assignedEvents) > 0) {
                $result = [
                    'success' => false,
                    'message' => 'This category has assigned events. Reassign those events before deleting it.'
                ];
            } else {
                $result = $categoryService->deleteCategory($categoryId);
            }
        }

    } else {
        $result = [
            'success' => false,
            'message' => 'Invalid category action.'
        ];
    }

    if (!empty($result['success'])) {
        $_SESSION['category_success'] = $result['message'];
    } else {
        $_SESSION['category_error'] = $result['message'];
    }

    header('Location: categories.php');
    exit;
}

// Retrieve messages.
$categoryError = $_SESSION['category_error'] ?? '';
$categorySuccess = $_SESSION['category_success'] ?? '';

unset(
    $_SESSION['category_error'],
    $_SESSION['category_success']
);

// Retrieve categories from database.
$categories = $categoryService->getAllCategories();

// Retrieve events to calculate assigned category counts.
$events = $eventService->getAllEvents();

// Calculate event counts per category.
$eventCounts = [];

foreach ($events as $event) {
    $categoryId = (int) ($event['category_id'] ?? 0);

    if ($categoryId > 0) {
        $eventCounts[$categoryId] =
            ($eventCounts[$categoryId] ?? 0) + 1;
    }
}

// Add presentation data to categories.
foreach ($categories as $index => &$category) {
    $categoryId = (int) $category['id'];

    $category['events'] = $eventCounts[$categoryId] ?? 0;

    $category['color'] = $categoryColors[
        $index % count($categoryColors)
    ];
}
unset($category);

$totalCategories = count($categories);
$totalEvents = array_sum($eventCounts);

include '../includes/header.php';
include '../includes/admin-sidebar.php';
?>

<main class="portal-content">

    <div class="page-heading category-page-heading">
        <div>
            <h1>Manage Categories</h1>
            <p>Create and organize categories for your school events.</p>
        </div>

        <button
            type="button"
            class="btn btn-primary"
            onclick="openCategoryModal()"
        >
            + Add Category
        </button>
    </div>

    <?php if ($categoryError !== ''): ?>
        <div class="auth-error-message" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?= htmlspecialchars($categoryError, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php if ($categorySuccess !== ''): ?>
        <div class="auth-success-message" role="status">
            <i class="fa-solid fa-circle-check"></i>
            <?= htmlspecialchars($categorySuccess, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <section class="category-stats">

        <div class="category-stat-card">
            <div class="category-stat-icon">▦</div>
            <div>
                <p>Total Categories</p>
                <h2 id="totalCategories">
                    <?= $totalCategories; ?>
                </h2>
            </div>
        </div>

        <div class="category-stat-card">
            <div class="category-stat-icon">▣</div>
            <div>
                <p>Events Assigned</p>
                <h2 id="totalCategoryEvents">
                    <?= $totalEvents; ?>
                </h2>
            </div>
        </div>

    </section>

    <section class="content-card category-section">

        <div class="category-toolbar">
            <div>
                <h2>Event Categories</h2>
                <p>Manage the categories available for your school events.</p>
            </div>

            <div class="category-search">
                <span>⌕</span>
                <input
                    type="search"
                    id="categorySearch"
                    placeholder="Search categories..."
                >
            </div>
        </div>

        <div class="category-grid" id="categoryGrid">

            <?php foreach ($categories as $category): ?>

                <article
                    class="category-card"
                    data-id="<?= (int) $category['id']; ?>"
                    data-name="<?= htmlspecialchars(
                        strtolower($category['name']),
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                    data-description="<?= htmlspecialchars(
                        strtolower($category['description'] ?? ''),
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                    data-events="<?= (int) $category['events']; ?>"
                >

                    <div class="category-card-top">

                        <span
                            class="category-color-indicator"
                            style="background: <?= htmlspecialchars(
                                $category['color'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                        ></span>

                        <div class="category-card-actions">

                            <button
                                type="button"
                                onclick="editCategory(this)"
                                title="Edit category"
                            >✎</button>

                            <form
                                method="POST"
                                action="categories.php"
                                class="category-delete-form"
                                onsubmit="return confirmCategoryDelete(this);"
                            >
                                <?= csrfTokenField(); ?>

                                <input
                                    type="hidden"
                                    name="action"
                                    value="delete"
                                >

                                <input
                                    type="hidden"
                                    name="category_id"
                                    value="<?= (int) $category['id']; ?>"
                                >

                                <button
                                    type="submit"
                                    class="category-delete-btn"
                                    title="Delete category"
                                >×</button>
                            </form>

                        </div>
                    </div>

                    <h3 class="category-name">
                        <?= htmlspecialchars(
                            $category['name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>
                    </h3>

                    <p class="category-description">
                        <?= htmlspecialchars(
                            $category['description'] ?: 'No description provided.',
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>
                    </p>

                    <div class="category-card-footer">

                        <span class="category-event-count">
                            <strong><?= (int) $category['events']; ?></strong>
                            <?= $category['events'] === 1 ? 'Event' : 'Events'; ?>
                        </span>

                        <button
                            type="button"
                            class="category-edit-link"
                            onclick="editCategory(this)"
                        >Edit category</button>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

        <div id="categoryEmptyState" class="category-empty"
             <?= count($categories) > 0 ? 'hidden' : ''; ?>>

            <div>▦</div>
            <h3>No categories found</h3>
            <p>Try another search or create a new category.</p>

        </div>

    </section>

</main>

<!-- Add/Edit Category Modal -->
<div class="category-modal-overlay" id="categoryModal" hidden>

    <div class="category-modal">

        <div class="category-modal-header">
            <div>
                <h2 id="categoryModalTitle">Add Category</h2>
                <p>Enter the details for this event category.</p>
            </div>

            <button
                type="button"
                onclick="closeCategoryModal()"
            >×</button>
        </div>

        <form
            id="categoryForm"
            method="POST"
            action="categories.php"
        >

            <?= csrfTokenField(); ?>

            <input type="hidden" name="action" id="categoryAction"
                   value="create">

            <input type="hidden" name="category_id" id="categoryId">

            <div class="category-form-group">
                <label for="categoryName">Category Name *</label>

                <input
                    type="text"
                    id="categoryName"
                    name="name"
                    maxlength="100"
                    placeholder="e.g. Seminars"
                    required
                >
            </div>

            <div class="category-form-group">
                <label for="categoryDescription">Description</label>

                <textarea
                    id="categoryDescription"
                    name="description"
                    rows="3"
                    maxlength="1000"
                    placeholder="Describe this category..."
                ></textarea>
            </div>

            <div class="category-form-group">
                <label for="categoryColor">Category Color</label>

                <input
                    type="color"
                    id="categoryColor"
                    value="#C62828"
                >

                <small>
                    Color is for display only and is not saved in the database.
                </small>
            </div>

            <div class="category-modal-actions">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="closeCategoryModal()"
                >Cancel</button>

                <button
                    type="submit"
                    class="btn btn-primary"
                    id="saveCategoryBtn"
                >
                    Save Category
                </button>

            </div>

        </form>

    </div>

</div>

<script>

const categoryModal = document.getElementById('categoryModal');
const categoryForm = document.getElementById('categoryForm');

function openCategoryModal() {

    categoryForm.reset();

    document.getElementById('categoryId').value = '';
    document.getElementById('categoryAction').value = 'create';

    document.getElementById('categoryModalTitle').textContent =
        'Add Category';

    document.getElementById('saveCategoryBtn').textContent =
        'Save Category';

    document.getElementById('categoryColor').value = '#C62828';

    categoryModal.hidden = false;

    document.getElementById('categoryName').focus();
}

function closeCategoryModal() {
    categoryModal.hidden = true;
}

function editCategory(button) {

    const card = button.closest('.category-card');

    document.getElementById('categoryId').value =
        card.dataset.id;

    document.getElementById('categoryAction').value =
        'update';

    document.getElementById('categoryName').value =
        card.querySelector('.category-name').textContent.trim();

    const description =
        card.querySelector('.category-description').textContent.trim();

    document.getElementById('categoryDescription').value =
        description === 'No description provided.' ? '' : description;

    document.getElementById('categoryColor').value =
        rgbToHex(
            card.querySelector('.category-color-indicator').style.backgroundColor
        );

    document.getElementById('categoryModalTitle').textContent =
        'Edit Category';

    document.getElementById('saveCategoryBtn').textContent =
        'Update Category';

    categoryModal.hidden = false;

    document.getElementById('categoryName').focus();
}

function rgbToHex(color) {

    if (color.startsWith('#')) {
        return color;
    }

    const values = color.match(/\d+/g);

    if (!values || values.length < 3) {
        return '#C62828';
    }

    return '#' + values.slice(0, 3).map(value => {
        return Number(value).toString(16).padStart(2, '0');
    }).join('');
}

function confirmCategoryDelete(form) {

    const card = form.closest('.category-card');

    const name = card.querySelector('.category-name')
        .textContent.trim();

    const eventCount = Number(card.dataset.events || 0);

    if (eventCount > 0) {
        alert(
            'This category has assigned events. Reassign those events before deleting this category.'
        );

        return false;
    }

    return confirm(
        'Are you sure you want to delete "' + name + '"?'
    );
}

function filterCategories() {

    const search = document.getElementById('categorySearch')
        .value.toLowerCase();

    const cards = document.querySelectorAll('.category-card');

    let visible = 0;

    cards.forEach(card => {

        const matches =
            card.dataset.name.includes(search) ||
            card.dataset.description.includes(search);

        card.style.display = matches ? '' : 'none';

        if (matches) visible++;
    });

    document.getElementById('categoryEmptyState').hidden =
        visible > 0;
}

document.getElementById('categorySearch')
    .addEventListener('input', filterCategories);

categoryModal.addEventListener('click', function(event) {

    if (event.target === categoryModal) {
        closeCategoryModal();
    }

});

document.addEventListener('keydown', function(event) {

    if (event.key === 'Escape' && !categoryModal.hidden) {
        closeCategoryModal();
    }

});

</script>

<?php include '../includes/footer.php'; ?>
