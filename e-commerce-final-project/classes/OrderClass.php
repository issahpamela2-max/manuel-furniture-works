<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/db_class.php';

class OrderClass extends Database
{

    public function createOrder(
        $customerId,
        $items,
        $delivery,
        $subtotal,
        $deliveryFee,
        $total,
        $promo = null
    ) {
        if (empty($items)) {
            return false;
        }

        $promoCode = $promo['code'] ?? null;
        $discount = (float) ($promo['discount'] ?? 0);

        $this->conn->begin_transaction();

        try {
            $invoiceNo = 0;
            $orderDate = date('Y-m-d');
            $orderStatus = 'pending';
            $paymentStatus = 'pending';

            $notes = trim($delivery['notes'] ?? '');
            if ($notes === '') {
                $notes = null;
            }

            $deliveryName = $delivery['name'];
            $deliveryPhone = $delivery['phone'];
            $deliveryCity = $delivery['city'];
            $deliveryAddress = $delivery['address'];
            $deliveryAreaId = isset($delivery['area_id']) ? (int) $delivery['area_id'] : null;
            $fulfilment = ($delivery['fulfilment'] ?? 'delivery') === 'pickup' ? 'pickup' : 'delivery';
            $now = date('Y-m-d H:i:s');

            $sql = "INSERT INTO hm_orders
                    (
                        customer_id,
                        invoice_no,
                        order_date,
                        order_status,
                        fulfilment,
                        delivery_name,
                        delivery_phone,
                        delivery_city,
                        delivery_address,
                        delivery_notes,
                        subtotal,
                        delivery_fee,
                        promo_code,
                        discount_amount,
                        total_amount,
                        payment_status,
                        delivery_area_id,
                        status_updated_at
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->conn->prepare($sql);

            $stmt->bind_param(
                "iissssssssddsddsis",
                $customerId,
                $invoiceNo,
                $orderDate,
                $orderStatus,
                $fulfilment,
                $deliveryName,
                $deliveryPhone,
                $deliveryCity,
                $deliveryAddress,
                $notes,
                $subtotal,
                $deliveryFee,
                $promoCode,
                $discount,
                $total,
                $paymentStatus,
                $deliveryAreaId,
                $now
            );

            if (!$stmt->execute()) {
                throw new Exception('Could not create the order.');
            }

            $orderId = (int) $this->conn->insert_id;
            $stmt->close();

            $stmt = $this->conn->prepare(
                "UPDATE hm_orders SET invoice_no = ? WHERE order_id = ?"
            );
            $stmt->bind_param("ii", $orderId, $orderId);
            $stmt->execute();
            $stmt->close();

            $detailSql = "INSERT INTO hm_orderdetails (order_id, product_id, size_id, product_title, option_label, qty, unit_price)
                          VALUES (?, ?, ?, ?, ?, ?, ?)";
            $detailStmt = $this->conn->prepare($detailSql);

            foreach ($items as $item) {
                $productId = (int) $item['p_id'];
                $sizeId = (int) ($item['size_id'] ?? 0);
                $qty = (int) $item['qty'];
                $unitPrice = (float) $item['product_price'];
                $title = (string) ($item['product_title'] ?? '');
                $option = !empty($item['size_name']) ? (string) $item['size_name'] : null;

                $detailStmt->bind_param("iiissid", $orderId, $productId, $sizeId, $title, $option, $qty, $unitPrice);

                if (!$detailStmt->execute()) {
                    throw new Exception('Could not save an order item.');
                }
            }

            $detailStmt->close();

            $this->logStatus($orderId, 'pending');

            $this->conn->commit();

            return $orderId;
        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log('Order creation failed: ' . $e->getMessage());

            return false;
        }
    }

    public function getOrderById($orderId)
    {
        $sql = "SELECT * FROM hm_orders WHERE order_id = ? LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $orderId);
        $stmt->execute();

        $result = $stmt->get_result();
        $order = $result->num_rows === 1 ? $result->fetch_assoc() : false;

        $stmt->close();

        return $order;
    }

    public function getAllOrders()
    {
        $sql = "SELECT
                    o.*,
                    c.customer_name,
                    c.customer_email,
                    c.customer_contact
                FROM hm_orders AS o
                INNER JOIN hm_customer AS c
                    ON o.customer_id = c.customer_id
                ORDER BY o.order_id DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $orders;
    }

    public function getOrderCount()
    {
        $sql = "SELECT COUNT(*) AS total FROM hm_orders";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return (int) ($row['total'] ?? 0);
    }

    public function getPaidOrderCount()
    {
        $sql = "SELECT COUNT(*) AS total
                FROM hm_orders
                WHERE payment_status = 'paid'";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return (int) ($row['total'] ?? 0);
    }

    public function getOrderWithCustomer($orderId)
    {
        $orderId = (int) $orderId;

        $sql = "SELECT
                    o.*,
                    c.customer_name,
                    c.customer_email,
                    c.customer_contact,
                    c.customer_city AS customer_city,
                    c.customer_status
                FROM hm_orders AS o
                INNER JOIN hm_customer AS c
                    ON o.customer_id = c.customer_id
                WHERE o.order_id = ?
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $orderId);
        $stmt->execute();

        $result = $stmt->get_result();
        $order = $result->num_rows === 1 ? $result->fetch_assoc() : false;

        $stmt->close();

        return $order;
    }

    public function getOrderForCustomer($orderId, $customerId)
    {
        $sql = "SELECT *
                FROM hm_orders
                WHERE order_id = ? AND customer_id = ?
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $orderId, $customerId);
        $stmt->execute();

        $result = $stmt->get_result();
        $order = $result->num_rows === 1 ? $result->fetch_assoc() : false;

        $stmt->close();

        return $order;
    }

    public function getOrderByReference($reference)
    {
        $sql = "SELECT *
                FROM hm_orders
                WHERE payment_reference = ?
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $reference);
        $stmt->execute();

        $result = $stmt->get_result();
        $order = $result->num_rows === 1 ? $result->fetch_assoc() : false;

        $stmt->close();

        return $order;
    }

    public function getOrderItems($orderId)
    {
        $sql = "SELECT
                    orderdetails.product_id,
                    orderdetails.size_id,
                    orderdetails.qty,
                    COALESCE(orderdetails.product_title, products.product_title) AS product_title,
                    COALESCE(orderdetails.unit_price, products.product_price) AS product_price,
                    products.product_image,
                    COALESCE(orderdetails.option_label, sizes.size_name) AS size_name,
                    sizes.option_type
                FROM hm_orderdetails orderdetails
                LEFT JOIN hm_products products
                    ON orderdetails.product_id = products.product_id
                LEFT JOIN hm_product_sizes sizes
                    ON sizes.size_id = orderdetails.size_id
                WHERE orderdetails.order_id = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $orderId);
        $stmt->execute();

        $result = $stmt->get_result();
        $items = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $items;
    }

    public function setPaymentReference($orderId, $reference)
    {
        $sql = "UPDATE hm_orders
                SET payment_reference = ?
                WHERE order_id = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("si", $reference, $orderId);

        $success = $stmt->execute();

        $stmt->close();

        return $success;
    }

    public function markPaid($orderId, $reference, $channel, $paidAt)
    {
        $order = $this->getOrderById($orderId);

        if ($order === false) {
            return false;
        }

        if ($order['payment_status'] === 'paid') {
            return 'already';
        }

        $paidAt = $paidAt !== null && $paidAt !== ''
            ? $paidAt
            : date('Y-m-d H:i:s');

        $paymentDate = date('Y-m-d', strtotime($paidAt));

        $amount = $order['total_amount'];
        $orderCustomerId = $order['customer_id'];
        $currency = PAYSTACK_CURRENCY;

        $this->conn->begin_transaction();

        try {
            $stmt = $this->conn->prepare(
                "UPDATE hm_orders
                 SET payment_status = 'paid',
                     order_status = 'paid',
                     paid_at = ?,
                     status_updated_at = NOW()
                 WHERE order_id = ? AND payment_status <> 'paid'"
            );
            $stmt->bind_param("si", $paidAt, $orderId);
            $stmt->execute();
            $firstTime = $stmt->affected_rows === 1;
            $stmt->close();

            if (!$firstTime) {
                $this->conn->rollback();
                return 'already';
            }

            $this->logStatus($orderId, 'paid', $paidAt);

            $sql = "INSERT INTO hm_payment
                    (
                        amt,
                        customer_id,
                        order_id,
                        currency,
                        reference,
                        status,
                        channel,
                        paid_at,
                        payment_date
                    )
                    VALUES (?, ?, ?, ?, ?, 'success', ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                        amt = VALUES(amt),
                        status = 'success',
                        channel = VALUES(channel),
                        paid_at = VALUES(paid_at)";

            $stmt = $this->conn->prepare($sql);

            $stmt->bind_param(
                "diisssss",
                $amount,
                $orderCustomerId,
                $orderId,
                $currency,
                $reference,
                $channel,
                $paidAt,
                $paymentDate
            );

            $stmt->execute();
            $stmt->close();

            $this->conn->commit();

            return 'new';
        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log('Payment recording failed: ' . $e->getMessage());

            return false;
        }
    }

    public function markFailed($orderId, $reference)
    {
        $order = $this->getOrderById($orderId);

        if ($order === false) {
            return false;
        }

        if ($order['payment_status'] === 'paid') {
            return true;
        }

        $paymentDate = date('Y-m-d');

        $amount = $order['total_amount'];
        $orderCustomerId = $order['customer_id'];
        $currency = PAYSTACK_CURRENCY;

        $this->conn->begin_transaction();

        try {
            $stmt = $this->conn->prepare(
                "UPDATE hm_orders
                 SET payment_status = 'failed',
                     order_status = 'failed',
                     status_updated_at = NOW()
                 WHERE order_id = ? AND payment_status <> 'paid'"
            );
            $stmt->bind_param("i", $orderId);
            $stmt->execute();
            $failedNow = $stmt->affected_rows === 1 && $order['order_status'] !== 'failed';
            $stmt->close();

            if ($failedNow) {
                $this->logStatus($orderId, 'failed');
            }

            $sql = "INSERT INTO hm_payment
                    (
                        amt,
                        customer_id,
                        order_id,
                        currency,
                        reference,
                        status,
                        payment_date
                    )
                    VALUES (?, ?, ?, ?, ?, 'failed', ?)
                    ON DUPLICATE KEY UPDATE
                        status = 'failed'";

            $stmt = $this->conn->prepare($sql);

            $stmt->bind_param(
                "diisss",
                $amount,
                $orderCustomerId,
                $orderId,
                $currency,
                $reference,
                $paymentDate
            );

            $stmt->execute();
            $stmt->close();

            $this->conn->commit();

            return true;
        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log('Failed payment recording failed: ' . $e->getMessage());

            return false;
        }
    }

    public function expirePending($hours, $momoHours)
    {
        $hours = max(1, (int) $hours);
        $momoHours = max(1, (int) $momoHours);
        $stmt = $this->conn->prepare(
            "SELECT order_id FROM hm_orders
             WHERE order_status = 'pending' AND payment_status NOT IN ('paid', 'submitted')
               AND created_at < (NOW() - INTERVAL IF(payment_method = 'momo', ?, ?) HOUR)"
        );
        $stmt->bind_param("ii", $momoHours, $hours);
        $stmt->execute();
        $ids = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'order_id');
        $stmt->close();

        $closed = [];
        $update = $this->conn->prepare(
            "UPDATE hm_orders SET order_status = 'failed', payment_status = 'failed', status_updated_at = NOW()
             WHERE order_id = ? AND order_status = 'pending' AND payment_status NOT IN ('paid', 'submitted')"
        );
        foreach ($ids as $id) {
            $id = (int) $id;
            $update->bind_param("i", $id);
            $update->execute();
            if ($update->affected_rows === 1) {
                $this->logStatus($id, 'failed');
                $closed[] = $id;
            }
        }
        $update->close();

        return $closed;
    }

    public function setMomoMethod($orderId, $reference)
    {
        $stmt = $this->conn->prepare(
            "UPDATE hm_orders SET payment_method = 'momo', payment_reference = ? WHERE order_id = ?"
        );
        $stmt->bind_param("si", $reference, $orderId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function submitMomo($orderId, $customerId, $txnId, $payerPhone)
    {
        $stmt = $this->conn->prepare(
            "UPDATE hm_orders
             SET momo_txn_id = ?, momo_payer_phone = ?, momo_submitted_at = NOW(), payment_status = 'submitted'
             WHERE order_id = ? AND customer_id = ? AND payment_method = 'momo'
               AND order_status = 'pending' AND payment_status = 'pending'"
        );
        $stmt->bind_param("ssii", $txnId, $payerPhone, $orderId, $customerId);
        try {
            $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            $stmt->close();
            return $e->getCode() === 1062 ? 'duplicate' : false;
        }
        if ($stmt->errno === 1062) {
            $stmt->close();
            return 'duplicate';
        }
        $ok = $stmt->affected_rows === 1;
        $stmt->close();
        return $ok ? 'ok' : false;
    }

    public function momoTxnUsed($txnId, $exceptOrderId = 0)
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM hm_orders WHERE momo_txn_id = ? AND order_id <> ?");
        $stmt->bind_param("si", $txnId, $exceptOrderId);
        $stmt->execute();
        $used = (bool) $stmt->get_result()->fetch_row();
        $stmt->close();
        return $used;
    }

    public function rejectMomo($orderId)
    {
        $stmt = $this->conn->prepare(
            "UPDATE hm_orders
             SET payment_status = 'pending', momo_txn_id = NULL, momo_payer_phone = NULL, momo_submitted_at = NULL
             WHERE order_id = ? AND payment_method = 'momo' AND order_status = 'pending' AND payment_status = 'submitted'"
        );
        $stmt->bind_param("i", $orderId);
        $stmt->execute();
        $ok = $stmt->affected_rows === 1;
        $stmt->close();
        return $ok;
    }

    public function getMomoToConfirm()
    {
        $result = $this->conn->query(
            "SELECT o.*, c.customer_name, c.customer_email
             FROM hm_orders o
             INNER JOIN hm_customer c ON c.customer_id = o.customer_id
             WHERE o.payment_method = 'momo' AND o.order_status = 'pending' AND o.payment_status = 'submitted'
             ORDER BY o.momo_submitted_at"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getOrdersForCustomer($customerId)
    {
        $stmt = $this->conn->prepare(
            "SELECT o.*,
                    (SELECT COALESCE(SUM(d.qty), 0) FROM hm_orderdetails d WHERE d.order_id = o.order_id) AS item_count
             FROM hm_orders o
             WHERE o.customer_id = ?
             ORDER BY o.order_id DESC"
        );
        $stmt->bind_param("i", $customerId);
        $stmt->execute();
        $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $orders;
    }

    public function updateStatus($orderId, $newStatus)
    {
        $order = $this->getOrderById($orderId);
        if (!$order) {
            return false;
        }

        $current = $order['order_status'];
        if (!in_array($newStatus, hm_order_next_statuses($order), true)) {
            return false;
        }

        $stmt = $this->conn->prepare(
            "UPDATE hm_orders SET order_status = ?, status_updated_at = NOW()
             WHERE order_id = ? AND order_status = ?"
        );
        $stmt->bind_param("sis", $newStatus, $orderId, $current);
        $stmt->execute();
        $changed = $stmt->affected_rows === 1;
        $stmt->close();

        if ($changed) {
            $this->logStatus($orderId, $newStatus);
        }

        return $changed;
    }

    public function logStatus($orderId, $status, $when = null)
    {
        $when = $when ?: date('Y-m-d H:i:s');
        $stmt = $this->conn->prepare(
            "INSERT INTO hm_order_status_history (order_id, status, changed_at) VALUES (?, ?, ?)"
        );
        $orderId = (int) $orderId;
        $stmt->bind_param("iss", $orderId, $status, $when);
        $stmt->execute();
        $stmt->close();
    }

    public function getStatusHistory($orderId)
    {
        $stmt = $this->conn->prepare(
            "SELECT status, changed_at FROM hm_order_status_history WHERE order_id = ? ORDER BY changed_at, history_id"
        );
        $orderId = (int) $orderId;
        $stmt->bind_param("i", $orderId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }
}
