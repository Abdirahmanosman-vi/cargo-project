<?php
require_once __DIR__ . '/../config/db.php';

class Document {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function create($data) {
        $stmt = $this->db->prepare("
            INSERT INTO documents (shipment_id, file_path, file_name, file_type, file_size, uploaded_by)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['shipment_id'],
            $data['file_path'],
            $data['file_name'],
            $data['file_type'],
            $data['file_size'],
            $data['uploaded_by']
        ]);
        return $this->db->lastInsertId();
    }

    public function findByShipmentId($shipmentId) {
        $stmt = $this->db->prepare("
            SELECT d.*, u.first_name as uploaded_by_first_name, u.last_name as uploaded_by_last_name
            FROM documents d
            LEFT JOIN users u ON d.uploaded_by = u.id
            WHERE d.shipment_id = ?
            ORDER BY d.uploaded_at DESC
        ");
        $stmt->execute([$shipmentId]);
        return $stmt->fetchAll();
    }

    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM documents WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM documents WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
