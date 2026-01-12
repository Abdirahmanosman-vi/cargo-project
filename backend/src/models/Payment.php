<?php
require_once __DIR__ . '/../config/db.php';

class Payment {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function create($data) {
        $stmt = $this->db->prepare("
            INSERT INTO payments (invoice_id, amount_paid, method, reference, recorded_by_user_id)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['invoice_id'],
            $data['amount_paid'],
            $data['method'],
            $data['reference'] ?? null,
            $data['recorded_by_user_id']
        ]);
        return $this->db->lastInsertId();
    }
}
