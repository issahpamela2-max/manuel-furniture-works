<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/OrderController.php';

require_customer();

$accountOrders = new OrderController();
$accountOrders->expireStalePending();
$orders = $accountOrders->getOrdersForCustomer(get_customer_id());

$pageTitle = 'My orders';
require_once __DIR__ . '/../layout/header.php';
?>

<main class="hm-account ac-shell" id="main-content">
    <?php $accountPage = 'orders'; require __DIR__ . '/../layout/account_menu.php'; ?>
    <div class="ac-content">

    <div class="hm-account-head">
        <div>
            <h1>My orders</h1>
        </div>
    </div>

    <section class="hm-panel">
        <?php if (!$orders): ?>
            <p class="hm-empty">You have not placed an order yet.</p>
            <p><a class="hm-button hm-button--small" href="<?php echo BASE_URL; ?>views/shop.php">Start shopping</a></p>
        <?php else: ?>
            <div class="hm-table-wrap">
                <table class="hm-table">
                    <thead>
                        <tr>
                            <th scope="col">Order</th>
                            <th scope="col">Date</th>
                            <th scope="col">Items</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="is-right">Total</th>
                            <th scope="col"><span class="visually-hidden">View</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <?php $orderUrl = BASE_URL . 'views/account/order.php?id=' . (int) $order['order_id']; ?>
                            <tr>
                                <td><a class="hm-link" href="<?php echo $orderUrl; ?>"><?php echo e(hm_order_number($order)); ?></a></td>
                                <td><?php echo e(date('j M Y', strtotime($order['order_date']))); ?></td>
                                <td><?php echo (int) $order['item_count']; ?></td>
                                <td><span class="<?php echo hm_order_status_class($order['order_status']); ?>"><?php echo e(hm_order_status_label($order['order_status'], $order)); ?></span></td>
                                <td class="is-right"><?php echo e(hm_money($order['total_amount'])); ?></td>
                                <td class="is-right"><a class="hm-link" href="<?php echo $orderUrl; ?>">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    </div>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
