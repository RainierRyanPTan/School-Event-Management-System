
<?php

/**
 * CATEGORY SERVICE
 * Business Logic Layer
 *
 * Handles event category validation and management.
 */

require_once __DIR__ . '/../repositories/CategoryRepository.php';

class CategoryService
{
    private CategoryRepository $categoryRepository;

    public function __construct(CategoryRepository $categoryRepository)
    {
        $this->categoryRepository = $categoryRepository;
    }

    /**
     * Retrieve all categories.
     */
    public function getAllCategories(): array
    {
        return $this->categoryRepository->getAll();
    }

    /**
     * Retrieve one category.
     */
    public function getCategory(int $categoryId): array|false
    {
        if ($categoryId <= 0) {
            return false;
        }

        return $this->categoryRepository->findById($categoryId);
    }

    /**
     * Create a category.
     */
    public function createCategory(array $data): array
    {
        $name = trim($data['name'] ?? '');
        $description = trim($data['description'] ?? '');

        if ($name === '') {
            return [
                'success' => false,
                'message' => 'Category name is required.'
            ];
        }

        if (mb_strlen($name) > 100) {
            return [
                'success' => false,
                'message' => 'Category name must not exceed 100 characters.'
            ];
        }

        if (mb_strlen($description) > 1000) {
            return [
                'success' => false,
                'message' => 'Category description must not exceed 1,000 characters.'
            ];
        }

        try {
            $categoryId = $this->categoryRepository->create([
                'name' => $name,
                'description' => $description
            ]);

            return [
                'success' => true,
                'message' => 'Category created successfully.',
                'category_id' => $categoryId
            ];

        } catch (PDOException $e) {
            error_log('Category creation error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to create category. It may already exist.'
            ];
        }
    }

    /**
     * Update an existing category.
     */
    public function updateCategory(int $categoryId, array $data): array
    {
        if ($categoryId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid category.'
            ];
        }

        if (!$this->categoryRepository->findById($categoryId)) {
            return [
                'success' => false,
                'message' => 'Category not found.'
            ];
        }

        $name = trim($data['name'] ?? '');
        $description = trim($data['description'] ?? '');

        if ($name === '') {
            return [
                'success' => false,
                'message' => 'Category name is required.'
            ];
        }

        if (mb_strlen($name) > 100) {
            return [
                'success' => false,
                'message' => 'Category name must not exceed 100 characters.'
            ];
        }

        if (mb_strlen($description) > 1000) {
            return [
                'success' => false,
                'message' => 'Category description must not exceed 1,000 characters.'
            ];
        }

        try {
            $updated = $this->categoryRepository->update(
                $categoryId,
                [
                    'name' => $name,
                    'description' => $description
                ]
            );

            return [
                'success' => (bool) $updated,
                'message' => $updated
                    ? 'Category updated successfully.'
                    : 'No category changes were saved.'
            ];

        } catch (PDOException $e) {
            error_log('Category update error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to update category. The name may already exist.'
            ];
        }
    }

    /**
     * Delete a category.
     */
    public function deleteCategory(int $categoryId): array
    {
        if ($categoryId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid category.'
            ];
        }

        if (!$this->categoryRepository->findById($categoryId)) {
            return [
                'success' => false,
                'message' => 'Category not found.'
            ];
        }

        try {
            $deleted = $this->categoryRepository->delete($categoryId);

            return [
                'success' => (bool) $deleted,
                'message' => $deleted
                    ? 'Category deleted successfully.'
                    : 'Unable to delete category.'
            ];

        } catch (PDOException $e) {
            error_log('Category deletion error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to delete category.'
            ];
        }
    }
}
