<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/rbac.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/validator.php';

class UserController {
    private $userModel;
    private $auditLog;

    public function __construct() {
        $this->userModel = new User();
        $this->auditLog = new AuditLog();
    }

    public function index() {
        $user = authenticate();
        requireAdmin();

        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 50;
        $offset = ($page - 1) * $limit;

        $filters = [
            'role' => $_GET['role'] ?? null,
            'status' => $_GET['status'] ?? null,
            'search' => $_GET['search'] ?? null
        ];

        $users = $this->userModel->getAll($filters, $limit, $offset);
        $total = $this->userModel->count($filters);

        Response::success('Users retrieved', [
            'users' => $users,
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
        requireAdmin();

        $userData = $this->userModel->findById($id);
        if (!$userData) {
            Response::notFound('User not found');
        }

        Response::success('User retrieved', $userData);
    }

    public function create() {
        $currentUser = authenticate();
        requireAdmin();

        $data = json_decode(file_get_contents('php://input'), true);
        $data = Validator::sanitize($data);

        $errors = Validator::validate($data, [
            'username' => 'required|min:3|max:50',
            'email' => 'required|email',
            'password' => 'required|min:6',
            'role' => 'required',
            'first_name' => 'required|max:50',
            'last_name' => 'required|max:50'
        ]);

        if ($errors) {
            Response::error('Validation failed', $errors, 400);
        }

        if (!in_array($data['role'], ['admin', 'staff', 'driver'])) {
            Response::error('Invalid role. Only admin, staff, or driver can be created', null, 400);
        }

        if ($this->userModel->findByEmail($data['email'])) {
            Response::error('Email already registered', null, 400);
        }

        if ($this->userModel->findByUsername($data['username'])) {
            Response::error('Username already taken', null, 400);
        }

        $userId = $this->userModel->create([
            'username' => $data['username'],
            'email' => $data['email'],
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role' => $data['role'],
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'phone' => $data['phone'] ?? null,
            'status' => $data['status'] ?? 'active'
        ]);

        $this->auditLog->create('user_create', 'user', $userId, $currentUser['user_id'], $_SERVER['REMOTE_ADDR'] ?? null, ['username' => $data['username'], 'role' => $data['role']]);

        Response::success('User created', ['user_id' => $userId], 201);
    }

    public function update($id) {
        $currentUser = authenticate();
        requireAdmin();

        $userData = $this->userModel->findById($id);
        if (!$userData) {
            Response::notFound('User not found');
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $data = Validator::sanitize($data);

        $updateData = [];
        if (isset($data['role'])) {
            $updateData['role'] = $data['role'];
        }
        if (isset($data['status'])) {
            $updateData['status'] = $data['status'];
        }
        if (isset($data['first_name'])) {
            $updateData['first_name'] = $data['first_name'];
        }
        if (isset($data['last_name'])) {
            $updateData['last_name'] = $data['last_name'];
        }
        if (isset($data['phone'])) {
            $updateData['phone'] = $data['phone'];
        }

        if (!empty($updateData)) {
            $this->userModel->update($id, $updateData);
            $this->auditLog->create('user_update', 'user', $id, $currentUser['user_id'], $_SERVER['REMOTE_ADDR'] ?? null);
        }

        Response::success('User updated');
    }

    public function delete($id) {
        $currentUser = authenticate();
        requireAdmin();

        if ($id == $currentUser['user_id']) {
            Response::error('Cannot delete your own account', null, 400);
        }

        $userData = $this->userModel->findById($id);
        if (!$userData) {
            Response::notFound('User not found');
        }

        $this->userModel->delete($id);
        $this->auditLog->create('user_delete', 'user', $id, $currentUser['user_id'], $_SERVER['REMOTE_ADDR'] ?? null);

        Response::success('User deleted');
    }
}
