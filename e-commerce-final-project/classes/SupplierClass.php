<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/db_class.php';

class SupplierClass extends Database
{
    public function getAll()
    {
        $result = $this->conn->query(
            "SELECT s.*, (SELECT COUNT(*) FROM hm_products p WHERE p.supplier_id = s.supplier_id) AS product_count
             FROM hm_suppliers s
             ORDER BY s.supplier_name"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function get($supplierId)
    {
        $stmt = $this->conn->prepare("SELECT * FROM hm_suppliers WHERE supplier_id = ?");
        $stmt->bind_param("i", $supplierId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    public function nameExists($name, $exceptId = 0)
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM hm_suppliers WHERE supplier_name = ? AND supplier_id <> ?");
        $stmt->bind_param("si", $name, $exceptId);
        $stmt->execute();
        $exists = (bool) $stmt->get_result()->fetch_row();
        $stmt->close();
        return $exists;
    }

    public function save($supplierId, array $d)
    {
        if ($supplierId > 0) {
            $stmt = $this->conn->prepare(
                "UPDATE hm_suppliers SET supplier_name = ?, contact_person = ?, phone = ?, email = ?, location = ?, notes = ?
                 WHERE supplier_id = ?"
            );
            $stmt->bind_param("ssssssi", $d['name'], $d['contact'], $d['phone'], $d['email'], $d['location'], $d['notes'], $supplierId);
        } else {
            $stmt = $this->conn->prepare(
                "INSERT INTO hm_suppliers (supplier_name, contact_person, phone, email, location, notes) VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("ssssss", $d['name'], $d['contact'], $d['phone'], $d['email'], $d['location'], $d['notes']);
        }
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok && $supplierId > 0) {
            $stmt = $this->conn->prepare("UPDATE hm_products SET supplier_name = ? WHERE supplier_id = ?");
            $stmt->bind_param("si", $d['name'], $supplierId);
            $stmt->execute();
            $stmt->close();
        }
        return $ok;
    }

    public function delete($supplierId)
    {
        $stmt = $this->conn->prepare(
            "DELETE FROM hm_suppliers WHERE supplier_id = ?
               AND NOT EXISTS (SELECT 1 FROM hm_products WHERE supplier_id = ?)"
        );
        $stmt->bind_param("ii", $supplierId, $supplierId);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();
        return $deleted;
    }
}
