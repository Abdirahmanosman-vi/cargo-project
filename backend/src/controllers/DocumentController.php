<?php
require_once __DIR__ . '/../models/Document.php';
require_once __DIR__ . '/../models/Shipment.php';
require_once __DIR__ . '/../utils/upload.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/rbac.php';
require_once __DIR__ . '/../utils/response.php';

class DocumentController {
    private $documentModel;
    private $shipmentModel;

    public function __construct() {
        $this->documentModel = new Document();
        $this->shipmentModel = new Shipment();
    }

    public function index($shipmentId) {
        $user = authenticate();

        $shipment = $this->shipmentModel->findById($shipmentId);
        if (!$shipment) {
            Response::notFound('Shipment not found');
        }

        require_once __DIR__ . '/../middleware/rbac.php';
        if (!canAccessShipment($shipment, $user)) {
            Response::forbidden('Access denied');
        }

        $documents = $this->documentModel->findByShipmentId($shipmentId);
        Response::success('Documents retrieved', $documents);
    }

    public function upload($shipmentId) {
        $user = authenticate();

        $shipment = $this->shipmentModel->findById($shipmentId);
        if (!$shipment) {
            Response::notFound('Shipment not found');
        }

        require_once __DIR__ . '/../middleware/rbac.php';
        if ($user['role'] === 'customer' && $shipment['customer_id'] != $user['user_id']) {
            Response::forbidden('Access denied');
        }
        if ($user['role'] === 'driver' && $shipment['assigned_driver_id'] != $user['user_id']) {
            Response::forbidden('Access denied');
        }

        if (empty($_FILES['file'])) {
            Response::error('No file uploaded', null, 400);
        }

        try {
            $fileData = Upload::handle($_FILES['file'], 'shipments/' . $shipmentId);
            
            $documentId = $this->documentModel->create([
                'shipment_id' => $shipmentId,
                'file_path' => $fileData['file_path'],
                'file_name' => $fileData['file_name'],
                'file_type' => $_POST['file_type'] ?? 'other',
                'file_size' => $fileData['file_size'],
                'uploaded_by' => $user['user_id']
            ]);

            Response::success('Document uploaded', ['document_id' => $documentId], 201);
        } catch (Exception $e) {
            Response::error($e->getMessage(), null, 400);
        }
    }

    public function download($id) {
        $user = authenticate();

        $document = $this->documentModel->findById($id);
        if (!$document) {
            Response::notFound('Document not found');
        }

        $shipment = $this->shipmentModel->findById($document['shipment_id']);
        require_once __DIR__ . '/../middleware/rbac.php';
        if (!canAccessShipment($shipment, $user)) {
            Response::forbidden('Access denied');
        }

        $filePath = Upload::getFilePath($document['file_path']);
        if (!file_exists($filePath)) {
            Response::notFound('File not found');
        }

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $document['file_name'] . '"');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }
}
