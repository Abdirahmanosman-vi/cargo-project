<?php
require_once __DIR__ . '/../config/db.php';

class AuditLog {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function create($action, $entityType, $entityId, $performedBy, $ipAddress = null, $metaJson = null) {
        // Validate that performedBy is a valid positive integer
        if (!is_numeric($performedBy) || $performedBy <= 0) {
            error_log("Invalid performed_by value for audit log: $performedBy");
            return false;
        }

        // Verify user exists before inserting (to prevent foreign key constraint violations)
        $userCheck = $this->db->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
        $userCheck->execute([$performedBy]);
        if (!$userCheck->fetch()) {
            error_log("User ID $performedBy does not exist for audit log");
            return false;
        }

        $stmt = $this->db->prepare("
            INSERT INTO audit_logs (action, entity_type, entity_id, performed_by, ip_address, meta_json)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $action,
            $entityType,
            $entityId,
            $performedBy,
            $ipAddress,
            $metaJson ? json_encode($metaJson) : null
        ]);
    }

    public function getAll($filters = [], $limit = 100, $offset = 0) {
        $where = [];
        $params = [];

        if (!empty($filters['action'])) {
            $where[] = "action = ?";
            $params[] = $filters['action'];
        }

        if (!empty($filters['entity_type'])) {
            $where[] = "entity_type = ?";
            $params[] = $filters['entity_type'];
        }

        $whereClause = !empty($where) ? "WHERE " . implode(' AND ', $where) : "";

        $sql = "SELECT al.*, u.username, u.role
                FROM audit_logs al
                LEFT JOIN users u ON al.performed_by = u.id
                $whereClause
                ORDER BY al.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
