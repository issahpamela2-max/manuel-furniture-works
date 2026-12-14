<?php
// AI use: approach discussed with AI; implemented and modified by me.
if (!is_logged_in() || !is_admin()) {
    $_SESSION['error'] = 'You do not have permission to access the admin area.';
    redirect(BASE_URL . 'views/login.php');
}

require_once __DIR__ . '/../../controllers/CustomRequestController.php';
require_once __DIR__ . '/../../controllers/ReviewController.php';
require_once __DIR__ . '/../../controllers/EnquiryController.php';

$adminPage = basename($_SERVER['PHP_SELF'] ?? '');
$adminQuery = $_GET ?? [];
$adminName = (string) ($_SESSION['customer_name'] ?? 'Admin');
$adminInitials = strtoupper(implode('', array_map(function ($part) {
    return mb_substr($part, 0, 1);
}, array_slice(preg_split('/\s+/', trim($adminName)) ?: ['A'], 0, 2))));

$requestCounts = (new CustomRequestController())->countByStatus();
$waitingQuotes = (int) ($requestCounts['submitted'] ?? 0) + (int) ($requestCounts['under_review'] ?? 0);
$waitingReviews = (int) ((new ReviewController())->countByStatus()['pending'] ?? 0);
$newEnquiries = (int) ((new EnquiryController())->countByStatus()['new'] ?? 0);

$adminIcons = [
    'dashboard' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="4.5" rx="1.5"/><rect x="13.5" y="11" width="7" height="9.5" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/>',
    'analytics' => '<path d="M4 20h16"/><path d="M7 16v-5"/><path d="M12 16V7"/><path d="M17 16v-8"/>',
    'orders' => '<path d="M6 3.5h12l1 17H5z"/><path d="M9 8h6M9 12h6M9 16h4"/>',
    'customers' => '<circle cx="9" cy="8.5" r="3.5"/><path d="M3 20c.8-3.4 3.2-5.5 6-5.5s5.2 2.1 6 5.5"/><path d="M16 5.5a3 3 0 0 1 0 6M18 14.8c1.5.8 2.6 2.6 3 5.2"/>',
    'custom' => '<path d="M14.5 4.5l5 5L9 20H4v-5z"/><path d="M12.5 6.5l5 5"/>',
    'products' => '<path d="M4 11V8.5A2.5 2.5 0 0 1 6.5 6h11A2.5 2.5 0 0 1 20 8.5V11"/><path d="M3 11.5a1.5 1.5 0 0 1 3 0V14h12v-2.5a1.5 1.5 0 0 1 3 0V17H3z"/><path d="M5 17v2.5M19 17v2.5"/>',
    'add' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 8v8M8 12h8"/>',
    'categories' => '<path d="M4 4h7l9 9-7 7-9-9z"/><circle cx="8.5" cy="8.5" r="1.5"/>',
    'options' => '<path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/>',
    'inventory' => '<path d="M3.5 8L12 4l8.5 4v8L12 20l-8.5-4z"/><path d="M3.5 8L12 12l8.5-4M12 12v8"/>',
    'delivery' => '<path d="M3 6.5h11v9H3z"/><path d="M14 9.5h3.5l3 3v3H14"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
    'store' => '<path d="M4 10l1.5-5h13L20 10"/><path d="M5 10v9.5h14V10"/><path d="M10 19.5v-5h4v5"/>',
    'signout' => '<path d="M14 4.5h4.5v15H14"/><path d="M10 8l-4 4 4 4M6 12h9"/>',
    'reviews' => '<path d="M12 3.8l2.5 5.1 5.6.8-4 3.9 1 5.6-5.1-2.7-5 2.7.9-5.6-4-3.9 5.6-.8z"/>',
    'promo' => '<path d="M3.5 12.5V5a1.5 1.5 0 0 1 1.5-1.5h7.5l8 8-9 9z"/><circle cx="8" cy="8" r="1.5"/><path d="M10 15l5-5"/>',
    'newsletter' => '<rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="M3.5 7l8.5 6 8.5-6"/>',
    'enquiries' => '<path d="M4 5.5h16v10H9l-5 4z"/><path d="M8 9.5h8M8 12.5h5"/>',
    'content' => '<rect x="3.5" y="3.5" width="17" height="17" rx="2"/><path d="M3.5 9h17"/><path d="M8 13h8M8 16.5h5"/>',
    'suppliers' => '<path d="M3 8l9-4.5L21 8v11H3z"/><path d="M7.5 19v-6h9v6"/><path d="M7.5 15.5h9"/>',
];
$adminIcon = function ($name) use ($adminIcons) {
    return '<svg class="hm-admin-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $adminIcons[$name] . '</svg>';
};

$adminMenu = [
    'Overview' => [
        ['Dashboard', 'views/admin/index.php', 'dashboard', ['index.php']],
        ['Analytics', 'views/admin/analytics.php', 'analytics', ['analytics.php']],
    ],
    'Sales' => [
        ['Orders', 'views/admin/orders.php', 'orders', ['orders.php', 'order_view.php']],
        ['Customers', 'views/admin/customers.php', 'customers', ['customers.php']],
        ['Enquiries', 'views/admin/enquiries.php', 'enquiries', ['enquiries.php'], $newEnquiries, 'new, not answered yet'],
        ['Reviews', 'views/admin/reviews.php', 'reviews', ['reviews.php'], $waitingReviews, 'waiting to be checked'],
    ],
    'Marketing' => [
        ['Promo codes', 'views/admin/promotions.php', 'promo', ['promotions.php']],
        ['Newsletter', 'views/admin/subscribers.php', 'newsletter', ['subscribers.php']],
    ],
    'Workshop' => [
        ['Custom requests', 'views/admin/custom_requests.php', 'custom', ['custom_requests.php', 'custom_request.php'], $waitingQuotes, 'waiting for review or a quote'],
    ],
    'Catalogue' => [
        ['Products', 'views/admin/product.php', 'products', ['product.php']],
        ['Add product', 'views/admin/product_form.php', 'add', ['product_form.php']],
        ['Categories', 'views/admin/category.php', 'categories', ['category.php', 'category_form.php']],
        ['Product options', 'views/admin/options.php', 'options', ['options.php']],
        ['Inventory', 'views/admin/inventory.php', 'inventory', ['inventory.php']],
        ['Suppliers', 'views/admin/suppliers.php', 'suppliers', ['suppliers.php']],
    ],
    'Settings' => [
        ['Site content', 'views/admin/site_content.php', 'content', ['site_content.php']],
        ['Delivery areas', 'views/admin/delivery_areas.php', 'delivery', ['delivery_areas.php']],
    ],
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e(($pageTitle ?? 'Dashboard') . ' | ' . HM_SITE_NAME . ' Workshop Manager'); ?></title>
    <meta name="robots" content="noindex">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@500;600;700;800&display=swap" rel="stylesheet">
<?php require __DIR__ . '/head_assets.php'; ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/admin.css?v=20261208-4">
</head>

<body class="hm-admin">
<a class="hm-skip-link" href="#main-content">Skip to main content</a>
<?php require __DIR__ . '/flash.php'; ?>

<div class="hm-admin-frame">
    <aside class="hm-admin-side" id="hm-admin-side" aria-label="Workshop Manager">
        <a class="hm-admin-brand" href="<?php echo BASE_URL; ?>views/admin/index.php">
            <?php require __DIR__ . '/brand_mark.php'; ?>
            <span>
                <?php require __DIR__ . '/brand_name.php'; ?>
                <small>Workshop Manager</small>
            </span>
        </a>

        <nav class="hm-admin-menu">
            <?php foreach ($adminMenu as $menuSection => $menuItems): ?>
                <p class="hm-admin-menu-label"><?php echo e($menuSection); ?></p>
                <ul>
                    <?php foreach ($menuItems as $menuItem): ?>
                        <?php
                        [$menuLabel, $menuHref, $menuIcon, $menuPages] = $menuItem;
                        $menuCount = $menuItem[4] ?? 0;
                        $menuActive = in_array($adminPage, $menuPages, true);
                        if ($adminPage === 'product_form.php' && $menuLabel === 'Add product') {
                            $menuActive = empty($adminQuery['edit_id']);
                        }
                        if ($adminPage === 'product_form.php' && $menuLabel === 'Products') {
                            $menuActive = !empty($adminQuery['edit_id']);
                        }
                        ?>
                        <li>
                            <a class="<?php echo $menuActive ? 'is-active' : ''; ?>" href="<?php echo BASE_URL . $menuHref; ?>" <?php echo $menuActive ? 'aria-current="page"' : ''; ?>>
                                <?php echo $adminIcon($menuIcon); ?>
                                <span><?php echo e($menuLabel); ?></span>
                                <?php if ($menuCount > 0): ?><b class="hm-admin-count" title="<?php echo $menuCount . ' ' . e($menuItem[5] ?? 'waiting'); ?>"><?php echo $menuCount; ?></b><?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
        </nav>

        <a class="hm-admin-side-store" href="<?php echo BASE_URL; ?>index.php" target="_blank" rel="noopener">
            <?php echo $adminIcon('store'); ?><span>Open the shop</span>
        </a>
    </aside>

    <div class="hm-admin-scrim" data-admin-scrim hidden></div>

    <div class="hm-admin-main">
        <header class="hm-admin-top">
            <button class="hm-admin-menu-btn" type="button" aria-label="Open menu" aria-controls="hm-admin-side" aria-expanded="false" data-admin-menu>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <p class="hm-admin-date"><?php echo e(date('l, j F Y')); ?></p>

            <div class="hm-admin-user">
                <span class="hm-admin-avatar" aria-hidden="true"><?php echo e($adminInitials ?: 'A'); ?></span>
                <span class="hm-admin-who">
                    <strong><?php echo e($adminName); ?></strong>
                    <small>Administrator</small>
                </span>
                <?php $signoutClass = 'hm-admin-signout'; $signoutLabel = 'Sign out'; require __DIR__ . '/signout_form.php'; ?>
            </div>
        </header>

        <main class="hm-admin-content" id="main-content" tabindex="-1">
