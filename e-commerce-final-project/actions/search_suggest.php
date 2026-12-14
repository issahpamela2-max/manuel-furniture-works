<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

$query = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 60));

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (mb_strlen($query) < 2) {
    echo json_encode(['categories' => [], 'products' => []]);
    exit;
}

$controller = new ProductController();

$categories = [];
foreach ($controller->getAllCategories() as $cat) {
    if (mb_stripos($cat['cat_name'], $query) !== false && count($categories) < 3) {
        $categories[] = ['name' => $cat['cat_name'], 'url' => BASE_URL . 'views/shop.php?cat=' . (int) $cat['cat_id']];
    }
}

$products = [];
foreach (array_slice($controller->getShopProducts(['query' => $query, 'sort' => 'recommendation']), 0, 6) as $p) {
    $photos = hm_product_gallery($p);
    $products[] = [
        'title' => $p['product_title'],
        'url' => BASE_URL . 'views/single_product.php?pro_id=' . (int) $p['product_id'],
        'price' => hm_money($p['product_price']),
        'image' => $photos ? $photos[0]['src'] : '',
        'category' => $p['cat_name'] ?? '',
    ];
}

echo json_encode([
    'categories' => $categories,
    'products' => $products,
    'all' => BASE_URL . 'views/shop.php?user_query=' . rawurlencode($query),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
