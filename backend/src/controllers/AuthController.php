<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/RefreshToken.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../utils/jwt.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/validator.php';

class AuthController {
    private $userModel;
    private $refreshTokenModel;
    private $auditLog;

    public function __construct() {
        $this->userModel = new User();
        $this->refreshTokenModel = new RefreshToken();
        $this->auditLog = new AuditLog();
    }

    public function login() {
        $data = json_decode(file_get_contents('php://input'), true);
        $data = Validator::sanitize($data);

        $errors = Validator::validate($data, [
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if ($errors) {
            Response::error('Validation failed', $errors, 400);
        }

        $user = $this->userModel->findByEmail($data['email']);
        if (!$user || !password_verify($data['password'], $user['password_hash'])) {
            // Try to log failed login attempt, but don't fail if user doesn't exist
            // For failed logins, we can't use a user ID since authentication failed
            try {
                // Only log if user exists (for security, we don't reveal if email exists)
                if ($user) {
                    $this->auditLog->create('login_failure', 'user', $user['id'], $user['id'], $_SERVER['REMOTE_ADDR'] ?? null, ['email' => $data['email']]);
                }
            } catch (Exception $e) {
                // Silently fail audit logging for failed logins to prevent breaking the login flow
                error_log('Failed to log login failure: ' . $e->getMessage());
            }
            Response::error('Invalid credentials', null, 401);
        }

        if ($user['status'] !== 'active') {
            Response::error('Account is inactive', null, 403);
        }

        $token = JWT::encode(['user_id' => $user['id'], 'role' => $user['role']]);
        $refreshToken = JWT::generateRefreshToken();
        $expiresAt = date('Y-m-d H:i:s', time() + JWT_REFRESH_EXPIRY);
        $this->refreshTokenModel->create($user['id'], $refreshToken, $expiresAt);

        $this->auditLog->create('login_success', 'user', $user['id'], $user['id'], $_SERVER['REMOTE_ADDR'] ?? null, ['username' => $user['username']]);

        Response::success('Login successful', [
            'access_token' => $token,
            'refresh_token' => $refreshToken,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'role' => $user['role'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name']
            ]
        ]);
    }

    public function register() {
        $data = json_decode(file_get_contents('php://input'), true);
        $data = Validator::sanitize($data);

        $errors = Validator::validate($data, [
            'username' => 'required|min:3|max:50',
            'email' => 'required|email',
            'password' => 'required|min:6',
            'first_name' => 'required|max:50',
            'last_name' => 'required|max:50'
        ]);

        if ($errors) {
            Response::error('Validation failed', $errors, 400);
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
            'role' => 'customer',
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'phone' => $data['phone'] ?? null,
            'status' => 'active'
        ]);

        $this->auditLog->create('user_create', 'user', $userId, $userId, $_SERVER['REMOTE_ADDR'] ?? null, ['username' => $data['username'], 'role' => 'customer']);

        Response::success('Registration successful', ['user_id' => $userId], 201);
    }

    public function refresh() {
        $data = json_decode(file_get_contents('php://input'), true);
        $refreshToken = $data['refresh_token'] ?? '';

        if (empty($refreshToken)) {
            Response::error('Refresh token required', null, 400);
        }

        $tokenData = $this->refreshTokenModel->findByToken($refreshToken);
        if (!$tokenData) {
            Response::error('Invalid refresh token', null, 401);
        }

        $newToken = JWT::encode(['user_id' => $tokenData['user_id'], 'role' => $tokenData['role']]);
        $newRefreshToken = JWT::generateRefreshToken();
        $expiresAt = date('Y-m-d H:i:s', time() + JWT_REFRESH_EXPIRY);

        $this->refreshTokenModel->deleteByToken($refreshToken);
        $this->refreshTokenModel->create($tokenData['user_id'], $newRefreshToken, $expiresAt);

        Response::success('Token refreshed', [
            'access_token' => $newToken,
            'refresh_token' => $newRefreshToken
        ]);
    }

    public function logout() {
        require_once __DIR__ . '/../middleware/auth.php';
        $user = authenticate();

        $data = json_decode(file_get_contents('php://input'), true);
        $refreshToken = $data['refresh_token'] ?? '';

        if (!empty($refreshToken)) {
            $this->refreshTokenModel->deleteByToken($refreshToken);
        } else {
            $this->refreshTokenModel->deleteByUserId($user['user_id']);
        }

        Response::success('Logged out successfully');
    }
}
