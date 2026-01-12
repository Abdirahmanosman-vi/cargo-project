<?php
require_once __DIR__ . '/../models/Route.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/rbac.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/validator.php';

class RouteController {
    private $routeModel;
    private $auditLog;

    public function __construct() {
        $this->routeModel = new Route();
        $this->auditLog = new AuditLog();
    }

    public function index() {
        $user = authenticate();
        requireStaff();

        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 50;
        $offset = ($page - 1) * $limit;

        $filters = ['status' => $_GET['status'] ?? 'active'];
        $routes = $this->routeModel->getAll($filters, $limit, $offset);

        Response::success('Routes retrieved', $routes);
    }

    public function show($id) {
        $user = authenticate();
        requireStaff();

        $route = $this->routeModel->findById($id);
        if (!$route) {
            Response::notFound('Route not found');
        }

        Response::success('Route retrieved', $route);
    }

    public function create() {
        $user = authenticate();
        requireStaff();

        $data = json_decode(file_get_contents('php://input'), true);
        $errors = Validator::validate($data, [
            'name' => 'required|max:100',
            'origin_city' => 'required|max:50',
            'destination_city' => 'required|max:50',
            'distance_km' => 'required|numeric',
            'estimated_days' => 'required|numeric'
        ]);

        if ($errors) {
            Response::error('Validation failed', $errors, 400);
        }

        $routeId = $this->routeModel->create($data);
        $this->auditLog->create('route_create', 'route', $routeId, $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? null);

        Response::success('Route created', ['route_id' => $routeId], 201);
    }

    public function update($id) {
        $user = authenticate();
        requireStaff();

        $route = $this->routeModel->findById($id);
        if (!$route) {
            Response::notFound('Route not found');
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $updateData = [];
        foreach (['name', 'origin_city', 'destination_city', 'distance_km', 'estimated_days', 'status'] as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (!empty($updateData)) {
            $this->routeModel->update($id, $updateData);
            $this->auditLog->create('route_update', 'route', $id, $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? null);
        }

        Response::success('Route updated');
    }

    public function delete($id) {
        $user = authenticate();
        requireAdmin();

        $route = $this->routeModel->findById($id);
        if (!$route) {
            Response::notFound('Route not found');
        }

        $this->routeModel->delete($id);
        $this->auditLog->create('route_delete', 'route', $id, $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? null);

        Response::success('Route deleted');
    }
}
