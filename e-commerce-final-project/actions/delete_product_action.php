<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'views/admin/product.php');
}

$productId = filter_input(
    INPUT_POST,
    'product_id',
    FILTER_VALIDATE_INT
);

if ($productId === false || $productId === null || $productId < 1) {
    $_SESSION['error'] = 'Invalid product selected.';
    redirect(BASE_URL . 'views/admin/product.php');
}

$controller = new ProductController();

try {
    $deleted = $controller->deleteProduct($productId);

    if ($deleted) {
        $_SESSION['success'] = 'Product deleted successfully.';
    } else {
        $_SESSION['error'] = 'The product could not be deleted.';
    }
} catch (mysqli_sql_exception $exception) {
    $_SESSION['error'] =
        'This product has been ordered, so it is kept for the order records and cannot be deleted. '
        . 'To stop selling it, set its stock to 0 in Inventory (it then shows as out of stock).';
}

redirect(BASE_URL . 'views/admin/product.php');
