<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/ReviewController.php';
require_once __DIR__ . '/../controllers/StockController.php';

$controller = new ProductController();
$stock = new StockController();

$ids = array_slice(array_values(array_unique(array_filter(array_map('intval', explode(',', (string) ($_GET['ids'] ?? '')))))), 0, 3);

$items = [];
foreach ($ids as $id) {
    $product = $controller->getProductById($id);
    if (!$product) {
        continue;
    }
    $options = $controller->getProductSizes($id);
    $prices = $options ? array_map('floatval', array_column($options, 'price')) : [(float) $product['product_price']];
    $inStock = $options ? array_sum($stock->getSizeStock($id)) > 0 : $stock->getAvailable($id, 0) > 0;
    $photos = hm_product_gallery($product);
    $items[] = [
        'product' => $product,
        'photo' => $photos[0]['src'] ?? '',
        'price' => count(array_unique($prices)) > 1 ? 'From ' . hm_money(min($prices)) . ' to ' . hm_money(max($prices)) : hm_money($prices[0]),
        'options' => $options ? implode(', ', array_map(function ($o) { return hm_size_label($o['size_name']); }, $options)) : 'One version',
        'stock' => $inStock ? hm_availability_label($product['availability'] ?? 'in_stock') : 'Out of stock',
    ];
}
$ratings = (new ReviewController())->getSummaries(array_column(array_column($items, 'product'), 'product_id'));

$rows = [
    'Price' => function ($i) { return e($i['price']); },
    'Made by' => function ($i) { return e(hm_origin_label($i['product']['origin'] ?? 'manufactured')); },
    'Category' => function ($i) { return e($i['product']['cat_name'] ?? '—'); },
    'Dimensions' => function ($i) { return e(hm_dimensions($i['product']) ?: '—'); },
    'Material' => function ($i) { return e($i['product']['material'] ?: '—'); },
    'Finish' => function ($i) { return e($i['product']['finish'] ?: '—'); },
    'Options' => function ($i) { return e($i['options']); },
    'Availability' => function ($i) { return e($i['stock']); },
    'Lead time' => function ($i) { return e($i['product']['lead_time'] ?: '—'); },
    'Custom version' => function ($i) { return !empty($i['product']['is_customisable']) ? 'Can be made to your size or finish' : '—'; },
    'Rating' => function ($i) use ($ratings) {
        $r = $ratings[(int) $i['product']['product_id']] ?? null;
        return $r ? hm_stars($r['avg']) . ' ' . number_format($r['avg'], 1) . ' (' . (int) $r['count'] . ')' : 'No reviews yet';
    },
];

$pageTitle = 'Compare pieces';
require_once __DIR__ . '/layout/header.php';
?>

<main class="lx-shell cp-page" id="main-content"
      data-compare-page data-compare-items="<?php echo e(json_encode(array_map(function ($i) {
          return ['id' => (string) $i['product']['product_id'], 'title' => $i['product']['product_title']];
      }, $items))); ?>">
    <nav class="sh-crumbs" aria-label="Breadcrumb">
        <a href="<?php echo BASE_URL; ?>index.php">Home</a><span aria-hidden="true">/</span>
        <a href="<?php echo BASE_URL; ?>views/shop.php">Shop</a><span aria-hidden="true">/</span>
        <span aria-current="page">Compare</span>
    </nav>
    <h1>Compare pieces</h1>

    <?php if (count($items) < 2): ?>
        <div class="cp-empty">
            <p>Choose two or three pieces to compare. Press <strong>Compare</strong> on any product, then come back here.</p>
            <a class="lx-btn lx-btn--primary" href="<?php echo BASE_URL; ?>views/shop.php">Browse the shop</a>
        </div>
    <?php else: ?>
        <div class="cp-scroll">
            <table class="cp-table">
                <caption class="visually-hidden">Comparison of <?php echo count($items); ?> pieces</caption>
                <thead>
                    <tr>
                        <td></td>
                        <?php foreach ($items as $i): ?>
                            <?php $url = BASE_URL . 'views/single_product.php?pro_id=' . (int) $i['product']['product_id']; ?>
                            <th scope="col">
                                <a class="cp-pic" href="<?php echo $url; ?>"><?php if ($i['photo']): ?><img src="<?php echo e($i['photo']); ?>" alt=""><?php endif; ?></a>
                                <a class="cp-name" href="<?php echo $url; ?>"><?php echo e($i['product']['product_title']); ?></a>
                                <span class="cp-actions">
                                    <a class="pc-btn" href="<?php echo $url; ?>">View details</a>
                                    <a class="cp-remove" href="?ids=<?php echo e(implode(',', array_diff($ids, [(int) $i['product']['product_id']]))); ?>">Remove</a>
                                </span>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $label => $cell): ?>
                        <tr>
                            <th scope="row"><?php echo e($label); ?></th>
                            <?php foreach ($items as $i): ?><td><?php echo $cell($i); ?></td><?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
