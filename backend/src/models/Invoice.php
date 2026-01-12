<?php
require_once __DIR__ . '/../config/db.php';

class Invoice {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function generateInvoiceNumber() {
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM invoices WHERE DATE(created_at) = CURDATE()");
        $count = $stmt->fetch()['count'];
        return 'INV-' . date('Ymd') . '-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }

    public function create($shipmentId, $amount) {
        $invoiceNumber = $this->generateInvoiceNumber();
        while ($this->findByInvoiceNumber($invoiceNumber)) {
            $invoiceNumber = $this->generateInvoiceNumber();
        }

        $stmt = $this->db->prepare("
            INSERT INTO invoices (invoice_number, shipment_id, amount, status, due_date)
            VALUES (?, ?, ?, 'unpaid', DATE_ADD(NOW(), INTERVAL 30 DAY))
        ");
        $stmt->execute([$invoiceNumber, $shipmentId, $amount]);
        return $this->db->lastInsertId();
    }

    public function findById($id) {
        $stmt = $this->db->prepare("
            SELECT i.*, s.tracking_number, s.customer_id,
                   u.first_name as customer_first_name, u.last_name as customer_last_name
            FROM invoices i
            JOIN shipments s ON i.shipment_id = s.id
            LEFT JOIN users u ON s.customer_id = u.id
            WHERE i.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function findByInvoiceNumber($invoiceNumber) {
        $stmt = $this->db->prepare("SELECT * FROM invoices WHERE invoice_number = ?");
        $stmt->execute([$invoiceNumber]);
        return $stmt->fetch();
    }

    public function getAll($filters = [], $limit = 50, $offset = 0) {
        $where = [];
        $params = [];

        if (!empty($filters['customer_id'])) {
            $where[] = "s.customer_id = ?";
            $params[] = $filters['customer_id'];
        }

        if (!empty($filters['status'])) {
            $where[] = "i.status = ?";
            $params[] = $filters['status'];
        }

        $whereClause = !empty($where) ? "WHERE " . implode(' AND ', $where) : "";

        $sql = "SELECT i.*, s.tracking_number,
                       u.first_name as customer_first_name, u.last_name as customer_last_name
                FROM invoices i
                JOIN shipments s ON i.shipment_id = s.id
                LEFT JOIN users u ON s.customer_id = u.id
                $whereClause
                ORDER BY i.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function updateStatus($id) {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(amount_paid), 0) as total_paid, amount
            FROM invoices i
            LEFT JOIN payments p ON i.id = p.invoice_id
            WHERE i.id = ?
            GROUP BY i.id
        ");
        $stmt->execute([$id]);
        $result = $stmt->fetch();

        if (!$result) return false;

        $status = 'unpaid';
        if ($result['total_paid'] >= $result['amount']) {
            $status = 'paid';
        } elseif ($result['total_paid'] > 0) {
            $status = 'partial';
        }

        $updateStmt = $this->db->prepare("UPDATE invoices SET status = ? WHERE id = ?");
        return $updateStmt->execute([$status, $id]);
    }

    public function getPayments($invoiceId) {
        $stmt = $this->db->prepare("
            SELECT p.*, u.first_name as recorded_by_first_name, u.last_name as recorded_by_last_name
            FROM payments p
            LEFT JOIN users u ON p.recorded_by_user_id = u.id
            WHERE p.invoice_id = ?
            ORDER BY p.paid_at DESC
        ");
        $stmt->execute([$invoiceId]);
        return $stmt->fetchAll();
    }
}
