<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'views/admin/category.php');
}

$categoryId = $_POST['cat_id'] ?? '';
$name = trim(strip_tags($_POST['cat_name'] ?? ''));
$parentIdInput = $_POST['parent_category_id'] ?? '';

if (
    !filter_var($categoryId, FILTER_VALIDATE_INT) ||
    (int) $categoryId <= 0
) {
    $_SESSION['error'] = 'Invalid category ID.';
    redirect(BASE_URL . 'views/admin/category.php');
}

$categoryId = (int) $categoryId;

$formUrl = BASE_URL . 'views/admin/category_form.php?edit_id=' . $categoryId;

if ($name === '') {
    $_SESSION['error'] = 'Category name is required.';
    redirect($formUrl);
}

$controller = new ProductController();

$existingCategory = $controller->getCategoryById($categoryId);

if ($existingCategory === false) {
    $_SESSION['error'] = 'Category not found.';
    redirect(BASE_URL . 'views/admin/category.php');
}

$parentId = null;

if ($parentIdInput !== '') {

    if (
        !filter_var($parentIdInput, FILTER_VALIDATE_INT) ||
        (int) $parentIdInput <= 0
    ) {
        $_SESSION['error'] = 'Invalid parent category.';
        redirect($formUrl);
    }

    $parentId = (int) $parentIdInput;

    if ($parentId === $categoryId) {
        $_SESSION['error'] = 'A category cannot be its own parent.';
        redirect($formUrl);
    }

    $mainCategories = $controller->getMainCategories();
    $validParent = false;

    foreach ($mainCategories as $mainCategory) {
        if ((int) $mainCategory['cat_id'] === $parentId) {
            $validParent = true;
            break;
        }
    }

    if (!$validParent) {
        $_SESSION['error'] = 'The selected parent category is invalid.';
        redirect($formUrl);
    }
}

$result = $controller->updateCategory(
    $categoryId,
    $name,
    $parentId
);

if ($result) {
    $displayError = $controller->saveCategoryDisplayFromPost($categoryId, $_POST, $_FILES);
    if ($displayError !== '') {
        $_SESSION['error'] = $displayError;
        redirect($formUrl);
    }
    $_SESSION['success'] = 'Category updated.';
} else {
    $_SESSION['error'] = 'Failed to update category.';
}

redirect(BASE_URL . 'views/admin/category.php');
