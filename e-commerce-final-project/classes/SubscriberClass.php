<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/db_class.php';

class SubscriberClass extends Database
{
    public function getByEmail($email)
    {
        $stmt = $this->conn->prepare("SELECT * FROM hm_subscribers WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    public function subscribe($email)
    {
        $token = bin2hex(random_bytes(16));
        $stmt = $this->conn->prepare(
            "INSERT INTO hm_subscribers (email, unsubscribe_token) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE unsubscribed_at = NULL"
        );
        $stmt->bind_param("ss", $email, $token);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function unsubscribeByToken($token)
    {
        $stmt = $this->conn->prepare("SELECT email FROM hm_subscribers WHERE unsubscribe_token = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) {
            return false;
        }
        $stmt = $this->conn->prepare(
            "UPDATE hm_subscribers SET unsubscribed_at = COALESCE(unsubscribed_at, NOW()) WHERE unsubscribe_token = ?"
        );
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $stmt->close();
        return $row['email'];
    }

    public function getAll()
    {
        $result = $this->conn->query(
            "SELECT s.*, EXISTS(SELECT 1 FROM hm_customer c WHERE c.customer_email = s.email) AS has_account
             FROM hm_subscribers s
             ORDER BY s.unsubscribed_at IS NOT NULL, s.subscribed_at DESC"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function delete($subscriberId)
    {
        $stmt = $this->conn->prepare("DELETE FROM hm_subscribers WHERE subscriber_id = ?");
        $stmt->bind_param("i", $subscriberId);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();
        return $deleted;
    }
}
