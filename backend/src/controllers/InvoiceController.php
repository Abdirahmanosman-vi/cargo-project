<?php
require_once __DIR__ . '/../models/Invoice.php';
require_once __DIR__ . '/../models/Shipment.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/rbac.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/validator.php';
require_once __DIR__ . '/../config/db.php';

class InvoiceController {
    private $invoiceModel;
    private $shipmentModel;
    private $auditLog;
    private $db;

    public function __construct() {
        $this->invoiceModel = new Invoice();
        $this->shipmentModel = new Shipment();
        $this->auditLog = new AuditLog();
        $this->db = Database::getInstance()->getConnection();
    }

    public function index() {
        $user = authenticate();

        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 50;
        $offset = ($page - 1) * $limit;

        $filters = [
            'status' => $_GET['status'] ?? null
        ];

        if ($user['role'] === 'customer') {
            require_once __DIR__ . '/../models/User.php';
            $userModel = new User();
            $userData = $userModel->findById($user['user_id']);
            $filters['customer_id'] = $user['user_id'];
        }

        $invoices = $this->invoiceModel->getAll($filters, $limit, $offset);
        $total = count($invoices);

        Response::success('Invoices retrieved', [
            'invoices' => $invoices,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ]);
    }

    public function show($id) {
        $user = authenticate();

        $invoice = $this->invoiceModel->findById($id);
        if (!$invoice) {
            Response::notFound('Invoice not found');
        }

        if ($user['role'] === 'customer' && $invoice['customer_id'] != $user['user_id']) {
            Response::forbidden('Access denied');
        }

        $payments = $this->invoiceModel->getPayments($id);
        $invoice['payments'] = $payments;

        Response::success('Invoice retrieved', $invoice);
    }

    public function create($shipmentId) {
        $user = authenticate();
        requireStaff();

        $shipment = $this->shipmentModel->findById($shipmentId);
        if (!$shipment) {
            Response::notFound('Shipment not found');
        }

        if (empty($shipment['shipment_cost'])) {
            Response::error('Shipment cost must be calculated first', null, 400);
        }

        // Check if invoice already exists
        $existing = $this->invoiceModel->getAll(['shipment_id' => $shipmentId]);
        if (!empty($existing)) {
            Response::error('Invoice already exists for this shipment', null, 400);
        }

        $invoiceId = $this->invoiceModel->create($shipmentId, $shipment['shipment_cost']);
        $this->auditLog->create('invoice_create', 'invoice', $invoiceId, $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? null);

        Response::success('Invoice created', ['invoice_id' => $invoiceId], 201);
    }
}
