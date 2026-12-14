<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

require_login();

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$controller = new OrderController();
$order = $orderId ? $controller->getOrderWithCustomer($orderId) : false;

if (!$order || (!is_admin() && (int) $order['customer_id'] !== get_customer_id())) {
    hm_not_found();
}

$items = $controller->getOrderItems($orderId);
$isPaid = $order['payment_status'] === 'paid';
$isPickup = hm_is_pickup($order);
$discount = (float) ($order['discount_amount'] ?? 0);
$backUrl = is_admin()
    ? BASE_URL . 'views/admin/order_view.php?id=' . (int) $orderId
    : BASE_URL . 'views/account/order.php?id=' . (int) $orderId;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title><?php echo e(($isPaid ? 'Receipt ' : 'Invoice ') . hm_order_number($order) . ' | ' . HM_SITE_NAME); ?></title>
    <link rel="icon" href="<?php echo BASE_URL; ?>images/favicon.svg?v=3" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Montserrat:wght@600;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #2E5E4E; --ink: #262624; --muted: #666A67; --line: #D6DCD7; --canvas: #F6F7F5; }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--canvas); color: var(--ink); font: 14px/1.55 Inter, system-ui, sans-serif; }
        .iv-tools { display: flex; justify-content: space-between; align-items: center; max-width: 820px; margin: 24px auto 0; padding: 0 20px; }
        .iv-tools a { color: var(--ink); }
        .iv-tools button { border: 0; border-radius: 8px; background: var(--primary); color: #fff; font: 600 14px Inter, sans-serif; padding: 11px 20px; cursor: pointer; }
        .iv-tools button:hover { background: #234A3D; }
        .iv-sheet { max-width: 820px; margin: 18px auto 40px; background: #fff; padding: 48px 52px; border-top: 6px solid var(--primary); box-shadow: 0 10px 30px rgba(38, 38, 36, .08); }
        .iv-head { display: flex; justify-content: space-between; gap: 30px; align-items: flex-start; }
        .iv-brand { display: flex; gap: 12px; align-items: center; }
        .iv-brand svg { width: 52px; height: 52px; fill: #262624; }
        .iv-brand strong { display: block; font: 800 24px/1.1 'Montserrat', 'Segoe UI', sans-serif; letter-spacing: .02em; text-transform: uppercase; color: #262624; }
        .iv-brand small { color: var(--muted); }
        .iv-title { text-align: right; }
        .iv-title h1 { margin: 0; font: 600 28px/1.1 'Montserrat', 'Segoe UI', sans-serif; color: var(--primary); }
        .iv-title p { margin: 6px 0 0; color: var(--muted); }
        .iv-badge { display: inline-block; margin-top: 10px; padding: 3px 10px; border-radius: 99px; font-size: 12px; font-weight: 600; background: #ECEFEC; color: #234A3D; }
        .iv-badge.is-paid { background: #E4F0E6; color: #2F6B3A; }
        .iv-parties { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin: 38px 0 30px; padding: 22px 0; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
        .iv-parties h2 { margin: 0 0 6px; font-size: 11px; letter-spacing: .14em; text-transform: uppercase; color: var(--muted); font-weight: 600; }
        .iv-parties p { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 11px; letter-spacing: .12em; text-transform: uppercase; color: var(--muted); font-weight: 600; padding: 0 0 10px; border-bottom: 2px solid var(--ink); }
        td { padding: 12px 0; border-bottom: 1px solid var(--line); vertical-align: top; }
        td small { display: block; color: var(--muted); }
        .num { text-align: right; white-space: nowrap; }
        .iv-totals { margin-left: auto; width: 300px; margin-top: 18px; }
        .iv-totals div { display: flex; justify-content: space-between; padding: 6px 0; }
        .iv-totals .is-total { border-top: 2px solid var(--ink); margin-top: 6px; padding-top: 12px; font-weight: 600; font-size: 17px; }
        .iv-foot { margin-top: 44px; padding-top: 18px; border-top: 1px solid var(--line); color: var(--muted); font-size: 12.5px; display: flex; justify-content: space-between; gap: 20px; }
        @media (max-width: 640px) {
            .iv-sheet { padding: 28px 20px; }
            .iv-head, .iv-foot { flex-direction: column; }
            .iv-title { text-align: left; }
            .iv-parties { grid-template-columns: 1fr; }
            .iv-totals { width: 100%; }
        }
        @media print {
            @page { size: A4; margin: 14mm; }
            body { background: #fff; }
            .iv-tools { display: none; }
            .iv-sheet { box-shadow: none; margin: 0; max-width: none; padding: 0; border-top-width: 4px; padding-top: 20px; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="iv-tools">
        <a href="<?php echo e($backUrl); ?>">&larr; Back to the order</a>
        <button type="button" data-print>Print or save as PDF</button>
    </div>

    <main class="iv-sheet">
        <header class="iv-head">
            <div class="iv-brand">
                <?php require __DIR__ . '/layout/brand_mark.php'; ?>
                <span><strong><?php echo e(HM_SITE_NAME); ?></strong><small>Furniture &amp; Home Décor</small></span>
            </div>
            <div class="iv-title">
                <h1><?php echo $isPaid ? 'Receipt' : 'Invoice'; ?></h1>
                <p><?php echo e(hm_order_number($order)); ?> · <?php echo e(date('j F Y', strtotime($order['order_date']))); ?></p>
                <span class="iv-badge<?php echo $isPaid ? ' is-paid' : ''; ?>"><?php echo $isPaid ? 'Paid' . (!empty($order['paid_at']) ? ' on ' . e(date('j M Y', strtotime($order['paid_at']))) : '') : 'Awaiting payment'; ?></span>
            </div>
        </header>

        <section class="iv-parties">
            <div>
                <h2>From</h2>
                <p><strong><?php echo e(HM_SITE_NAME); ?></strong><br><?php echo e(HM_STUDIO_LOCATION); ?><br><?php echo e(HM_CONTACT_PHONE); ?><br><?php echo e(HM_CONTACT_EMAIL); ?></p>
            </div>
            <div>
                <h2>Billed to</h2>
                <p><strong><?php echo e($order['customer_name']); ?></strong><br><?php echo e($order['customer_email']); ?><br><?php echo e($order['customer_contact']); ?></p>
            </div>
            <div>
                <h2><?php echo $isPickup ? 'Collection' : 'Deliver to'; ?></h2>
                <p>
                    <strong><?php echo e($order['delivery_name']); ?></strong><br><?php echo e($order['delivery_phone']); ?><br>
                    <?php if ($isPickup): ?>
                        In-store pickup, <?php echo e(HM_STUDIO_LOCATION); ?>
                    <?php else: ?>
                        <?php echo nl2br(e($order['delivery_address'])); ?><?php echo $order['delivery_city'] !== '' ? '<br>' . e($order['delivery_city']) : ''; ?>
                    <?php endif; ?>
                </p>
            </div>
        </section>

        <table>
            <thead><tr><th>Item</th><th class="num">Unit price</th><th class="num">Qty</th><th class="num">Amount</th></tr></thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo e($item['product_title']); ?><?php if (!empty($item['size_name'])): ?><small><?php echo e(hm_option_label($item)); ?></small><?php endif; ?></td>
                        <td class="num"><?php echo e(hm_money($item['product_price'])); ?></td>
                        <td class="num"><?php echo (int) $item['qty']; ?></td>
                        <td class="num"><?php echo e(hm_money((int) $item['qty'] * (float) $item['product_price'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="iv-totals">
            <div><span>Subtotal</span><span><?php echo e(hm_money($order['subtotal'])); ?></span></div>
            <?php if ($discount > 0): ?>
                <div><span>Discount (<?php echo e($order['promo_code']); ?>)</span><span>&minus;<?php echo e(hm_money($discount)); ?></span></div>
            <?php endif; ?>
            <div><span><?php echo $isPickup ? 'In-store pickup' : 'Delivery'; ?></span><span><?php echo $isPickup ? 'Free' : e(hm_money($order['delivery_fee'])); ?></span></div>
            <div class="is-total"><span><?php echo $isPaid ? 'Total paid' : 'Total due'; ?></span><span><?php echo e(hm_money($order['total_amount'])); ?></span></div>
        </div>

        <footer class="iv-foot">
            <span><?php echo $isPaid && !empty($order['payment_reference']) ? 'Paid through Paystack · reference ' . e($order['payment_reference']) : 'Pay online from your account or at our workshop.'; ?></span>
            <span>Thank you for choosing <?php echo e(HM_SITE_NAME); ?>.</span>
        </footer>
    </main>
<script <?php echo hm_nonce_attr(); ?>>
document.querySelector("[data-print]").addEventListener("click", function () { window.print(); });
</script>
</body>
</html>
