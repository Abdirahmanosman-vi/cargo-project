<?php
require_once __DIR__ . '/../config/db.php';

class Shipment {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function generateTrackingNumber() {
        return 'TRK' . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function create($data) {
        $trackingNumber = $this->generateTrackingNumber();
        while ($this->findByTrackingNumber($trackingNumber)) {
            $trackingNumber = $this->generateTrackingNumber();
        }

        $stmt = $this->db->prepare("
            INSERT INTO shipments (
                tracking_number, customer_id, origin, destination, cargo_type,
                weight_kg, volume_m3, declared_value, notes, status,
                pickup_date_est, delivery_date_est, created_by_staff_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $trackingNumber,
            $data['customer_id'],
            $data['origin'],
            $data['destination'],
            $data['cargo_type'],
            $data['weight_kg'],
            $data['volume_m3'],
            $data['declared_value'] ?? null,
            $data['notes'] ?? null,
            $data['status'] ?? 'pending',
            $data['pickup_date_est'] ?? null,
            $data['delivery_date_est'] ?? null,
            $data['created_by_staff_id'] ?? null
        ]);
        $shipmentId = $this->db->lastInsertId();
        $this->logStatus($shipmentId, 'pending', null, 'Shipment created', $data['created_by_staff_id'] ?? $data['customer_id']);
        return $shipmentId;
    }

    public function findById($id) {
        $stmt = $this->db->prepare("
            SELECT s.*, 
                   u1.first_name as customer_first_name, u1.last_name as customer_last_name,
                   u2.first_name as driver_first_name, u2.last_name as driver_last_name,
                   v.plate_no as vehicle_plate_no, v.model as vehicle_model,
                   r.name as route_name, r.distance_km,
                   w.name as warehouse_name
            FROM shipments s
            LEFT JOIN users u1 ON s.customer_id = u1.id
            LEFT JOIN users u2 ON s.assigned_driver_id = u2.id
            LEFT JOIN vehicles v ON s.assigned_vehicle_id = v.id
            LEFT JOIN routes r ON s.route_id = r.id
            LEFT JOIN warehouses w ON s.warehouse_id = w.id
            WHERE s.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function findByTrackingNumber($trackingNumber) {
        $stmt = $this->db->prepare("
            SELECT s.*, 
                   u1.first_name as customer_first_name, u1.last_name as customer_last_name
            FROM shipments s
            LEFT JOIN users u1 ON s.customer_id = u1.id
            WHERE s.tracking_number = ?
        ");
        $stmt->execute([$trackingNumber]);
        return $stmt->fetch();
    }

    public function update($id, $data) {
        $fields = [];
        $values = [];
        foreach ($data as $key => $value) {
            $fields[] = "$key = ?";
            $values[] = $value;
        }
        $values[] = $id;
        $stmt = $this->db->prepare("UPDATE shipments SET " . implode(', ', $fields) . " WHERE id = ?");
        return $stmt->execute($values);
    }

    public function getAll($filters = [], $limit = 50, $offset = 0) {
        $where = [];
        $params = [];

        if (!empty($filters['customer_id'])) {
            $where[] = "s.customer_id = ?";
            $params[] = $filters['customer_id'];
        }

        if (!empty($filters['driver_id'])) {
            $where[] = "s.assigned_driver_id = ?";
            $params[] = $filters['driver_id'];
        }

        if (!empty($filters['status'])) {
            $where[] = "s.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['tracking_number'])) {
            $where[] = "s.tracking_number LIKE ?";
            $params[] = "%{$filters['tracking_number']}%";
        }

        if (!empty($filters['search'])) {
            $where[] = "(s.tracking_number LIKE ? OR s.origin LIKE ? OR s.destination LIKE ? OR u1.first_name LIKE ? OR u1.last_name LIKE ?)";
            $search = "%{$filters['search']}%";
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        if (!empty($filters['date_from'])) {
            $where[] = "s.created_at >= ?";
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = "s.created_at <= ?";
            $params[] = $filters['date_to'];
        }

        $whereClause = !empty($where) ? "WHERE " . implode(' AND ', $where) : "";

        $sql = "SELECT s.*, 
                       u1.first_name as customer_first_name, u1.last_name as customer_last_name,
                       u2.first_name as driver_first_name, u2.last_name as driver_last_name,
                       v.plate_no as vehicle_plate_no
                FROM shipments s
                LEFT JOIN users u1 ON s.customer_id = u1.id
                LEFT JOIN users u2 ON s.assigned_driver_id = u2.id
                LEFT JOIN vehicles v ON s.assigned_vehicle_id = v.id
                $whereClause
                ORDER BY s.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function count($filters = []) {
        $where = [];
        $params = [];

        if (!empty($filters['customer_id'])) {
            $where[] = "customer_id = ?";
            $params[] = $filters['customer_id'];
        }

        if (!empty($filters['status'])) {
            $where[] = "status = ?";
            $params[] = $filters['status'];
        }

        $whereClause = !empty($where) ? "WHERE " . implode(' AND ', $where) : "";
        $sql = "SELECT COUNT(*) as total FROM shipments $whereClause";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['total'];
    }

    public function logStatus($shipmentId, $status, $locationText, $note, $changedByUserId) {
        $stmt = $this->db->prepare("
            INSERT INTO shipment_status_logs (shipment_id, status, location_text, note, changed_by_user_id)
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$shipmentId, $status, $locationText, $note, $changedByUserId]);
    }

    public function getTimeline($shipmentId) {
        $stmt = $this->db->prepare("
            SELECT ssl.*, u.first_name, u.last_name, u.role
            FROM shipment_status_logs ssl
            LEFT JOIN users u ON ssl.changed_by_user_id = u.id
            WHERE ssl.shipment_id = ?
            ORDER BY ssl.created_at ASC
        ");
        $stmt->execute([$shipmentId]);
        return $stmt->fetchAll();
    }

    public function calculateCost($weightKg, $volumeM3, $distanceKm) {
        $stmt = $this->db->prepare("SELECT * FROM pricing_rules WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
        $stmt->execute();
        $rule = $stmt->fetch();

        if (!$rule) {
            return 0;
        }

        return $rule['base_price'] + 
               ($weightKg * $rule['price_per_kg']) + 
               ($distanceKm * $rule['price_per_km']);
    }
}
