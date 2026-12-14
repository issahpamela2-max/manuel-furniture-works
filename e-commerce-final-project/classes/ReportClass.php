<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/db_class.php';

class ReportClass extends Database
{

    private function rows($sql, $types = '', array $params = [])
    {
        $stmt = $this->conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    private function row($sql, $types = '', array $params = [])
    {
        return $this->rows($sql, $types, $params)[0] ?? [];
    }

    public function shopSummary($start, $end)
    {
        return $this->row(
            "SELECT
                COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_amount END), 0) AS revenue,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN subtotal - discount_amount END), 0) AS product_sales,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN delivery_fee END), 0) AS delivery_fees,
                COUNT(CASE WHEN payment_status = 'paid' THEN 1 END) AS paid_orders,
                COUNT(CASE WHEN payment_status = 'paid' AND fulfilment = 'pickup' THEN 1 END) AS pickup_orders,
                COUNT(CASE WHEN payment_status = 'paid' AND fulfilment = 'delivery' THEN 1 END) AS delivery_orders,
                COUNT(CASE WHEN payment_status = 'failed' THEN 1 END) AS failed_orders,
                COUNT(*) AS placed_orders
             FROM hm_orders
             WHERE order_date BETWEEN ? AND ?",
            'ss', [$start, $end]
        );
    }

    public function topProducts($start, $end, $limit = 8)
    {
        return $this->rows(
            "SELECT p.product_title AS label, SUM(od.qty) AS units, SUM(od.qty * COALESCE(od.unit_price, p.product_price)) AS sales
             FROM hm_orderdetails od
             INNER JOIN hm_orders o ON o.order_id = od.order_id
             INNER JOIN hm_products p ON p.product_id = od.product_id
             WHERE o.payment_status = 'paid' AND o.order_date BETWEEN ? AND ?
             GROUP BY p.product_id, p.product_title
             ORDER BY units DESC, sales DESC
             LIMIT ?",
            'ssi', [$start, $end, (int) $limit]
        );
    }

    public function categorySales($start, $end)
    {
        return $this->rows(
            "SELECT c.cat_name AS label, SUM(od.qty) AS units, SUM(od.qty * COALESCE(od.unit_price, p.product_price)) AS sales
             FROM hm_orderdetails od
             INNER JOIN hm_orders o ON o.order_id = od.order_id
             INNER JOIN hm_products p ON p.product_id = od.product_id
             INNER JOIN hm_categories c ON c.cat_id = p.product_cat
             WHERE o.payment_status = 'paid' AND o.order_date BETWEEN ? AND ?
             GROUP BY c.cat_id, c.cat_name
             ORDER BY sales DESC",
            'ss', [$start, $end]
        );
    }

    public function ordersByArea($start, $end, $limit = 8)
    {
        return $this->rows(
            "SELECT COALESCE(NULLIF(delivery_city, ''), 'Area not recorded') AS label, COUNT(*) AS orders, SUM(delivery_fee) AS fees
             FROM hm_orders
             WHERE payment_status = 'paid' AND fulfilment = 'delivery' AND order_date BETWEEN ? AND ?
             GROUP BY label
             ORDER BY orders DESC, label
             LIMIT ?",
            'ssi', [$start, $end, (int) $limit]
        );
    }

    public function recentOrders($start, $end, $limit = 6)
    {
        return $this->rows(
            "SELECT o.order_id, o.invoice_no, o.order_date, o.total_amount, o.payment_status, o.order_status, o.fulfilment, c.customer_name
             FROM hm_orders o
             INNER JOIN hm_customer c ON c.customer_id = o.customer_id
             WHERE o.order_date BETWEEN ? AND ?
             ORDER BY o.order_id DESC
             LIMIT ?",
            'ssi', [$start, $end, (int) $limit]
        );
    }

    public function customSummary($start, $end)
    {
        $money = $this->row(
            "SELECT
                COALESCE(SUM(amount), 0) AS received,
                COALESCE(SUM(CASE WHEN stage = 'deposit' THEN amount END), 0) AS deposits,
                COALESCE(SUM(CASE WHEN stage = 'balance' THEN amount END), 0) AS balances
             FROM hm_custom_payments
             WHERE status = 'paid' AND DATE(paid_at) BETWEEN ? AND ?",
            'ss', [$start, $end]
        );
        $requests = $this->row(
            "SELECT
                COUNT(*) AS received,
                COUNT(CASE WHEN quote_total IS NOT NULL THEN 1 END) AS quoted,
                COUNT(CASE WHEN status IN ('awaiting_deposit', 'in_production', 'ready', 'completed') THEN 1 END) AS accepted
             FROM hm_custom_requests
             WHERE DATE(created_at) BETWEEN ? AND ?",
            'ss', [$start, $end]
        );
        return [
            'received' => (float) $money['received'],
            'deposits' => (float) $money['deposits'],
            'balances' => (float) $money['balances'],
            'requests' => (int) $requests['received'],
            'quoted' => (int) $requests['quoted'],
            'accepted' => (int) $requests['accepted'],
        ];
    }

    public function customPipeline()
    {
        $counts = array_fill_keys(array_keys(HM_CUSTOM_STATUSES), 0);
        foreach ($this->rows("SELECT status, COUNT(*) AS n FROM hm_custom_requests GROUP BY status") as $row) {
            $counts[$row['status']] = (int) $row['n'];
        }
        return $counts;
    }

    public function incomeOverTime($start, $end)
    {
        $daily = (strtotime($end) - strtotime($start)) / 86400 <= 62;
        $sqlFormat = $daily ? '%Y-%m-%d' : '%Y-%m';

        $periods = [];
        $cursor = new DateTime($daily ? $start : substr($start, 0, 7) . '-01');
        $last = new DateTime($end);
        while ($cursor <= $last) {
            $key = $cursor->format($daily ? 'Y-m-d' : 'Y-m');
            $periods[$key] = ['key' => $key, 'label' => $cursor->format($daily ? 'j M' : 'M Y'), 'shop' => 0.0, 'custom' => 0.0];
            $cursor->modify($daily ? '+1 day' : '+1 month');
        }

        $shop = $this->rows(
            "SELECT DATE_FORMAT(order_date, '$sqlFormat') AS k, SUM(total_amount) AS amount
             FROM hm_orders WHERE payment_status = 'paid' AND order_date BETWEEN ? AND ? GROUP BY k",
            'ss', [$start, $end]
        );
        $custom = $this->rows(
            "SELECT DATE_FORMAT(paid_at, '$sqlFormat') AS k, SUM(amount) AS amount
             FROM hm_custom_payments WHERE status = 'paid' AND DATE(paid_at) BETWEEN ? AND ? GROUP BY k",
            'ss', [$start, $end]
        );
        foreach ($shop as $row) {
            if (isset($periods[$row['k']])) {
                $periods[$row['k']]['shop'] = (float) $row['amount'];
            }
        }
        foreach ($custom as $row) {
            if (isset($periods[$row['k']])) {
                $periods[$row['k']]['custom'] = (float) $row['amount'];
            }
        }
        return array_values($periods);
    }

    public function paymentMethods($start, $end)
    {
        $rows = $this->rows(
            "SELECT LOWER(COALESCE(NULLIF(channel, ''), 'unknown')) AS method, COUNT(*) AS payments, SUM(amt) AS amount
             FROM hm_payment
             WHERE LOWER(status) = 'success' AND payment_date BETWEEN ? AND ?
             GROUP BY method
             UNION ALL
             SELECT CASE WHEN method = 'in_person' THEN 'in_person' ELSE LOWER(COALESCE(NULLIF(channel, ''), 'unknown')) END,
                    COUNT(*), SUM(amount)
             FROM hm_custom_payments
             WHERE status = 'paid' AND DATE(paid_at) BETWEEN ? AND ?
             GROUP BY 1",
            'ssss', [$start, $end, $start, $end]
        );

        $names = ['card' => 'Card', 'mobile_money' => 'Mobile money', 'bank' => 'Bank', 'bank_transfer' => 'Bank transfer',
            'ussd' => 'USSD', 'in_person' => 'In person (workshop)', 'unknown' => 'Not recorded'];
        $methods = [];
        foreach ($rows as $row) {
            $label = $names[$row['method']] ?? ucwords(str_replace('_', ' ', $row['method']));
            $methods[$label]['label'] = $label;
            $methods[$label]['payments'] = ($methods[$label]['payments'] ?? 0) + (int) $row['payments'];
            $methods[$label]['amount'] = ($methods[$label]['amount'] ?? 0) + (float) $row['amount'];
        }
        usort($methods, function ($a, $b) { return $b['amount'] <=> $a['amount']; });
        return $methods;
    }

    public function attention()
    {
        $orders = $this->row(
            "SELECT
                COUNT(CASE WHEN order_status = 'paid' THEN 1 END) AS to_prepare,
                COUNT(CASE WHEN order_status = 'processing' AND fulfilment = 'delivery' THEN 1 END) AS to_dispatch,
                COUNT(CASE WHEN order_status = 'processing' AND fulfilment = 'pickup' THEN 1 END) AS to_ready,
                COUNT(CASE WHEN order_status = 'out_for_delivery' THEN 1 END) AS on_the_road,
                COUNT(CASE WHEN order_status = 'ready_for_pickup' THEN 1 END) AS awaiting_collection
             FROM hm_orders"
        );
        $custom = $this->row(
            "SELECT
                COUNT(CASE WHEN status IN ('submitted', 'under_review') THEN 1 END) AS to_quote,
                COUNT(CASE WHEN status = 'awaiting_deposit' THEN 1 END) AS awaiting_deposit,
                COUNT(CASE WHEN status = 'in_production' THEN 1 END) AS in_production,
                COUNT(CASE WHEN status = 'ready' THEN 1 END) AS ready
             FROM hm_custom_requests"
        );
        return array_map('intval', $orders + $custom);
    }

    public function salesLines($start, $end)
    {
        return $this->rows(
            "SELECT * FROM (
                SELECT o.order_date AS date, 'Shop order' AS type, CONCAT('HM-', LPAD(IF(o.invoice_no > 0, o.invoice_no, o.order_id), 6, '0')) AS number,
                       c.customer_name AS customer, IF(o.fulfilment = 'pickup', 'Pickup', CONCAT('Delivery: ', o.delivery_city)) AS detail,
                       o.subtotal - o.discount_amount AS goods, o.delivery_fee AS delivery, o.total_amount AS amount, COALESCE(p.channel, '') AS method, o.payment_reference AS reference
                FROM hm_orders o
                INNER JOIN hm_customer c ON c.customer_id = o.customer_id
                LEFT JOIN hm_payment p ON p.order_id = o.order_id AND LOWER(p.status) = 'success'
                WHERE o.payment_status = 'paid' AND o.order_date BETWEEN ? AND ?
                UNION ALL
                SELECT DATE(cp.paid_at), CONCAT('Custom ', cp.stage), CONCAT('CR-', LPAD(r.request_id, 6, '0')),
                       c.customer_name, r.furniture_type, NULL, NULL, cp.amount,
                       IF(cp.method = 'in_person', 'in person', COALESCE(cp.channel, 'online')), COALESCE(cp.reference, '')
                FROM hm_custom_payments cp
                INNER JOIN hm_custom_requests r ON r.request_id = cp.request_id
                INNER JOIN hm_customer c ON c.customer_id = r.customer_id
                WHERE cp.status = 'paid' AND DATE(cp.paid_at) BETWEEN ? AND ?
             ) sales
             ORDER BY date, number",
            'ssss', [$start, $end, $start, $end]
        );
    }
}
