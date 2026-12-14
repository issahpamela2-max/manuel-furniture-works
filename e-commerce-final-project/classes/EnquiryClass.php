<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/db_class.php';

class EnquiryClass extends Database
{
    public function add($customerId, $name, $email, $phone, $subject, $message)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO hm_contact_messages (customer_id, sender_name, sender_email, sender_phone, subject, message)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("isssss", $customerId, $name, $email, $phone, $subject, $message);
        $ok = $stmt->execute();
        $id = $ok ? (int) $this->conn->insert_id : 0;
        $stmt->close();
        return $id;
    }

    public function get($messageId)
    {
        $stmt = $this->conn->prepare("SELECT * FROM hm_contact_messages WHERE message_id = ?");
        $stmt->bind_param("i", $messageId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    public function getAll($status = '')
    {
        $sql = "SELECT * FROM hm_contact_messages"
            . ($status !== '' ? " WHERE status = ?" : "")
            . " ORDER BY FIELD(status, 'new', 'replied', 'closed'), created_at DESC";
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
        $counts = ['new' => 0, 'replied' => 0, 'closed' => 0];
        $result = $this->conn->query("SELECT status, COUNT(*) AS n FROM hm_contact_messages GROUP BY status");
        foreach ($result->fetch_all(MYSQLI_ASSOC) as $row) {
            $counts[$row['status']] = (int) $row['n'];
        }
        return $counts;
    }

    public function saveReply($messageId, $reply)
    {
        $stmt = $this->conn->prepare(
            "UPDATE hm_contact_messages SET reply = ?, status = 'replied', replied_at = NOW() WHERE message_id = ?"
        );
        $stmt->bind_param("si", $reply, $messageId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function setStatus($messageId, $status)
    {
        $stmt = $this->conn->prepare("UPDATE hm_contact_messages SET status = ? WHERE message_id = ?");
        $stmt->bind_param("si", $status, $messageId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function delete($messageId)
    {
        $stmt = $this->conn->prepare("DELETE FROM hm_contact_messages WHERE message_id = ?");
        $stmt->bind_param("i", $messageId);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();
        return $deleted;
    }
}
