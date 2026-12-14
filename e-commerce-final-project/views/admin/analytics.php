<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ReportController.php';

require_admin();

[$startDate, $endDate] = ReportController::dateRange($_GET['start_date'] ?? '', $_GET['end_date'] ?? '');
$reports = new ReportController();

$shop = $reports->shopSummary($startDate, $endDate);
$custom = $reports->customSummary($startDate, $endDate);
$income = $reports->incomeOverTime($startDate, $endDate);
$topProducts = $reports->topProducts($startDate, $endDate);
$categories = $reports->categorySales($startDate, $endDate);
$areas = $reports->ordersByArea($startDate, $endDate);
$methods = $reports->paymentMethods($startDate, $endDate);
$pipeline = $reports->customPipeline();
$recentOrders = $reports->recentOrders($startDate, $endDate);

$shopRevenue = (float) $shop['revenue'];
$totalIncome = $shopRevenue + $custom['received'];
$paidOrders = (int) $shop['paid_orders'];
$averageOrder = $paidOrders > 0 ? $shopRevenue / $paidOrders : 0;
$pickupShare = $paidOrders > 0 ? round((int) $shop['pickup_orders'] / $paidOrders * 100) : 0;
$acceptRate = $custom['quoted'] > 0 ? round($custom['accepted'] / $custom['quoted'] * 100) : null;

$sources = [
    ['label' => 'Shop products', 'amount' => (float) $shop['product_sales']],
    ['label' => 'Delivery fees', 'amount' => (float) $shop['delivery_fees']],
    ['label' => 'Custom deposits', 'amount' => $custom['deposits']],
    ['label' => 'Custom balances', 'amount' => $custom['balances']],
];
$fulfilment = [
    ['label' => 'Delivery', 'orders' => (int) $shop['delivery_orders']],
    ['label' => 'In-store pickup', 'orders' => (int) $shop['pickup_orders']],
];
$pipelineRows = [];
foreach ($pipeline as $status => $count) {
    $pipelineRows[] = ['label' => hm_custom_status_label($status), 'requests' => $count];
}
$hasIncome = $totalIncome > 0;

function analytics_json($value)
{
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
}

function analytics_table(array $rows, array $columns, array $moneyKeys = [])
{
    if (!$rows) {
        return;
    }
    echo '<details class="an-table"><summary>View as table</summary><div class="admin-table-container"><table class="admin-table"><thead><tr>';
    foreach ($columns as $heading) {
        echo '<th>' . e($heading) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($columns as $key => $heading) {
            $value = $row[$key] ?? '';
            echo '<td>' . e(in_array($key, $moneyKeys, true) ? hm_money($value) : (is_numeric($value) ? number_format((float) $value) : $value)) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div></details>';
}

$rangeQuery = http_build_query(['start_date' => $startDate, 'end_date' => $endDate]);
$pageTitle = 'Analytics';
require_once __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-page-header">
    <div>
        <h1>Analytics</h1>
        <p><?php echo e(date('j M Y', strtotime($startDate)) . ' to ' . date('j M Y', strtotime($endDate))); ?> · money counted when it is paid</p>
    </div>
    <a class="admin-btn admin-btn-secondary" href="<?php echo BASE_URL; ?>actions/export_sales_action.php?<?php echo e($rangeQuery); ?>">Download sales (CSV)</a>
</div>

<form class="hm-date-filter" method="GET">
    <label><span>From</span><input type="date" name="start_date" value="<?php echo e($startDate); ?>" max="<?php echo date('Y-m-d'); ?>"></label>
    <label><span>To</span><input type="date" name="end_date" value="<?php echo e($endDate); ?>" max="<?php echo date('Y-m-d'); ?>"></label>
    <button type="submit" class="admin-btn admin-btn-primary">Apply</button>
    <a class="admin-btn" href="<?php echo BASE_URL; ?>views/admin/analytics.php">Last 30 days</a>
</form>

<div class="admin-stat-grid hm-stat-grid an-stats">
    <div class="admin-stat-card an-hero">
        <span>Money received</span>
        <strong><?php echo e(hm_money($totalIncome)); ?></strong>
        <small>Shop <?php echo e(hm_money($shopRevenue)); ?> · Custom <?php echo e(hm_money($custom['received'])); ?></small>
    </div>
    <div class="admin-stat-card">
        <span>Paid shop orders</span>
        <strong><?php echo number_format($paidOrders); ?></strong>
        <small><?php echo number_format((int) $shop['placed_orders']); ?> placed · <?php echo number_format((int) $shop['failed_orders']); ?> failed</small>
    </div>
    <div class="admin-stat-card">
        <span>Average paid order</span>
        <strong><?php echo e(hm_money($averageOrder)); ?></strong>
        <small>Including delivery</small>
    </div>
    <div class="admin-stat-card">
        <span>Delivery fees</span>
        <strong><?php echo e(hm_money($shop['delivery_fees'])); ?></strong>
        <small><?php echo $paidOrders ? $pickupShare . '% of orders were picked up' : 'No paid orders yet'; ?></small>
    </div>
    <div class="admin-stat-card">
        <span>Custom requests</span>
        <strong><?php echo number_format($custom['requests']); ?></strong>
        <small><?php echo $acceptRate === null ? 'No quotes yet' : $acceptRate . '% of quotes accepted'; ?></small>
    </div>
</div>

<section class="admin-card">
    <div class="admin-card-header">
        <h2>Money received over time</h2>
        <p>Shop orders and custom-order payments combined. Hover a bar for the split.</p>
    </div>
    <?php if (!$hasIncome): ?>
        <p class="admin-empty">No money received in this period yet.</p>
    <?php else: ?>
        <div class="hm-chart hm-chart--wide"><canvas id="incomeChart" role="img" aria-label="Money received over time"></canvas></div>
        <?php analytics_table(array_map(function ($p) { return $p + ['total' => $p['shop'] + $p['custom']]; }, array_filter($income, function ($p) { return $p['shop'] + $p['custom'] > 0; })), ['label' => 'Period', 'shop' => 'Shop', 'custom' => 'Custom', 'total' => 'Total'], ['shop', 'custom', 'total']); ?>
    <?php endif; ?>
</section>

<div class="hm-chart-grid">
    <section class="admin-card">
        <div class="admin-card-header"><h2>Where the money came from</h2></div>
        <?php if (!$hasIncome): ?>
            <p class="admin-empty">No money received in this period yet.</p>
        <?php else: ?>
            <div class="hm-chart"><canvas id="sourceChart" role="img" aria-label="Money received by source"></canvas></div>
            <?php analytics_table($sources, ['label' => 'Source', 'amount' => 'Amount'], ['amount']); ?>
        <?php endif; ?>
    </section>

    <section class="admin-card">
        <div class="admin-card-header"><h2>Top-selling products</h2><p>Units sold in paid orders</p></div>
        <?php if (!$topProducts): ?>
            <p class="admin-empty">No products sold in this period.</p>
        <?php else: ?>
            <div class="hm-chart"><canvas id="productsChart" role="img" aria-label="Top-selling products by units"></canvas></div>
            <?php analytics_table($topProducts, ['label' => 'Product', 'units' => 'Units', 'sales' => 'Sales'], ['sales']); ?>
        <?php endif; ?>
    </section>

    <section class="admin-card">
        <div class="admin-card-header"><h2>Sales by category</h2></div>
        <?php if (!$categories): ?>
            <p class="admin-empty">No products sold in this period.</p>
        <?php else: ?>
            <div class="hm-chart"><canvas id="categoryChart" role="img" aria-label="Sales by category"></canvas></div>
            <?php analytics_table($categories, ['label' => 'Category', 'units' => 'Units', 'sales' => 'Sales'], ['sales']); ?>
        <?php endif; ?>
    </section>

    <section class="admin-card">
        <div class="admin-card-header"><h2>Delivery or pickup</h2><p>Paid shop orders</p></div>
        <?php if (!$paidOrders): ?>
            <p class="admin-empty">No paid orders in this period.</p>
        <?php else: ?>
            <div class="hm-chart hm-chart--short"><canvas id="fulfilmentChart" role="img" aria-label="Delivery and pickup orders"></canvas></div>
            <?php analytics_table($fulfilment, ['label' => 'How', 'orders' => 'Orders']); ?>
        <?php endif; ?>
    </section>

    <section class="admin-card">
        <div class="admin-card-header"><h2>Deliveries by area</h2></div>
        <?php if (!$areas): ?>
            <p class="admin-empty">No paid deliveries in this period.</p>
        <?php else: ?>
            <div class="hm-chart"><canvas id="areaChart" role="img" aria-label="Delivered orders by area"></canvas></div>
            <?php analytics_table($areas, ['label' => 'Area', 'orders' => 'Orders', 'fees' => 'Delivery fees'], ['fees']); ?>
        <?php endif; ?>
    </section>

    <section class="admin-card">
        <div class="admin-card-header"><h2>How customers paid</h2><p>Shop and custom-order payments</p></div>
        <?php if (!$methods): ?>
            <p class="admin-empty">No payments in this period.</p>
        <?php else: ?>
            <div class="hm-chart hm-chart--short"><canvas id="methodChart" role="img" aria-label="Money received by payment method"></canvas></div>
            <?php analytics_table($methods, ['label' => 'Method', 'payments' => 'Payments', 'amount' => 'Amount'], ['amount']); ?>
        <?php endif; ?>
    </section>
</div>

<section class="admin-card">
    <div class="admin-card-header">
        <h2>Custom orders right now</h2>
        <a href="<?php echo BASE_URL; ?>views/admin/custom_requests.php">Open requests</a>
    </div>
    <?php if (!array_sum($pipeline)): ?>
        <p class="admin-empty">No custom requests yet.</p>
    <?php else: ?>
        <div class="hm-chart"><canvas id="pipelineChart" role="img" aria-label="Custom requests by status"></canvas></div>
        <?php analytics_table($pipelineRows, ['label' => 'Status', 'requests' => 'Requests']); ?>
    <?php endif; ?>
</section>

<section class="admin-card">
    <div class="admin-card-header">
        <h2>Recent orders</h2>
        <a href="<?php echo BASE_URL; ?>views/admin/orders.php">View all</a>
    </div>
    <?php if (!$recentOrders): ?>
        <p class="admin-empty">No orders in this period.</p>
    <?php else: ?>
        <div class="admin-table-container">
            <table class="admin-table">
                <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>How</th><th>Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td><?php echo e(hm_order_number($order)); ?></td>
                            <td><?php echo e($order['customer_name']); ?></td>
                            <td><?php echo e(date('j M Y', strtotime($order['order_date']))); ?></td>
                            <td><?php echo e(hm_fulfilment_label($order)); ?></td>
                            <td><?php echo e(hm_money($order['total_amount'])); ?></td>
                            <td><span class="<?php echo hm_order_status_class($order['order_status']); ?>"><?php echo e(hm_order_status_label($order['order_status'], $order)); ?></span></td>
                            <td><a href="<?php echo BASE_URL; ?>views/admin/order_view.php?id=<?php echo (int) $order['order_id']; ?>">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<style>
.an-stats { grid-template-columns: 1.4fr repeat(4, minmax(0, 1fr)); }
.an-stats .admin-stat-card small { display: block; margin-top: 6px; font-size: 12.5px; color: var(--brand-grey); }
.an-stats .admin-stat-card strong { font-size: clamp(20px, 1.7vw, 26px); overflow-wrap: anywhere; }
.an-hero strong { color: var(--brand-primary-deep); }
.hm-chart--short { height: 180px; }
.an-table { margin-top: 12px; }
.an-table summary { cursor: pointer; font-size: 13px; font-weight: 600; color: var(--brand-primary-deep); }
.an-table .admin-table-container { margin-top: 10px; }
@media (max-width: 1100px) { .an-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } .an-hero { grid-column: 1 / -1; } }
</style>

<script src="<?php echo BASE_URL; ?>js/vendor/chart.umd.min.js"></script>
<script <?php echo hm_nonce_attr(); ?>>
(document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve()).then(function () {
    if (typeof Chart === 'undefined') { return; }

    var mark = '#2E5E4E';
    var markHover = '#234A3D';
    var ink = '#262624';
    var muted = '#666A67';
    var grid = '#ECEFEC';

    Chart.defaults.font.family = "'Inter', 'Segoe UI', sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = muted;
    Chart.defaults.plugins.legend.display = false;
    Chart.defaults.plugins.tooltip.backgroundColor = ink;
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.cornerRadius = 8;
    Chart.defaults.plugins.tooltip.displayColors = false;
    Chart.defaults.layout.padding = { left: 4, right: 8 };

    function money(value) {
        return 'GH₵' + Number(value).toLocaleString('en-GH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    function shortMoney(value) {
        return 'GH₵' + Number(value).toLocaleString('en-GH', { notation: 'compact', maximumFractionDigits: 1 });
    }
    function make(id, config) {
        var canvas = document.getElementById(id);
        return canvas ? new Chart(canvas, config) : null;
    }

    function hbar(id, rows, labelKey, valueKey, isMoney, unit) {
        make(id, {
            type: 'bar',
            data: {
                labels: rows.map(function (r) { return r[labelKey]; }),
                datasets: [{
                    data: rows.map(function (r) { return Number(r[valueKey]); }),
                    backgroundColor: mark,
                    hoverBackgroundColor: markHover,
                    borderRadius: { topRight: 4, bottomRight: 4 },
                    borderSkipped: 'start',
                    maxBarThickness: 22
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: { callbacks: { label: function (c) { return isMoney ? money(c.raw) : c.raw + ' ' + unit + (c.raw === 1 ? '' : 's'); } } }
                },
                scales: {
                    x: { beginAtZero: true, grid: { color: grid }, border: { display: false },
                         ticks: { precision: 0, maxTicksLimit: 5, maxRotation: 0, callback: function (v) { return isMoney ? shortMoney(v) : v; } } },
                    y: { grid: { display: false }, ticks: { color: ink } }
                }
            }
        });
    }

    var income = <?php echo analytics_json($income); ?>;
    make('incomeChart', {
        type: 'bar',
        data: {
            labels: income.map(function (p) { return p.label; }),
            datasets: [{
                data: income.map(function (p) { return p.shop + p.custom; }),
                backgroundColor: mark,
                hoverBackgroundColor: markHover,
                borderRadius: { topLeft: 4, topRight: 4 },
                borderSkipped: 'start',
                maxBarThickness: 28
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function (c) {
                            var p = income[c.dataIndex];
                            return ['Total ' + money(p.shop + p.custom), 'Shop ' + money(p.shop), 'Custom ' + money(p.custom)];
                        }
                    }
                }
            },
            scales: {
                y: { beginAtZero: true, grid: { color: grid }, border: { display: false }, ticks: { maxTicksLimit: 6, callback: shortMoney } },
                x: { grid: { display: false }, ticks: { maxTicksLimit: 10, autoSkip: true, maxRotation: 0 } }
            }
        }
    });

    hbar('sourceChart', <?php echo analytics_json($sources); ?>, 'label', 'amount', true);
    hbar('productsChart', <?php echo analytics_json($topProducts); ?>, 'label', 'units', false, 'unit');
    hbar('categoryChart', <?php echo analytics_json($categories); ?>, 'label', 'sales', true);
    hbar('fulfilmentChart', <?php echo analytics_json($fulfilment); ?>, 'label', 'orders', false, 'order');
    hbar('areaChart', <?php echo analytics_json($areas); ?>, 'label', 'orders', false, 'order');
    hbar('methodChart', <?php echo analytics_json($methods); ?>, 'label', 'amount', true);
    hbar('pipelineChart', <?php echo analytics_json($pipelineRows); ?>, 'label', 'requests', false, 'request');
});
</script>

<?php require_once __DIR__ . '/../layout/admin_footer.php'; ?>
