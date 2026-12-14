<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../controllers/PromoController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_customer()) {
    hm_json(['ok' => false, 'message' => 'Please sign in to use a promo code.'], 403);
}

$subtotal = 0.0;
foreach ((new CartController())->getCartItems(get_customer_id()) as $item) {
    $subtotal += (int) $item['qty'] * (float) $item['product_price'];
}

$result = (new PromoController())->evaluate($_POST['promo_code'] ?? '', $subtotal);

if (is_string($result)) {
    hm_json(['ok' => false, 'message' => $result], 422);
}

hm_json([
    'ok' => true,
    'code' => $result['code'],
    'discount' => number_format($result['discount'], 2, '.', ''),
    'label' => hm_money($result['discount']),
    'message' => 'Code ' . $result['code'] . ' applied: ' . hm_money($result['discount']) . ' off.',
]);
