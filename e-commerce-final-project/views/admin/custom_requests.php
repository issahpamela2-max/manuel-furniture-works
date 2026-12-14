<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomRequestController.php';

require_admin();

$controller = new CustomRequestController();
$status = (string) ($_GET['status'] ?? '');
$requests = $controller->getAllRequests($status);
$counts = $controller->countByStatus();
$total = array_sum($counts);

$pageTitle = 'Custom requests';
require_once __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-page-header">
    <div>
        <h1>Custom requests</h1>
        <p>Bespoke pieces customers have asked for. Send a quote, take the <?php echo e(hm_custom_rate_label()); ?> deposit and track production.</p>
    </div>
</div>

<nav class="cr-filters" aria-label="Filter by status">
    <a class="<?php echo $status === '' ? 'is-active' : ''; ?>" href="?">All <span><?php echo $total; ?></span></a>
    <?php foreach (HM_CUSTOM_STATUSES as $key => $label): ?>
        <?php if (!empty($counts[$key]) || $status === $key): ?>
            <a class="<?php echo $status === $key ? 'is-active' : ''; ?>" href="?status=<?php echo e($key); ?>"><?php echo e($label); ?> <span><?php echo (int) ($counts[$key] ?? 0); ?></span></a>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>

<section class="admin-card">
    <?php if (!$requests): ?>
        <p class="admin-empty"><?php echo $status === '' ? 'No custom requests yet. They appear here when customers send one from the Custom furniture page.' : 'No requests with this status.'; ?></p>
    <?php else: ?>
        <div class="admin-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Customer</th>
                        <th>Piece</th>
                        <th>Sent</th>
                        <th>Quote</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $request): ?>
                        <?php $url = BASE_URL . 'views/admin/custom_request.php?id=' . (int) $request['request_id']; ?>
                        <tr>
                            <td><?php echo e(hm_custom_number($request)); ?></td>
                            <td>
                                <strong><?php echo e($request['customer_name']); ?></strong><br>
                                <span class="admin-muted"><?php echo e($request['contact_phone']); ?></span>
                            </td>
                            <td><?php echo e($request['furniture_type']); ?><?php echo (int) $request['quantity'] > 1 ? ' × ' . (int) $request['quantity'] : ''; ?></td>
                            <td><?php echo e(date('j M Y', strtotime($request['created_at']))); ?></td>
                            <td><?php echo $request['quote_total'] !== null ? e(hm_money($request['quote_total'])) : '—'; ?></td>
                            <td><span class="<?php echo hm_custom_status_class($request['status']); ?>"><?php echo e(hm_custom_status_label($request['status'])); ?></span></td>
                            <td><a class="admin-btn admin-btn-secondary" href="<?php echo $url; ?>"><?php echo $request['status'] === 'submitted' ? 'Review' : 'Open'; ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<style>
.cr-filters { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 16px; }
.cr-filters a { display: inline-flex; align-items: center; gap: 8px; padding: 7px 14px; border-radius: 999px; border: 1px solid var(--brand-line); background: var(--brand-white); color: var(--brand-charcoal); font-size: 13.5px; font-weight: 500; text-decoration: none; }
.cr-filters a span { min-width: 20px; padding: 1px 7px; border-radius: 999px; background: var(--brand-stone); font-size: 12px; text-align: center; }
.cr-filters a.is-active { background: var(--brand-primary); border-color: var(--brand-primary); color: var(--brand-white); }
.cr-filters a.is-active span { background: rgba(255, 255, 255, .25); }
</style>

<?php require_once __DIR__ . '/../layout/admin_footer.php'; ?>
