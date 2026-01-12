<?php
require_once __DIR__ . '/../utils/jwt.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../config/db.php';

function authenticate() {
    // Try to read the Authorization header from common server vars.
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    if (empty($authHeader) && isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
    }
    if (empty($authHeader) && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }

    if (empty($authHeader)) {
        Response::unauthorized('Authorization header missing');
    }

    if (strpos($authHeader, 'Bearer ') !== 0) {
        Response::unauthorized('Invalid authorization format');
    }

    $token = substr($authHeader, 7);
    $payload = JWT::decode($token);

    if (!$payload) {
        Response::unauthorized('Invalid or expired token');
    }

    // Verify user still exists and is active
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT id, username, email, role, status FROM users WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$payload['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        Response::unauthorized('User account is inactive or deleted');
    }

    return [
        'user_id' => $user['id'],
        'username' => $user['username'],
        'email' => $user['email'],
        'role' => $user['role']
    ];
}
