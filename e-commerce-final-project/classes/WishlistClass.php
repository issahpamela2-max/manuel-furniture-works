<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/db_class.php';

class WishlistClass extends Database
{
    public function add($customerId, $productId)
    {
        $stmt = $this->conn->prepare(
            "INSERT IGNORE INTO hm_wishlist (customer_id, product_id)
             SELECT ?, product_id FROM hm_products WHERE product_id = ?"
        );
        $stmt->bind_param("ii", $customerId, $productId);
        $stmt->execute();
        $stmt->close();
        return $this->has($customerId, $productId);
    }

    public function remove($customerId, $productId)
    {
        $stmt = $this->conn->prepare("DELETE FROM hm_wishlist WHERE customer_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $customerId, $productId);
        $stmt->execute();
        $stmt->close();
        return true;
    }

    public function has($customerId, $productId)
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM hm_wishlist WHERE customer_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $customerId, $productId);
        $stmt->execute();
        $found = (bool) $stmt->get_result()->fetch_row();
        $stmt->close();
        return $found;
    }

    public function getProductIds($customerId)
    {
        $stmt = $this->conn->prepare("SELECT product_id FROM hm_wishlist WHERE customer_id = ?");
        $stmt->bind_param("i", $customerId);
        $stmt->execute();
        $ids = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'product_id'));
        $stmt->close();
        return $ids;
    }

    public function getItems($customerId)
    {
        $stmt = $this->conn->prepare(
            "SELECT p.*, c.cat_name, w.created_at AS saved_at,
                    (SELECT MIN(COALESCE(o.price, p.product_price)) FROM hm_product_size_options o WHERE o.product_id = p.product_id) AS from_price
             FROM hm_wishlist w
             JOIN hm_products p ON p.product_id = w.product_id
             LEFT JOIN hm_categories c ON c.cat_id = p.product_cat
             WHERE w.customer_id = ?
             ORDER BY w.created_at DESC"
        );
        $stmt->bind_param("i", $customerId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function count($customerId)
    {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM hm_wishlist WHERE customer_id = ?");
        $stmt->bind_param("i", $customerId);
        $stmt->execute();
        $count = (int) $stmt->get_result()->fetch_row()[0];
        $stmt->close();
        return $count;
    }
}
