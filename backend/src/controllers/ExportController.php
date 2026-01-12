<?php
require_once __DIR__ . '/../models/Shipment.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/rbac.php';

class ExportController {
    private $shipmentModel;

    public function __construct() {
        $this->shipmentModel = new Shipment();
    }

    public function shipmentsCSV() {
        $user = authenticate();
        requireStaff();

        $filters = [
            'status' => $_GET['status'] ?? null,
            'date_from' => $_GET['date_from'] ?? null,
            'date_to' => $_GET['date_to'] ?? null
        ];

        $shipments = $this->shipmentModel->getAll($filters, 10000, 0);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="shipments_' . date('Y-m-d') . '.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['Tracking Number', 'Customer', 'Origin', 'Destination', 'Status', 'Weight (kg)', 'Volume (m³)', 'Cost', 'Created At']);

        foreach ($shipments as $shipment) {
            fputcsv($output, [
                $shipment['tracking_number'],
                ($shipment['customer_first_name'] ?? '') . ' ' . ($shipment['customer_last_name'] ?? ''),
                $shipment['origin'],
                $shipment['destination'],
                $shipment['status'],
                $shipment['weight_kg'],
                $shipment['volume_m3'],
                $shipment['shipment_cost'] ?? '',
                $shipment['created_at']
            ]);
        }

        fclose($output);
        exit;
    }
}
