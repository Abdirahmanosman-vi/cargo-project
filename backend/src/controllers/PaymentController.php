<?php
require_once __DIR__ . '/../models/Invoice.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/rbac.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/validator.php';
require_once __DIR__ . '/../config/db.php';

class PaymentController {
    private $invoiceModel;
    private $paymentModel;
    private $auditLog;
    private $db;

    public function __construct() {
        $this->invoiceModel = new Invoice();
        $this->paymentModel = new Payment();
        $this->auditLog = new AuditLog();
        $this->db = Database::getInstance()->getConnection();
    }

    public function index($invoiceId) {
        $user = authenticate();

        $invoice = $this->invoiceModel->findById($invoiceId);
        if (!$invoice) {
            Response::notFound('Invoice not found');
        }

        if ($user['role'] === 'customer' && $invoice['customer_id'] != $user['user_id']) {
            Response::forbidden('Access denied');
        }

        $payments = $this->invoiceModel->getPayments($invoiceId);
        Response::success('Payments retrieved', $payments);
    }

    public function create($invoiceId) {
        $user = authenticate();
        requireStaff();

        $invoice = $this->invoiceModel->findById($invoiceId);
        if (!$invoice) {
            Response::notFound('Invoice not found');
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $errors = Validator::validate($data, [
            'amount_paid' => 'required|numeric',
            'method' => 'required'
        ]);

        if ($errors) {
            Response::error('Validation failed', $errors, 400);
        }

        // Get total paid
        $payments = $this->invoiceModel->getPayments($invoiceId);
        $totalPaid = array_sum(array_column($payments, 'amount_paid'));

        if ($totalPaid + $data['amount_paid'] > $invoice['amount']) {
            Response::error('Payment amount exceeds invoice amount', null, 400);
        }

        $this->db->beginTransaction();
        try {
            $paymentId = $this->paymentModel->create([
                'invoice_id' => $invoiceId,
                'amount_paid' => $data['amount_paid'],
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'recorded_by_user_id' => $user['user_id']
            ]);

            $this->invoiceModel->updateStatus($invoiceId);

            $this->db->commit();
            $this->auditLog->create('payment_create', 'payment', $paymentId, $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? null, ['invoice_id' => $invoiceId, 'amount' => $data['amount_paid']]);
            Response::success('Payment recorded', ['payment_id' => $paymentId], 201);
        } catch (Exception $e) {
            $this->db->rollBack();
            Response::serverError('Failed to record payment');
        }
    }
}
