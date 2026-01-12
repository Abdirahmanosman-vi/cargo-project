<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/rbac.php';
require_once __DIR__ . '/../utils/response.php';

class ReportController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function kpis() {
        $user = authenticate();
        requireAdmin();

        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as total_shipments,
                SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                SUM(CASE WHEN status = 'in_transit' THEN 1 ELSE 0 END) as in_transit,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                COALESCE(SUM(i.amount), 0) as total_revenue,
                COALESCE(SUM(CASE WHEN i.status = 'unpaid' THEN i.amount ELSE 0 END), 0) as unpaid_invoices
            FROM shipments s
            LEFT JOIN invoices i ON s.id = i.shipment_id
        ");
        $kpis = $stmt->fetch();

        Response::success('KPIs retrieved', $kpis);
    }

    public function revenue() {
        $user = authenticate();
        requireAdmin();

        $from = $_GET['from'] ?? date('Y-m-01');
        $to = $_GET['to'] ?? date('Y-m-d');

        $stmt = $this->db->prepare("
            SELECT 
                DATE(i.created_at) as date,
                SUM(i.amount) as revenue,
                COUNT(*) as invoice_count
            FROM invoices i
            WHERE DATE(i.created_at) BETWEEN ? AND ?
            GROUP BY DATE(i.created_at)
            ORDER BY date ASC
        ");
        $stmt->execute([$from, $to]);
        $revenue = $stmt->fetchAll();

        Response::success('Revenue data retrieved', $revenue);
    }

    public function shipmentsStatus() {
        $user = authenticate();
        requireAdmin();

        $stmt = $this->db->query("
            SELECT status, COUNT(*) as count
            FROM shipments
            GROUP BY status
        ");
        $statusData = $stmt->fetchAll();

        Response::success('Status data retrieved', $statusData);
    }

    public function performance() {
        $user = authenticate();
        requireAdmin();

        $stmt = $this->db->query("
            SELECT 
                AVG(DATEDIFF(delivery_date_actual, pickup_date_est)) as avg_delivery_days,
                COUNT(*) as total_delivered
            FROM shipments
            WHERE status = 'delivered' AND delivery_date_actual IS NOT NULL
        ");
        $performance = $stmt->fetch();

        Response::success('Performance data retrieved', $performance);
    }
}
