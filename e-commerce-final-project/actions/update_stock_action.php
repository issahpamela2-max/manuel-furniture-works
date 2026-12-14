<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/StockController.php';

require_admin();

$back = BASE_URL . 'views/admin/inventory.php';
parse_str((string) ($_POST['back'] ?? ''), $filter);
$filter = array_intersect_key($filter, ['show' => 1, 'q' => 1]);
if ($filter) {
    $back .= '?' . http_build_query($filter);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_array($_POST['stock'] ?? null)) {
    redirect($back);
}

$result = (new StockController())->saveCounts($_POST['stock']);
$saved = $result['saved'];
$invalid = $result['invalid'];

$count = function ($n, $word) {
    return $n . ' ' . $word . ($n === 1 ? ' was' : 's were');
};

if ($invalid) {
    $message = $count($invalid, 'value') . ' not saved: stock must be a whole number from 0 to 100,000 (or the product was removed).';
    if ($saved) {
        $message .= ' ' . $count($saved, 'other change') . ' saved.';
    }
    $_SESSION['error'] = $message;
} elseif ($saved) {
    $_SESSION['success'] = 'Stock updated for ' . $saved . ' item' . ($saved === 1 ? '' : 's') . '.';
} else {
    $_SESSION['success'] = 'No stock numbers changed.';
}
redirect($back);
