<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/db_class.php';

class CartClass extends Database
{

    private function validIds(...$ids)
    {
        foreach ($ids as $id) {
            if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
                return false;
            }
        }
        return true;
    }

    public function isInCart($product_id, $customer_id, $size_id = 0)
    {
        $sql = "SELECT 1
                FROM hm_cart cart
                WHERE p_id = ? AND c_id = ? AND size_id = ?
                LIMIT 1";

        $size_id = (int) $size_id;
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("iii", $product_id, $customer_id, $size_id);
        $stmt->execute();

        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        return $exists;
    }

    public function addToCart($product_id, $qty, $customer_id, $size_id = 0)
    {
        if (!$this->validIds($product_id, $qty, $customer_id) || (int) $size_id < 0) {
            return false;
        }

        $sql = "INSERT INTO hm_cart (c_id, p_id, size_id, qty)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE qty = qty + VALUES(qty)";

        $size_id = (int) $size_id;
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("iiii", $customer_id, $product_id, $size_id, $qty);

        $success = $stmt->execute();
        $stmt->close();

        return $success;
    }

    public function getCartItems($customer_id)
    {
        $sql = "SELECT cart.*,
                       products.product_title,
                       COALESCE(pso.price, products.product_price) AS product_price,
                       products.product_image,
                       products.origin,
                       sizes.size_name,
                       sizes.option_type
                FROM hm_cart cart
                INNER JOIN hm_products products
                    ON cart.p_id = products.product_id
                LEFT JOIN hm_product_size_options pso
                    ON pso.product_id = cart.p_id AND pso.size_id = cart.size_id
                LEFT JOIN hm_product_sizes sizes
                    ON sizes.size_id = cart.size_id
                WHERE cart.c_id = ?
                ORDER BY products.product_title, product_price";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();

        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $items;
    }

    public function getCartCount($customer_id)
    {
        $sql = "SELECT COALESCE(SUM(qty), 0) AS total_items
                FROM hm_cart
                WHERE c_id = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();

        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return (int) $row['total_items'];
    }

    public function getCartTotal($customer_id)
    {
        $total = 0.0;

        foreach ($this->getCartItems($customer_id) as $item) {
            $total += (int) $item['qty'] * (float) $item['product_price'];
        }

        return $total;
    }

    public function updateQty($product_id, $new_qty, $customer_id, $size_id = 0)
    {
        if (!$this->validIds($product_id, $new_qty, $customer_id) || (int) $size_id < 0) {
            return false;
        }

        $sql = "UPDATE hm_cart
                SET qty = ?
                WHERE p_id = ? AND c_id = ? AND size_id = ?";

        $size_id = (int) $size_id;
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("iiii", $new_qty, $product_id, $customer_id, $size_id);

        $success = $stmt->execute();
        $stmt->close();

        return $success;
    }

    public function clearCart($customer_id)
    {
        $sql = "DELETE FROM hm_cart WHERE c_id = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $customer_id);

        $success = $stmt->execute();
        $stmt->close();

        return $success;
    }

    public function removeFromCart($product_id, $customer_id, $size_id = 0)
    {
        $sql = "DELETE FROM hm_cart
                WHERE p_id = ? AND c_id = ? AND size_id = ?";

        $size_id = (int) $size_id;
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("iii", $product_id, $customer_id, $size_id);

        $success = $stmt->execute();
        $stmt->close();

        return $success;
    }
}
