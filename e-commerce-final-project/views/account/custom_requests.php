<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomRequestController.php';

require_customer();

$requests = (new CustomRequestController())->getRequestsForCustomer(get_customer_id());

$pageTitle = 'My custom requests';
require_once __DIR__ . '/../layout/header.php';
?>

<main class="hm-account ac-shell" id="main-content">
    <?php $accountPage = 'custom'; require __DIR__ . '/../layout/account_menu.php'; ?>
    <div class="ac-content">

    <div class="hm-account-head">
        <div>
            <h1>My custom requests</h1>
            <p>Pieces we're quoting or making for you.</p>
        </div>
        <a class="hm-button hm-button--small" href="<?php echo BASE_URL; ?>views/custom_request.php">New request</a>
    </div>

    <section class="hm-panel">
        <?php if (!$requests): ?>
            <p class="hm-empty">You have not asked for a custom piece yet.</p>
            <p><a class="hm-button hm-button--small" href="<?php echo BASE_URL; ?>views/custom_request.php">Request a custom piece</a></p>
        <?php else: ?>
            <div class="hm-table-wrap">
                <table class="hm-table">
                    <thead>
                        <tr>
                            <th scope="col">Request</th>
                            <th scope="col">Piece</th>
                            <th scope="col">Sent</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="is-right">Quote</th>
                            <th scope="col"><span class="visually-hidden">View</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $request): ?>
                            <?php $url = BASE_URL . 'views/account/custom_request.php?id=' . (int) $request['request_id']; ?>
                            <tr>
                                <td><a class="hm-link" href="<?php echo $url; ?>"><?php echo e(hm_custom_number($request)); ?></a></td>
                                <td><?php echo e($request['furniture_type']); ?><?php echo (int) $request['quantity'] > 1 ? ' × ' . (int) $request['quantity'] : ''; ?></td>
                                <td><?php echo e(date('j M Y', strtotime($request['created_at']))); ?></td>
                                <td><span class="<?php echo hm_custom_status_class($request['status']); ?>"><?php echo e(hm_custom_status_label($request['status'])); ?></span></td>
                                <td class="is-right"><?php echo $request['quote_total'] !== null ? e(hm_money($request['quote_total'])) : '—'; ?></td>
                                <td class="is-right"><a class="hm-link" href="<?php echo $url; ?>">View</a></td>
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
