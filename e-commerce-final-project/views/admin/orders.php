<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/OrderController.php';

require_admin();

$controller = new OrderController();
$controller->expireStalePending();
$orders = $controller->getAllOrders();
$momoToCheck = $controller->getMomoToConfirm();

$pageTitle = 'Orders';
require_once __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-page-header">
    <div>
        <h1>Orders</h1>
        <p>Purchases placed on <?php echo e(HM_SITE_NAME); ?>.</p>
    </div>
</div>

<?php if ($momoToCheck): ?>
    <section class="admin-card momo-admin-card">
        <div class="admin-card-header">
            <h2>MoMo payments to check (<?php echo count($momoToCheck); ?>)</h2>
        </div>
        <p class="admin-muted">Customers say they sent these to <?php echo e(momo_number_display()); ?>. Confirm each one only after you have seen it in the MoMo messages.</p>
        <?php foreach ($momoToCheck as $momoOrder): ?>
            <?php $momoBack = 'list'; require __DIR__ . '/../layout/admin_momo_check.php'; ?>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<section class="admin-card">
    <?php if (empty($orders)): ?>
        <p class="admin-empty">No orders yet. They’ll show up here after customers pay.</p>
    <?php else: ?>
        <div class="admin-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <?php
                        $paymentStatus = strtolower((string) ($order['payment_status'] ?? 'pending'));
                        $badgeClass = 'admin-status-pending';
                        if ($paymentStatus === 'paid') {
                            $badgeClass = 'admin-status-paid';
                        } elseif ($paymentStatus === 'failed') {
                            $badgeClass = 'admin-status-failed';
                        }
                        ?>
                        <tr>
                            <td><?php echo e(hm_order_number($order)); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($order['customer_name'] ?? ''); ?></strong>
                                <br>
                                <span class="admin-muted">
                                    <?php echo htmlspecialchars($order['customer_email'] ?? ''); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($order['order_date'] ?? ''); ?></td>
                            <td>GH₵<?php echo number_format((float) $order['total_amount'], 2); ?></td>
                            <td>
                                <span class="admin-status <?php echo $badgeClass; ?>">
                                    <?php echo e($paymentStatus === 'submitted' ? 'to check' : $paymentStatus); ?>
                                </span>
                                <?php if (momo_is_order($order)): ?><br><small class="admin-muted">MoMo directly</small><?php endif; ?>
                            </td>
                            <td><span class="<?php echo hm_order_status_class($order['order_status'] ?? ''); ?>"><?php echo e(hm_order_status_label($order['order_status'] ?? '', $order)); ?></span></td>
                            <td>
                                <a href="<?php echo BASE_URL; ?>views/admin/order_view.php?id=<?php echo (int) $order['order_id']; ?>">
                                    View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../layout/admin_footer.php'; ?>
