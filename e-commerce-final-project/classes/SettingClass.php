<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../core/db_class.php';

class SettingClass extends Database
{
    public function getAll()
    {
        $values = [];
        $result = $this->conn->query("SELECT setting_key, setting_value FROM hm_settings");
        while ($row = $result->fetch_assoc()) {
            $values[$row['setting_key']] = $row['setting_value'];
        }
        return $values;
    }

    public function saveMany(array $values)
    {
        if (!$values) {
            return true;
        }
        $stmt = $this->conn->prepare(
            "INSERT INTO hm_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
        );
        $this->conn->begin_transaction();
        try {
            foreach ($values as $key => $value) {
                $key = (string) $key;
                $value = (string) $value;
                $stmt->bind_param('ss', $key, $value);
                $stmt->execute();
            }
            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log('Settings not saved: ' . $e->getMessage());
            return false;
        }
    }

    public function deleteKeys(array $keys)
    {
        if (!$keys) {
            return true;
        }
        $marks = implode(',', array_fill(0, count($keys), '?'));
        $stmt = $this->conn->prepare("DELETE FROM hm_settings WHERE setting_key IN ($marks)");
        $keys = array_values(array_map('strval', $keys));
        $stmt->bind_param(str_repeat('s', count($keys)), ...$keys);
        return $stmt->execute();
    }
}
