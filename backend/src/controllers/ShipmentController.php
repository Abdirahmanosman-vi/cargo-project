<?php
require_once __DIR__ . '/../models/Shipment.php';
require_once __DIR__ . '/../models/Invoice.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/rbac.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/validator.php';
require_once __DIR__ . '/../config/db.php';

class ShipmentController {
    private $shipmentModel;
    private $invoiceModel;
    private $notificationModel;
    private $auditLog;
    private $db;

    public function __construct() {
        $this->shipmentModel = new Shipment();
        $this->invoiceModel = new Invoice();
        $this->notificationModel = new Notification();
        $this->auditLog = new AuditLog();
        $this->db = Database::getInstance()->getConnection();
    }

    public function index() {
        $user = authenticate();

        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 50;
        $offset = ($page - 1) * $limit;

        $filters = [
            'status' => $_GET['status'] ?? null,
            'tracking_number' => $_GET['tracking_number'] ?? null,
            'search' => $_GET['search'] ?? null,
            'date_from' => $_GET['date_from'] ?? null,
            'date_to' => $_GET['date_to'] ?? null
        ];

        if ($user['role'] === 'customer') {
            $filters['customer_id'] = $user['user_id'];
        } elseif ($user['role'] === 'driver') {
            $filters['driver_id'] = $user['user_id'];
        }

        $shipments = $this->shipmentModel->getAll($filters, $limit, $offset);
        $total = $this->shipmentModel->count($filters);

        Response::success('Shipments retrieved', [
            'shipments' => $shipments,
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

        $shipment = $this->shipmentModel->findById($id);
        if (!$shipment) {
            Response::notFound('Shipment not found');
        }

        require_once __DIR__ . '/../middleware/rbac.php';
        if (!canAccessShipment($shipment, $user)) {
            Response::forbidden('Access denied');
        }

        Response::success('Shipment retrieved', $shipment);
    }

    public function create() {
        $user = authenticate();

        $data = json_decode(file_get_contents('php://input'), true);
        $data = Validator::sanitize($data);

        $errors = Validator::validate($data, [
            'origin' => 'required|max:100',
            'destination' => 'required|max:100',
            'cargo_type' => 'required|max:50',
            'weight_kg' => 'required|numeric',
            'volume_m3' => 'required|numeric'
        ]);

        if ($errors) {
            Response::error('Validation failed', $errors, 400);
        }

        $shipmentData = [
            'customer_id' => $user['role'] === 'customer' ? $user['user_id'] : ($data['customer_id'] ?? null),
            'origin' => $data['origin'],
            'destination' => $data['destination'],
            'cargo_type' => $data['cargo_type'],
            'weight_kg' => $data['weight_kg'],
            'volume_m3' => $data['volume_m3'],
            'declared_value' => $data['declared_value'] ?? null,
            'notes' => $data['notes'] ?? null,
            'pickup_date_est' => $data['pickup_date_est'] ?? null,
            'delivery_date_est' => $data['delivery_date_est'] ?? null
        ];

        if ($user['role'] === 'staff' || $user['role'] === 'admin') {
            $shipmentData['created_by_staff_id'] = $user['user_id'];
            if (!empty($data['customer_id'])) {
                $shipmentData['customer_id'] = $data['customer_id'];
            }
        }

        if (empty($shipmentData['customer_id'])) {
            Response::error('Customer ID is required', null, 400);
        }

        $shipmentId = $this->shipmentModel->create($shipmentData);
        $this->auditLog->create('shipment_create', 'shipment', $shipmentId, $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? null, ['tracking_number' => $this->shipmentModel->findById($shipmentId)['tracking_number']]);

        Response::success('Shipment created', ['shipment_id' => $shipmentId], 201);
    }

    public function update($id) {
        $user = authenticate();

        $shipment = $this->shipmentModel->findById($id);
        if (!$shipment) {
            Response::notFound('Shipment not found');
        }

        if (!canAccessShipment($shipment, $user)) {
            Response::forbidden('Access denied');
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $data = Validator::sanitize($data);

        $allowedFields = ['notes', 'pickup_date_est', 'delivery_date_est'];
        if ($user['role'] === 'admin' || $user['role'] === 'staff') {
            $allowedFields = array_merge($allowedFields, ['origin', 'destination', 'cargo_type', 'weight_kg', 'volume_m3', 'declared_value']);
        }

        $updateData = [];
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (!empty($updateData)) {
            $this->shipmentModel->update($id, $updateData);
            $this->auditLog->create('shipment_update', 'shipment', $id, $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? null);
        }

        Response::success('Shipment updated');
    }

    public function approve($id) {
        $user = authenticate();
        requireStaff();

        $shipment = $this->shipmentModel->findById($id);
        if (!$shipment) {
            Response::notFound('Shipment not found');
        }

        if ($shipment['status'] !== 'pending') {
            Response::error('Shipment is not pending', null, 400);
        }

        $this->db->beginTransaction();
        try {
            $this->shipmentModel->update($id, ['status' => 'approved']);
            $this->shipmentModel->logStatus($id, 'approved', $shipment['origin'], 'Shipment approved', $user['user_id']);

            $this->notificationModel->create($shipment['customer_id'], 'Shipment Approved', "Your shipment {$shipment['tracking_number']} has been approved");

            $this->db->commit();
            $this->auditLog->create('shipment_approve', 'shipment', $id, $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? null, ['status' => 'approved']);
            Response::success('Shipment approved');
        } catch (Exception $e) {
            $this->db->rollBack();
            Response::serverError('Failed to approve shipment');
        }
    }

    public function assign($id) {
        $user = authenticate();
        requireStaff();

        $shipment = $this->shipmentModel->findById($id);
        if (!$shipment) {
            Response::notFound('Shipment not found');
        }

        if ($shipment['status'] !== 'approved') {
            Response::error('Shipment must be approved first', null, 400);
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $errors = Validator::validate($data, [
            'driver_id' => 'required',
            'vehicle_id' => 'required',
            'route_id' => 'required'
        ]);

        if ($errors) {
            Response::error('Validation failed', $errors, 400);
        }

        // Verify vehicle capacity
        require_once __DIR__ . '/../models/Vehicle.php';
        $vehicleModel = new Vehicle();
        $vehicle = $vehicleModel->findById($data['vehicle_id']);
        if (!$vehicle || $vehicle['status'] !== 'available') {
            Response::error('Vehicle is not available', null, 400);
        }

        if ($shipment['weight_kg'] > $vehicle['capacity_weight_kg'] || $shipment['volume_m3'] > $vehicle['capacity_volume_m3']) {
            Response::error('Shipment exceeds vehicle capacity', null, 400);
        }

        // Calculate cost
        require_once __DIR__ . '/../models/Route.php';
        $routeModel = new Route();
        $route = $routeModel->findById($data['route_id']);
        if (!$route) {
            Response::error('Route not found', null, 400);
        }

        $cost = $this->shipmentModel->calculateCost($shipment['weight_kg'], $shipment['volume_m3'], $route['distance_km']);

        $this->db->beginTransaction();
        try {
            $this->shipmentModel->update($id, [
                'status' => 'assigned',
                'assigned_driver_id' => $data['driver_id'],
                'assigned_vehicle_id' => $data['vehicle_id'],
                'route_id' => $data['route_id'],
                'shipment_cost' => $cost
            ]);
            $this->shipmentModel->logStatus($id, 'assigned', $shipment['origin'], 'Assigned to driver and vehicle', $user['user_id']);

            $vehicleModel->update($data['vehicle_id'], ['status' => 'in_use']);

            $this->notificationModel->create($data['driver_id'], 'New Assignment', "You have been assigned to shipment {$shipment['tracking_number']}");
            $this->notificationModel->create($shipment['customer_id'], 'Shipment Assigned', "Your shipment {$shipment['tracking_number']} has been assigned");

            $this->db->commit();
            $this->auditLog->create('shipment_assign', 'shipment', $id, $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? null, ['driver_id' => $data['driver_id'], 'vehicle_id' => $data['vehicle_id']]);
            Response::success('Shipment assigned');
        } catch (Exception $e) {
            $this->db->rollBack();
            Response::serverError('Failed to assign shipment');
        }
    }

    public function updateStatus($id) {
        $user = authenticate();

        $shipment = $this->shipmentModel->findById($id);
        if (!$shipment) {
            Response::notFound('Shipment not found');
        }

        if ($user['role'] === 'driver' && $shipment['assigned_driver_id'] != $user['user_id']) {
            Response::forbidden('You can only update your assigned shipments');
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $errors = Validator::validate($data, [
            'status' => 'required',
            'location_text' => 'max:100',
            'note' => 'max:500'
        ]);

        if ($errors) {
            Response::error('Validation failed', $errors, 400);
        }

        $allowedStatuses = ['picked_up', 'in_transit', 'at_warehouse', 'delivered'];
        if (!in_array($data['status'], $allowedStatuses)) {
            Response::error('Invalid status', null, 400);
        }

        $this->db->beginTransaction();
        try {
            $updateData = ['status' => $data['status']];
            if ($data['status'] === 'delivered') {
                $updateData['delivery_date_actual'] = date('Y-m-d');
            }
            if (!empty($data['warehouse_id'])) {
                $updateData['warehouse_id'] = $data['warehouse_id'];
            }

            $this->shipmentModel->update($id, $updateData);
            $this->shipmentModel->logStatus($id, $data['status'], $data['location_text'] ?? null, $data['note'] ?? null, $user['user_id']);

            if ($data['status'] === 'delivered') {
                $this->notificationModel->create($shipment['customer_id'], 'Shipment Delivered', "Your shipment {$shipment['tracking_number']} has been delivered");
            }

            $this->db->commit();
            $this->auditLog->create('status_update', 'shipment', $id, $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? null, ['status' => $data['status']]);
            Response::success('Status updated');
        } catch (Exception $e) {
            $this->db->rollBack();
            Response::serverError('Failed to update status');
        }
    }

    public function timeline($id) {
        $user = authenticate();

        $shipment = $this->shipmentModel->findById($id);
        if (!$shipment) {
            Response::notFound('Shipment not found');
        }

        if (!canAccessShipment($shipment, $user)) {
            Response::forbidden('Access denied');
        }

        $timeline = $this->shipmentModel->getTimeline($id);
        Response::success('Timeline retrieved', $timeline);
    }
}
