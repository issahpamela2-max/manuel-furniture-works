<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/core/core.php';
require_once __DIR__ . '/controllers/ProductController.php';

$controller = new ProductController();
$urls = [];
$add = function ($path, $priority, $lastmod = null) use (&$urls) {
    $urls[] = ['loc' => absolute_url(BASE_URL . $path), 'priority' => $priority, 'lastmod' => $lastmod];
};

$add('index.php', '1.0');
$add('views/shop.php', '0.9');
$add('views/custom_request.php', '0.8');
foreach ($controller->getAllCategories() as $category) {
    $add('views/shop.php?cat=' . (int) $category['cat_id'], '0.7');
}
foreach ($controller->getAllProducts() as $product) {
    $add('views/single_product.php?pro_id=' . (int) $product['product_id'], '0.8',
        !empty($product['created_at']) ? date('Y-m-d', strtotime($product['created_at'])) : null);
}
foreach (['about', 'contact', 'faq', 'shipping', 'privacy', 'terms'] as $page) {
    $add('views/pages/' . $page . '.php', '0.4');
}

header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach ($urls as $url) {
    echo '  <url><loc>', htmlspecialchars($url['loc'], ENT_XML1, 'UTF-8'), '</loc>';
    if ($url['lastmod']) {
        echo '<lastmod>', $url['lastmod'], '</lastmod>';
    }
    echo '<priority>', $url['priority'], '</priority></url>', "\n";
}
echo '</urlset>', "\n";
