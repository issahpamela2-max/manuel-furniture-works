<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../../controllers/CartController.php';
require_once __DIR__ . '/../../controllers/ProductController.php';
require_once __DIR__ . '/../../controllers/WishlistController.php';

$cartController = new CartController();
$cartCustomerId = is_logged_in() ? get_customer_id() : 0;

$cartCount = (!(is_logged_in() && is_admin()))
    ? $cartController->getCartCount($cartCustomerId)
    : 0;

$wishCount = is_customer() ? (new WishlistController())->count(get_customer_id()) : 0;

$headerSearchQuery = trim($_GET['user_query'] ?? '');
$isAdminViewer = is_logged_in() && is_admin();

$currentPage = basename($_SERVER['PHP_SELF']);
$currentCat = (int) ($_GET['cat'] ?? 0);

$navCategories = (new ProductController())->getAllCategories();
$navDivisions = [];
$navChildren = [];
$catDivision = [];
foreach ($navCategories as $navCat) {
    $parentId = (int) ($navCat['parent_category_id'] ?? 0);
    $catDivision[(int) $navCat['cat_id']] = $parentId ?: (int) $navCat['cat_id'];
    if ($parentId) {
        $navChildren[$parentId][] = $navCat;
    } else {
        $navDivisions[] = $navCat;
    }
}
usort($navDivisions, function ($a, $b) {
    return [(int) ($a['sort_order'] ?? 0), (int) $a['cat_id']] <=> [(int) ($b['sort_order'] ?? 0), (int) $b['cat_id']];
});
$openDivision = $currentPage === 'shop.php' ? ($catDivision[$currentCat] ?? 0) : 0;
$inShop = in_array($currentPage, ['shop.php', 'single_product.php'], true);

$navItems = [
    ['label' => 'Home', 'href' => BASE_URL . 'index.php', 'active' => in_array($currentPage, ['index.php', 'home.php'], true)],
    ['label' => 'Shop', 'href' => BASE_URL . 'views/shop.php', 'active' => $inShop && !$openDivision],
];
foreach ($navDivisions as $navDivision) {
    $divisionId = (int) $navDivision['cat_id'];
    $divisionHref = BASE_URL . 'views/shop.php?cat=' . $divisionId;
    $navItem = ['label' => $navDivision['cat_name'], 'href' => $divisionHref, 'active' => $openDivision === $divisionId];
    if (!empty($navChildren[$divisionId])) {
        $navItem['children'] = [['label' => 'All ' . mb_strtolower($navDivision['cat_name']), 'href' => $divisionHref, 'active' => $currentCat === $divisionId]];
        foreach ($navChildren[$divisionId] as $room) {
            $navItem['children'][] = [
                'label' => $room['cat_name'],
                'href' => BASE_URL . 'views/shop.php?cat=' . (int) $room['cat_id'],
                'active' => $currentPage === 'shop.php' && $currentCat === (int) $room['cat_id'],
            ];
        }
    }
    $navItems[] = $navItem;
}
$navItems[] = ['label' => 'Custom Furniture', 'href' => BASE_URL . 'views/custom_request.php', 'active' => $currentPage === 'custom_request.php'];
$navItems[] = ['label' => 'About Us', 'href' => BASE_URL . 'views/pages/about.php', 'active' => $currentPage === 'about.php'];
$navItems[] = ['label' => 'Contact', 'href' => BASE_URL . 'views/pages/contact.php', 'active' => $currentPage === 'contact.php'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e(isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' | ' . HM_SITE_NAME : HM_SITE_NAME . ' | ' . HM_SITE_TAGLINE); ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/base.css?v=20261208-4">
<?php require __DIR__ . '/head_assets.php'; ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/storefront.css?v=20261208-6">
</head>

<body data-compare-url="<?php echo BASE_URL; ?>views/compare.php">
<a class="hm-skip-link" href="#main-content">Skip to main content</a>
<?php require __DIR__ . '/flash.php'; ?>

<header class="lx-nav hm-header" id="lx-nav">
    <div class="lx-shell lx-nav-row">

        <div class="lx-nav-start">
            <?php if (!$isAdminViewer): ?>
                <button type="button" class="lx-icon-btn lx-menu-btn" aria-label="Open menu" aria-controls="lx-main-nav" aria-expanded="false" data-lx-menu>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
                </button>
            <?php endif; ?>
            <a class="lx-brand" href="<?php echo BASE_URL; ?>index.php" aria-label="<?php echo e(HM_SITE_NAME); ?> home">
                <?php require __DIR__ . '/brand_mark.php'; ?>
                <?php require __DIR__ . '/brand_name.php'; ?>
            </a>
        </div>

        <?php if (!$isAdminViewer): ?>
            <nav class="lx-links" id="lx-main-nav" aria-label="Main">
                <?php foreach ($navItems as $navIndex => $navItem): ?>
                    <?php if (empty($navItem['children'])): ?>
                        <a
                            href="<?php echo e($navItem['href']); ?>"
                            class="<?php echo $navItem['active'] ? 'is-active' : ''; ?>"
                            <?php echo $navItem['active'] ? 'aria-current="page"' : ''; ?>
                        ><?php echo e($navItem['label']); ?></a>
                    <?php else: ?>
                        <div class="lx-drop<?php echo $navItem['active'] ? ' is-active' : ''; ?>" data-lx-drop>
                            <button type="button" class="lx-drop-btn" aria-expanded="false" aria-controls="lx-drop-<?php echo $navIndex; ?>">
                                <?php echo e($navItem['label']); ?>
                                <svg viewBox="0 0 12 12" aria-hidden="true"><path d="m3 4.5 3 3 3-3"/></svg>
                            </button>
                            <div class="lx-drop-menu" id="lx-drop-<?php echo $navIndex; ?>">
                                <?php foreach ($navItem['children'] as $navChild): ?>
                                    <a
                                        href="<?php echo e($navChild['href']); ?>"
                                        class="<?php echo $navChild['active'] ? 'is-active' : ''; ?>"
                                        <?php echo $navChild['active'] ? 'aria-current="page"' : ''; ?>
                                    ><?php echo e($navChild['label']); ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        <?php else: ?>
            <div></div>
        <?php endif; ?>

        <div class="lx-icons">
            <button type="button" class="lx-icon-btn" aria-label="Search" aria-controls="lx-search" aria-expanded="<?php echo $headerSearchQuery !== '' ? 'true' : 'false'; ?>" data-lx-search>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20.5 20.5-4.5-4.5"/></svg>
            </button>

            <?php if ($isAdminViewer): ?>
                <a class="lx-pill" href="<?php echo BASE_URL; ?>views/admin/index.php">Dashboard</a>
                <?php $signoutClass = 'lx-pill lx-pill--ghost'; require __DIR__ . '/signout_form.php'; ?>
            <?php else: ?>
                <a
                    class="lx-icon-btn<?php echo is_logged_in() ? ' is-signed-in' : ''; ?>"
                    href="<?php echo BASE_URL; ?><?php echo is_logged_in() ? 'views/account/my_account.php' : 'views/login.php'; ?>"
                    title="<?php echo is_logged_in() ? 'My account' : 'Sign in or create an account'; ?>"
                    aria-label="<?php echo is_logged_in() ? 'My account' : 'Sign in'; ?>"
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4.25"/><path d="M4.5 20.5c.9-3.7 3.9-6 7.5-6s6.6 2.3 7.5 6"/></svg>
                </a>

                <a class="lx-icon-btn lx-cart lx-wish-link" href="<?php echo BASE_URL; ?><?php echo is_logged_in() ? 'views/account/wishlist.php' : 'views/login.php'; ?>" aria-label="Saved pieces" title="Saved pieces">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.3s-7.8-4.6-8.9-10A4.9 4.9 0 0 1 12 6.6a4.9 4.9 0 0 1 8.9 3.7c-1.1 5.4-8.9 10-8.9 10z"/></svg>
                    <span class="lx-badge" data-wish-count<?php echo $wishCount === 0 ? ' data-empty' : ''; ?>><?php echo (int) $wishCount; ?></span>
                </a>

                <a class="lx-icon-btn lx-cart" href="<?php echo BASE_URL; ?>views/cart.php" aria-label="Cart, <?php echo (int) $cartCount; ?> items" title="Cart">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 4h2.6l2.3 10.6a1.6 1.6 0 0 0 1.6 1.3h8.4a1.6 1.6 0 0 0 1.6-1.2L21 8H6"/><circle cx="9.5" cy="19.6" r="1.4"/><circle cx="17" cy="19.6" r="1.4"/></svg>
                    <span class="lx-badge hm-cart-count"<?php echo (int) $cartCount === 0 ? ' data-empty' : ''; ?>><?php echo (int) $cartCount; ?></span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="lx-search" id="lx-search">
        <form class="lx-shell lx-search-form" action="<?php echo BASE_URL; ?>views/shop.php" method="GET" role="search"
              data-suggest="<?php echo BASE_URL; ?>actions/search_suggest.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20.5 20.5-4.5-4.5"/></svg>
            <label class="visually-hidden" for="header-search-input">Search products</label>
            <input
                id="header-search-input"
                type="search"
                name="user_query"
                placeholder="Search sofas, beds, rugs, lighting…"
                value="<?php echo e($headerSearchQuery); ?>"
                autocomplete="off"
                role="combobox"
                aria-autocomplete="list"
                aria-expanded="false"
                aria-controls="lx-suggest"
            >
            <button type="submit">Search</button>
            <div class="lx-suggest" id="lx-suggest" role="listbox" aria-label="Suggestions" hidden></div>
        </form>
    </div>
</header>
<script <?php echo hm_nonce_attr(); ?>>
(function () {
    var nav = document.getElementById('lx-nav');

    function setHeight() {
        document.documentElement.style.setProperty('--hm-header-h', nav.offsetHeight + 'px');
    }
    setHeight();
    window.addEventListener('resize', setHeight);

    function toggle(button, className, onOpen) {
        if (!button) { return; }
        button.addEventListener('click', function () {
            var open = nav.classList.toggle(className);
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open && onOpen) { onOpen(); }
        });
    }
    toggle(nav.querySelector('[data-lx-menu]'), 'is-open');
    toggle(nav.querySelector('[data-lx-search]'), 'is-searching', function () {
        document.getElementById('header-search-input').focus();
    });
    <?php if ($headerSearchQuery !== ''): ?>
    nav.classList.add('is-searching');
    <?php endif; ?>

    var drops = nav.querySelectorAll('[data-lx-drop]');
    function closeDrops(except) {
        drops.forEach(function (drop) {
            if (drop !== except) {
                drop.classList.remove('is-open');
                drop.querySelector('.lx-drop-btn').setAttribute('aria-expanded', 'false');
            }
        });
    }
    drops.forEach(function (drop) {
        var btn = drop.querySelector('.lx-drop-btn');
        btn.addEventListener('click', function () {
            var open = drop.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            closeDrops(drop);
        });
    });
    document.addEventListener('click', function (event) {
        if (!event.target.closest('[data-lx-drop]')) { closeDrops(); }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { closeDrops(); }
    });

    function onScroll() { nav.classList.toggle('is-scrolled', window.scrollY > 8); }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
})();
</script>
