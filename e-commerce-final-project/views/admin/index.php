<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ReportController.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';
require_once __DIR__ . '/../../controllers/CustomRequestController.php';
require_once __DIR__ . '/../../controllers/ProductController.php';
require_once __DIR__ . '/../../controllers/StockController.php';

require_admin();

$reports = new ReportController();
$monthStart = date('Y-m-01');
$today = date('Y-m-d');

$shop = $reports->shopSummary($monthStart, $today);
$custom = $reports->customSummary($monthStart, $today);
$todo = $reports->attention();

$customerCount = (new CustomerController())->getCustomerCount();
$productCount = count((new ProductController())->getAllProducts());
$dashOrders = new OrderController();
$dashOrders->expireStalePending();
$recentOrders = array_slice($dashOrders->getAllOrders(), 0, 5);
$recentRequests = array_slice((new CustomRequestController())->getAllRequests(), 0, 5);
$lowStock = (new StockController())->getLowStock();

$ordersUrl = BASE_URL . 'views/admin/orders.php';
$customUrl = BASE_URL . 'views/admin/custom_requests.php';

$tasks = [
    [$todo['to_prepare'], 'paid order(s) to start preparing', $ordersUrl],
    [$todo['to_dispatch'], 'order(s) being prepared for delivery', $ordersUrl],
    [$todo['to_ready'], 'pickup order(s) being prepared', $ordersUrl],
    [$todo['awaiting_collection'], 'order(s) ready and waiting to be collected', $ordersUrl],
    [$todo['on_the_road'], 'order(s) out for delivery', $ordersUrl],
    [$todo['to_quote'], 'custom request(s) waiting for a quote', $customUrl . '?status=submitted'],
    [$todo['awaiting_deposit'], 'accepted quote(s) waiting for the deposit', $customUrl . '?status=awaiting_deposit'],
    [$todo['in_production'], 'custom piece(s) in production', $customUrl . '?status=in_production'],
    [$todo['ready'], 'custom piece(s) ready, balance or handover due', $customUrl . '?status=ready'],
];
$tasks = array_filter($tasks, function ($task) { return $task[0] > 0; });

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-page-header">
    <div>
        <h1>Dashboard</h1>
        <p>What's happening in the shop and the workshop.</p>
    </div>
    <a class="admin-btn admin-btn-secondary" href="<?php echo BASE_URL; ?>views/admin/analytics.php">Full analytics</a>
</div>

<div class="admin-stat-grid db-stats">
    <a class="admin-stat-card db-hero" href="<?php echo BASE_URL; ?>views/admin/analytics.php?<?php echo e(http_build_query(['start_date' => $monthStart, 'end_date' => $today])); ?>">
        <span>Received this month</span>
        <strong><?php echo e(hm_money((float) $shop['revenue'] + $custom['received'])); ?></strong>
        <small>Shop <?php echo e(hm_money($shop['revenue'])); ?> · Custom <?php echo e(hm_money($custom['received'])); ?></small>
    </a>
    <a class="admin-stat-card" href="<?php echo $ordersUrl; ?>">
        <span>Paid orders this month</span>
        <strong><?php echo (int) $shop['paid_orders']; ?></strong>
        <small><?php echo (int) $shop['delivery_orders']; ?> delivery · <?php echo (int) $shop['pickup_orders']; ?> pickup</small>
    </a>
    <a class="admin-stat-card" href="<?php echo $customUrl; ?>">
        <span>Custom requests this month</span>
        <strong><?php echo (int) $custom['requests']; ?></strong>
        <small><?php echo (int) $custom['accepted']; ?> accepted</small>
    </a>
    <a class="admin-stat-card" href="<?php echo BASE_URL; ?>views/admin/customers.php">
        <span>Customers</span>
        <strong><?php echo (int) $customerCount; ?></strong>
        <small><?php echo (int) $productCount; ?> products in the shop</small>
    </a>
</div>

<div class="db-grid">
    <section class="admin-card">
        <div class="admin-card-header"><h2>Needs attention</h2></div>
        <?php if (!$tasks && !$lowStock): ?>
            <p class="admin-empty">All caught up. Nothing is waiting for you.</p>
        <?php else: ?>
            <ul class="db-tasks">
                <?php foreach ($tasks as [$count, $text, $url]): ?>
                    <li><a href="<?php echo e($url); ?>"><b><?php echo (int) $count; ?></b><span><?php echo e($text); ?></span></a></li>
                <?php endforeach; ?>
                <?php if ($lowStock): ?>
                    <li><a href="<?php echo BASE_URL; ?>views/admin/inventory.php?show=low"><b><?php echo count($lowStock); ?></b><span>product option(s) with <?php echo (int) HM_LOW_STOCK; ?> or fewer left</span></a></li>
                <?php endif; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="admin-card">
        <div class="admin-card-header">
            <h2>Low stock</h2>
            <a href="<?php echo BASE_URL; ?>views/admin/inventory.php">Inventory</a>
        </div>
        <?php if (!$lowStock): ?>
            <p class="admin-empty">Every product has more than <?php echo (int) HM_LOW_STOCK; ?> in stock.</p>
        <?php else: ?>
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead><tr><th>Product</th><th>Option</th><th>In stock</th></tr></thead>
                    <tbody>
                        <?php foreach (array_slice($lowStock, 0, 6) as $row): ?>
                            <tr>
                                <td><?php echo e($row['product_title']); ?></td>
                                <td><?php echo e($row['size_name'] ?? '—'); ?></td>
                                <td><span class="<?php echo (int) $row['stock_qty'] <= 0 ? 'hm-status hm-status--bad' : 'hm-status hm-status--wait'; ?>"><?php echo (int) $row['stock_qty'] <= 0 ? 'Out of stock' : (int) $row['stock_qty'] . ' left'; ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<div class="db-grid">
    <section class="admin-card">
        <div class="admin-card-header">
            <h2>Latest orders</h2>
            <a href="<?php echo $ordersUrl; ?>">View all</a>
        </div>
        <?php if (!$recentOrders): ?>
            <p class="admin-empty">No orders yet.</p>
        <?php else: ?>
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td><a href="<?php echo BASE_URL; ?>views/admin/order_view.php?id=<?php echo (int) $order['order_id']; ?>"><?php echo e(hm_order_number($order)); ?></a></td>
                                <td><?php echo e($order['customer_name'] ?? ''); ?></td>
                                <td><?php echo e(hm_money($order['total_amount'])); ?></td>
                                <td><span class="<?php echo hm_order_status_class($order['order_status'] ?? ''); ?>"><?php echo e(hm_order_status_label($order['order_status'] ?? '', $order)); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="admin-card">
        <div class="admin-card-header">
            <h2>Latest custom requests</h2>
            <a href="<?php echo $customUrl; ?>">View all</a>
        </div>
        <?php if (!$recentRequests): ?>
            <p class="admin-empty">No custom requests yet.</p>
        <?php else: ?>
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead><tr><th>Request</th><th>Customer</th><th>Piece</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($recentRequests as $request): ?>
                            <tr>
                                <td><a href="<?php echo BASE_URL; ?>views/admin/custom_request.php?id=<?php echo (int) $request['request_id']; ?>"><?php echo e(hm_custom_number($request)); ?></a></td>
                                <td><?php echo e($request['customer_name']); ?></td>
                                <td><?php echo e($request['furniture_type']); ?></td>
                                <td><span class="<?php echo hm_custom_status_class($request['status']); ?>"><?php echo e(hm_custom_status_label($request['status'])); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<style>
.db-stats { grid-template-columns: 1.4fr repeat(3, minmax(0, 1fr)); }
.db-stats .admin-stat-card small { display: block; margin-top: 6px; font-size: 12.5px; color: var(--brand-grey); }
.db-stats .admin-stat-card strong { font-size: clamp(20px, 1.8vw, 28px); overflow-wrap: anywhere; }
.db-hero strong { color: var(--brand-primary-deep); }
.db-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px; }
.db-grid .admin-card { margin-bottom: 0; }
.db-tasks { list-style: none; margin: 0; padding: 0; }
.db-tasks li + li { border-top: 1px solid var(--brand-stone); }
.db-tasks a { display: flex; align-items: center; gap: 14px; padding: 11px 4px; color: var(--brand-charcoal); text-decoration: none; }
.db-tasks a:hover span { color: var(--brand-primary-deep); text-decoration: underline; }
.db-tasks b { min-width: 34px; height: 34px; display: grid; place-items: center; padding: 0 8px; border-radius: 999px; background: var(--brand-stone); color: var(--brand-primary-deep); font-size: 15px; }
@media (max-width: 1000px) { .db-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } .db-grid { grid-template-columns: minmax(0, 1fr); } }
@media (max-width: 520px) { .db-stats { grid-template-columns: minmax(0, 1fr); } }
</style>

<?php require_once __DIR__ . '/../layout/admin_footer.php'; ?>
