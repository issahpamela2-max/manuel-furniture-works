<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/db_class.php';

class PromoClass extends Database
{
    public function getByCode($code)
    {
        $stmt = $this->conn->prepare("SELECT * FROM hm_promo_codes WHERE code = ?");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    public function get($promoId)
    {
        $stmt = $this->conn->prepare("SELECT * FROM hm_promo_codes WHERE promo_id = ?");
        $stmt->bind_param("i", $promoId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    public function getAll()
    {
        $result = $this->conn->query(
            "SELECT p.*,
                    (SELECT COALESCE(SUM(o.discount_amount), 0) FROM hm_orders o
                     WHERE o.promo_code = p.code AND o.payment_status = 'paid') AS discount_given
             FROM hm_promo_codes p
             ORDER BY p.is_active DESC, p.created_at DESC"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function codeExists($code, $exceptId = 0)
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM hm_promo_codes WHERE code = ? AND promo_id <> ?");
        $stmt->bind_param("si", $code, $exceptId);
        $stmt->execute();
        $exists = (bool) $stmt->get_result()->fetch_row();
        $stmt->close();
        return $exists;
    }

    public function save($promoId, array $d)
    {
        if ($promoId > 0) {
            $stmt = $this->conn->prepare(
                "UPDATE hm_promo_codes SET code = ?, description = ?, discount_type = ?, discount_value = ?,
                     min_subtotal = ?, max_discount = ?, starts_on = ?, ends_on = ?, usage_limit = ?, is_active = ?
                 WHERE promo_id = ?"
            );
            $stmt->bind_param("sssdddssiii", $d['code'], $d['description'], $d['type'], $d['value'], $d['min'],
                $d['max'], $d['starts'], $d['ends'], $d['limit'], $d['active'], $promoId);
        } else {
            $stmt = $this->conn->prepare(
                "INSERT INTO hm_promo_codes (code, description, discount_type, discount_value, min_subtotal,
                     max_discount, starts_on, ends_on, usage_limit, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("sssdddssii", $d['code'], $d['description'], $d['type'], $d['value'], $d['min'],
                $d['max'], $d['starts'], $d['ends'], $d['limit'], $d['active']);
        }
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function delete($promoId)
    {
        $stmt = $this->conn->prepare(
            "DELETE FROM hm_promo_codes WHERE promo_id = ? AND times_used = 0"
        );
        $stmt->bind_param("i", $promoId);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();
        return $deleted;
    }

    public function recordUse($code)
    {
        $stmt = $this->conn->prepare("UPDATE hm_promo_codes SET times_used = times_used + 1 WHERE code = ?");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $stmt->close();
    }
}
