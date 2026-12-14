<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_once __DIR__ . '/../../controllers/CustomRequestController.php';

require_customer();

$customerId = get_customer_id();
$customer = (new CustomerController())->getCustomer($customerId);

if (!$customer) {
    hm_force_sign_out('We could not find your account. Please sign in again.');
}

$orders = array_slice((new OrderController())->getOrdersForCustomer($customerId), 0, 3);
$customRequests = array_slice((new CustomRequestController())->getRequestsForCustomer($customerId), 0, 3);

$firstName = strtok($customer['customer_name'], ' ');

$pageTitle = 'My account';
require_once __DIR__ . '/../layout/header.php';
?>

<main class="hm-account ac-shell" id="main-content">
    <?php $accountPage = 'overview'; require __DIR__ . '/../layout/account_menu.php'; ?>
    <div class="ac-content">
    <div class="hm-account-head">
        <div>
            <h1>My account</h1>
            <p>Welcome back, <?php echo e($firstName); ?>.</p>
        </div>

    </div>

    <div class="hm-account-grid">
        <section class="hm-panel" aria-labelledby="details-title">
            <h2 id="details-title">Your details</h2>
            <dl class="hm-details">
                <div><dt>Name</dt><dd><?php echo e($customer['customer_name']); ?></dd></div>
                <div><dt>Email</dt><dd><?php echo e($customer['customer_email']); ?></dd></div>
                <div><dt>Phone</dt><dd><?php echo e($customer['customer_contact']); ?></dd></div>
                <div><dt>Country</dt><dd>Ghana</dd></div>
            </dl>
        </section>

        <section class="hm-panel hm-panel--wide" aria-labelledby="orders-title">
            <div class="hm-panel-head">
                <h2 id="orders-title">Recent orders</h2>
                <?php if ($orders): ?>
                    <a class="hm-link" href="<?php echo BASE_URL; ?>views/account/orders.php">View all</a>
                <?php endif; ?>
            </div>

            <?php if (!$orders): ?>
                <p class="hm-empty">You have not placed an order yet.</p>
                <p><a class="hm-button hm-button--small" href="<?php echo BASE_URL; ?>views/shop.php">Start shopping</a></p>
            <?php else: ?>
                <div class="hm-table-wrap">
                    <table class="hm-table">
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><a class="hm-link" href="<?php echo BASE_URL; ?>views/account/order.php?id=<?php echo (int) $order['order_id']; ?>"><?php echo e(hm_order_number($order)); ?></a></td>
                                    <td><?php echo e(date('j M Y', strtotime($order['order_date']))); ?></td>
                                    <td><span class="<?php echo hm_order_status_class($order['order_status']); ?>"><?php echo e(hm_order_status_label($order['order_status'], $order)); ?></span></td>
                                    <td class="is-right"><?php echo e(hm_money($order['total_amount'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="hm-panel hm-panel--wide" aria-labelledby="custom-title">
            <div class="hm-panel-head">
                <h2 id="custom-title">Custom requests</h2>
                <?php if ($customRequests): ?>
                    <a class="hm-link" href="<?php echo BASE_URL; ?>views/account/custom_requests.php">View all</a>
                <?php endif; ?>
            </div>

            <?php if (!$customRequests): ?>
                <p class="hm-empty">Want something made to measure? Tell us your idea and we'll send you a quote.</p>
                <p><a class="hm-button hm-button--small" href="<?php echo BASE_URL; ?>views/custom_request.php">Request a custom piece</a></p>
            <?php else: ?>
                <div class="hm-table-wrap">
                    <table class="hm-table">
                        <tbody>
                            <?php foreach ($customRequests as $customRequest): ?>
                                <tr>
                                    <td><a class="hm-link" href="<?php echo BASE_URL; ?>views/account/custom_request.php?id=<?php echo (int) $customRequest['request_id']; ?>"><?php echo e(hm_custom_number($customRequest)); ?></a></td>
                                    <td><?php echo e($customRequest['furniture_type']); ?></td>
                                    <td><span class="<?php echo hm_custom_status_class($customRequest['status']); ?>"><?php echo e(hm_custom_status_label($customRequest['status'])); ?></span></td>
                                    <td class="is-right"><?php echo $customRequest['quote_total'] !== null ? e(hm_money($customRequest['quote_total'])) : '—'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
    </div>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
