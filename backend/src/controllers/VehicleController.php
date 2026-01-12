<?php
require_once __DIR__ . '/../models/Vehicle.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/rbac.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/validator.php';

class VehicleController {
    private $vehicleModel;
    private $auditLog;

    public function __construct() {
        $this->vehicleModel = new Vehicle();
        $this->auditLog = new AuditLog();
    }

    public function index() {
        $user = authenticate();
        requireStaff();

        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 50;
        $offset = ($page - 1) * $limit;

        $filters = ['status' => $_GET['status'] ?? null];
        $vehicles = $this->vehicleModel->getAll($filters, $limit, $offset);

        Response::success('Vehicles retrieved', $vehicles);
    }

    public function show($id) {
        $user = authenticate();
        requireStaff();

        $vehicle = $this->vehicleModel->findById($id);
        if (!$vehicle) {
            Response::notFound('Vehicle not found');
        }

        Response::success('Vehicle retrieved', $vehicle);
    }

    public function create() {
        $user = authenticate();
        requireStaff();

        $data = json_decode(file_get_contents('php://input'), true);
        $errors = Validator::validate($data, [
            'plate_no' => 'required|max:20',
            'model' => 'required|max:50',
            'capacity_weight_kg' => 'required|numeric',
            'capacity_volume_m3' => 'required|numeric'
        ]);

        if ($errors) {
            Response::error('Validation failed', $errors, 400);
        }

        $vehicleId = $this->vehicleModel->create($data);
        $this->auditLog->create('vehicle_create', 'vehicle', $vehicleId, $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? null);

        Response::success('Vehicle created', ['vehicle_id' => $vehicleId], 201);
    }

    public function update($id) {
        $user = authenticate();
        requireStaff();

        $vehicle = $this->vehicleModel->findById($id);
        if (!$vehicle) {
            Response::notFound('Vehicle not found');
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $updateData = [];
        foreach (['plate_no', 'model', 'capacity_weight_kg', 'capacity_volume_m3', 'status'] as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (!empty($updateData)) {
            $this->vehicleModel->update($id, $updateData);
            $this->auditLog->create('vehicle_update', 'vehicle', $id, $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? null);
        }

        Response::success('Vehicle updated');
    }

    public function delete($id) {
        $user = authenticate();
        requireAdmin();

        $vehicle = $this->vehicleModel->findById($id);
        if (!$vehicle) {
            Response::notFound('Vehicle not found');
        }

        $this->vehicleModel->delete($id);
        $this->auditLog->create('vehicle_delete', 'vehicle', $id, $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? null);

        Response::success('Vehicle deleted');
    }
}
