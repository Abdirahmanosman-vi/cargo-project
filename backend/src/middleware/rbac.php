<?php
require_once __DIR__ . '/../utils/response.php';

function requireRole($allowedRoles) {
    $user = $GLOBALS['current_user'] ?? null;
    
    if (!$user) {
        Response::unauthorized('Authentication required');
    }

    if (!in_array($user['role'], $allowedRoles)) {
        Response::forbidden('Insufficient permissions');
    }
}

function requireAdmin() {
    requireRole(['admin']);
}

function requireStaff() {
    requireRole(['admin', 'staff']);
}

function requireDriver() {
    requireRole(['admin', 'staff', 'driver']);
}

function requireCustomer() {
    requireRole(['admin', 'staff', 'customer']);
}

function canAccessShipment($shipment, $user) {
    if ($user['role'] === 'admin' || $user['role'] === 'staff') {
        return true;
    }

    if ($user['role'] === 'customer') {
        return $shipment['customer_id'] == $user['user_id'];
    }

    if ($user['role'] === 'driver') {
        return $shipment['assigned_driver_id'] == $user['user_id'];
    }

    return false;
}
