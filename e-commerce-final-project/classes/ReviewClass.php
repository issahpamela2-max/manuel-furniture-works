<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/db_class.php';

class ReviewClass extends Database
{
    public function hasBought($customerId, $productId)
    {
        $stmt = $this->conn->prepare(
            "SELECT 1 FROM hm_orders o
             JOIN hm_orderdetails d ON d.order_id = o.order_id
             WHERE o.customer_id = ? AND d.product_id = ?
               AND o.payment_status = 'paid' AND o.order_status <> 'cancelled'
             LIMIT 1"
        );
        $stmt->bind_param("ii", $customerId, $productId);
        $stmt->execute();
        $found = (bool) $stmt->get_result()->fetch_row();
        $stmt->close();
        return $found;
    }

    public function getOwn($customerId, $productId)
    {
        $stmt = $this->conn->prepare("SELECT * FROM hm_reviews WHERE customer_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $customerId, $productId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    public function save($customerId, $productId, $rating, $title, $body)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO hm_reviews (product_id, customer_id, rating, title, body, status)
             VALUES (?, ?, ?, ?, ?, 'pending')
             ON DUPLICATE KEY UPDATE rating = VALUES(rating), title = VALUES(title),
                 body = VALUES(body), status = 'pending', admin_reply = NULL"
        );
        $stmt->bind_param("iiiss", $productId, $customerId, $rating, $title, $body);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function getApproved($productId)
    {
        $stmt = $this->conn->prepare(
            "SELECT r.review_id, r.rating, r.title, r.body, r.admin_reply, r.created_at, c.customer_name, c.customer_city
             FROM hm_reviews r
             JOIN hm_customer c ON c.customer_id = r.customer_id
             WHERE r.product_id = ? AND r.status = 'approved'
             ORDER BY r.created_at DESC"
        );
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getSummaries(array $productIds)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $productIds))));
        if (!$ids) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->conn->prepare(
            "SELECT product_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
             FROM hm_reviews
             WHERE status = 'approved' AND product_id IN ($marks)
             GROUP BY product_id"
        );
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        $out = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            $out[(int) $row['product_id']] = ['avg' => (float) $row['avg_rating'], 'count' => (int) $row['review_count']];
        }
        $stmt->close();
        return $out;
    }

    public function getStarCounts($productId)
    {
        $stmt = $this->conn->prepare(
            "SELECT rating, COUNT(*) AS n FROM hm_reviews
             WHERE product_id = ? AND status = 'approved' GROUP BY rating"
        );
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            $counts[(int) $row['rating']] = (int) $row['n'];
        }
        $stmt->close();
        return $counts;
    }

    public function getRecentApproved($limit)
    {
        $stmt = $this->conn->prepare(
            "SELECT r.rating, r.title, r.body, r.created_at, c.customer_name, c.customer_city, p.product_id, p.product_title
             FROM hm_reviews r
             JOIN hm_customer c ON c.customer_id = r.customer_id
             JOIN hm_products p ON p.product_id = r.product_id
             WHERE r.status = 'approved' AND r.rating >= 4
             ORDER BY r.created_at DESC
             LIMIT ?"
        );
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getAll($status = '')
    {
        $sql = "SELECT r.*, p.product_title, c.customer_name, c.customer_email
                FROM hm_reviews r
                JOIN hm_products p ON p.product_id = r.product_id
                JOIN hm_customer c ON c.customer_id = r.customer_id"
            . ($status !== '' ? " WHERE r.status = ?" : "")
            . " ORDER BY FIELD(r.status, 'pending', 'approved', 'hidden'), r.updated_at DESC";
        $stmt = $this->conn->prepare($sql);
        if ($status !== '') {
            $stmt->bind_param("s", $status);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function countByStatus()
    {
        $result = $this->conn->query("SELECT status, COUNT(*) AS n FROM hm_reviews GROUP BY status");
        $counts = ['pending' => 0, 'approved' => 0, 'hidden' => 0];
        foreach ($result->fetch_all(MYSQLI_ASSOC) as $row) {
            $counts[$row['status']] = (int) $row['n'];
        }
        return $counts;
    }

    public function setStatus($reviewId, $status)
    {
        $stmt = $this->conn->prepare("UPDATE hm_reviews SET status = ? WHERE review_id = ?");
        $stmt->bind_param("si", $status, $reviewId);
        $stmt->execute();
        $changed = $stmt->affected_rows >= 0;
        $stmt->close();
        return $changed;
    }

    public function setReply($reviewId, $reply)
    {
        $stmt = $this->conn->prepare("UPDATE hm_reviews SET admin_reply = ? WHERE review_id = ?");
        $stmt->bind_param("si", $reply, $reviewId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function delete($reviewId)
    {
        $stmt = $this->conn->prepare("DELETE FROM hm_reviews WHERE review_id = ?");
        $stmt->bind_param("i", $reviewId);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();
        return $deleted;
    }

    public function get($reviewId)
    {
        $stmt = $this->conn->prepare("SELECT * FROM hm_reviews WHERE review_id = ?");
        $stmt->bind_param("i", $reviewId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }
}
