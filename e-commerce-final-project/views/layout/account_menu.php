<?php
// AI use: approach discussed with AI; implemented and modified by me.
$accountPage = $accountPage ?? '';
$accountName = (string) ($_SESSION['customer_name'] ?? '');
$accountLinks = [
    'overview' => ['Overview', 'my_account.php'],
    'orders' => ['Orders', 'orders.php'],
    'wishlist' => ['Saved pieces', 'wishlist.php'],
    'custom' => ['Custom requests', 'custom_requests.php'],
    'details' => ['Your details', 'edit_account.php'],
    'password' => ['Password', 'change_pass.php'],
    'close' => ['Close account', 'delete_account.php'],
];
?>
<aside class="ac-menu" aria-label="Your account">
    <div class="ac-menu-who">
        <span class="ac-avatar" aria-hidden="true"><?php echo e(mb_strtoupper(mb_substr($accountName !== '' ? $accountName : 'H', 0, 1))); ?></span>
        <span>
            <small>Signed in as</small>
            <strong><?php echo e($accountName !== '' ? $accountName : 'Customer'); ?></strong>
        </span>
    </div>
    <nav>
        <?php foreach ($accountLinks as $menuKey => [$menuLabel, $menuFile]): ?>
            <a class="<?php echo $accountPage === $menuKey ? 'is-active' : ''; ?><?php echo $menuKey === 'close' ? ' is-quiet' : ''; ?>"
               href="<?php echo BASE_URL; ?>views/account/<?php echo $menuFile; ?>"
               <?php echo $accountPage === $menuKey ? 'aria-current="page"' : ''; ?>><?php echo e($menuLabel); ?></a>
        <?php endforeach; ?>
    </nav>
    <?php $signoutClass = 'ac-signout'; require __DIR__ . '/signout_form.php'; ?>
</aside>
