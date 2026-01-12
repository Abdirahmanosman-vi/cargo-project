<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/utils/response.php';




// Get request URI and method
$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];

// Remove query string
$requestUri = strtok($requestUri, '?');

// Remove base path if running in subdirectory
// Dynamically detect the base path from the script location
$scriptName = $_SERVER['SCRIPT_NAME'];
$scriptDir = dirname($scriptName);
$basePath = rtrim($scriptDir, '/');

// Try to remove the base path from request URI
$pathRemoved = false;
if ($basePath !== '/' && strpos($requestUri, $basePath) === 0) {
    $requestUri = substr($requestUri, strlen($basePath));
    $pathRemoved = true;
}

// If base path wasn't found, try common paths
if (!$pathRemoved) {
    $commonPaths = ['/Cargo/backend/public', '/cargo-cpms/backend/public', '/backend/public'];
    foreach ($commonPaths as $path) {
        if (strpos($requestUri, $path) === 0) {
            $requestUri = substr($requestUri, strlen($path));
            break;
        }
    }
}

// Remove leading/trailing slashes
$requestUri = trim($requestUri, '/');

// Split into parts
$parts = explode('/', $requestUri);

// Route: /api/v1/...
if ($parts[0] === 'api' && $parts[1] === 'v1') {
    $route = array_slice($parts, 2);
    $controller = $route[0] ?? '';
    $id = $route[1] ?? null;
    $action = $route[2] ?? null;

    try {
        // Handle shipment sub-routes first (e.g., /shipments/:id/timeline)
        if ($controller === 'shipments' && is_numeric($id) && $action) {
            require_once __DIR__ . '/../src/controllers/ShipmentController.php';
            $ctrl = new ShipmentController();
            
            if ($action === 'timeline' && $requestMethod === 'GET') {
                $ctrl->timeline($id);
                exit;
            } elseif ($action === 'approve' && $requestMethod === 'POST') {
                $ctrl->approve($id);
                exit;
            } elseif ($action === 'assign' && $requestMethod === 'POST') {
                $ctrl->assign($id);
                exit;
            } elseif ($action === 'status' && $requestMethod === 'POST') {
                $ctrl->updateStatus($id);
                exit;
            } elseif ($action === 'documents') {
                require_once __DIR__ . '/../src/controllers/DocumentController.php';
                $docCtrl = new DocumentController();
                if ($requestMethod === 'GET') {
                    $docCtrl->index($id);
                } elseif ($requestMethod === 'POST') {
                    $docCtrl->upload($id);
                }
                exit;
            } elseif ($action === 'invoice' && $requestMethod === 'POST') {
                require_once __DIR__ . '/../src/controllers/InvoiceController.php';
                $invCtrl = new InvoiceController();
                $invCtrl->create($id);
                exit;
            }
        }

        // Handle export route
        if ($controller === 'shipments' && $id === 'export' && $action === 'csv' && $requestMethod === 'GET') {
            require_once __DIR__ . '/../src/controllers/ExportController.php';
            $exportCtrl = new ExportController();
            $exportCtrl->shipmentsCSV();
            exit;
        }

        switch ($controller) {
            case 'auth':
                require_once __DIR__ . '/../src/controllers/AuthController.php';
                $ctrl = new AuthController();
                switch ($id) {
                    case 'login':
                        if ($requestMethod === 'POST') $ctrl->login();
                        break;
                    case 'register':
                        if ($requestMethod === 'POST') $ctrl->register();
                        break;
                    case 'refresh':
                        if ($requestMethod === 'POST') $ctrl->refresh();
                        break;
                    case 'logout':
                        if ($requestMethod === 'POST') $ctrl->logout();
                        break;
                    default:
                        Response::notFound('Auth endpoint not found');
                }
                break;

            case 'users':
                require_once __DIR__ . '/../src/controllers/UserController.php';
                $ctrl = new UserController();
                if ($requestMethod === 'GET' && empty($id)) {
                    $ctrl->index();
                } elseif ($requestMethod === 'GET' && $id) {
                    $ctrl->show($id);
                } elseif ($requestMethod === 'POST') {
                    $ctrl->create();
                } elseif ($requestMethod === 'PATCH' && $id) {
                    $ctrl->update($id);
                } elseif ($requestMethod === 'DELETE' && $id) {
                    $ctrl->delete($id);
                } else {
                    Response::notFound('Users endpoint not found');
                }
                break;

            case 'shipments':
                require_once __DIR__ . '/../src/controllers/ShipmentController.php';
                $ctrl = new ShipmentController();
                if ($requestMethod === 'GET' && empty($id)) {
                    $ctrl->index();
                } elseif ($requestMethod === 'GET' && is_numeric($id)) {
                    $ctrl->show($id);
                } elseif ($requestMethod === 'POST' && empty($id)) {
                    $ctrl->create();
                } elseif ($requestMethod === 'PATCH' && is_numeric($id)) {
                    $ctrl->update($id);
                } else {
                    Response::notFound('Shipments endpoint not found');
                }
                break;

            case 'routes':
                require_once __DIR__ . '/../src/controllers/RouteController.php';
                $ctrl = new RouteController();
                if ($requestMethod === 'GET' && empty($id)) {
                    $ctrl->index();
                } elseif ($requestMethod === 'GET' && $id) {
                    $ctrl->show($id);
                } elseif ($requestMethod === 'POST') {
                    $ctrl->create();
                } elseif ($requestMethod === 'PATCH' && $id) {
                    $ctrl->update($id);
                } elseif ($requestMethod === 'DELETE' && $id) {
                    $ctrl->delete($id);
                } else {
                    Response::notFound('Routes endpoint not found');
                }
                break;

            case 'vehicles':
                require_once __DIR__ . '/../src/controllers/VehicleController.php';
                $ctrl = new VehicleController();
                if ($requestMethod === 'GET' && empty($id)) {
                    $ctrl->index();
                } elseif ($requestMethod === 'GET' && $id) {
                    $ctrl->show($id);
                } elseif ($requestMethod === 'POST') {
                    $ctrl->create();
                } elseif ($requestMethod === 'PATCH' && $id) {
                    $ctrl->update($id);
                } elseif ($requestMethod === 'DELETE' && $id) {
                    $ctrl->delete($id);
                } else {
                    Response::notFound('Vehicles endpoint not found');
                }
                break;

            case 'invoices':
                require_once __DIR__ . '/../src/controllers/InvoiceController.php';
                $ctrl = new InvoiceController();
                if ($requestMethod === 'GET' && empty($id)) {
                    $ctrl->index();
                } elseif ($requestMethod === 'GET' && $id) {
                    $ctrl->show($id);
                } else {
                    Response::notFound('Invoices endpoint not found');
                }
                break;

            case 'payments':
                require_once __DIR__ . '/../src/controllers/PaymentController.php';
                $ctrl = new PaymentController();
                if ($requestMethod === 'GET' && $id) {
                    $ctrl->index($id);
                } elseif ($requestMethod === 'POST' && $id) {
                    $ctrl->create($id);
                } else {
                    Response::notFound('Payments endpoint not found');
                }
                break;

            case 'documents':
                require_once __DIR__ . '/../src/controllers/DocumentController.php';
                $ctrl = new DocumentController();
                if ($requestMethod === 'GET' && $id && $action === 'download') {
                    $ctrl->download($id);
                } else {
                    Response::notFound('Documents endpoint not found');
                }
                break;

            case 'notifications':
                require_once __DIR__ . '/../src/controllers/NotificationController.php';
                $ctrl = new NotificationController();
                if ($requestMethod === 'GET' && empty($id)) {
                    $ctrl->index();
                } elseif ($requestMethod === 'POST' && $id && $action === 'read') {
                    $ctrl->markAsRead($id);
                } elseif ($requestMethod === 'POST' && is_numeric($id) && $action === 'read') {
                    $ctrl->markAsRead($id);
                } else {
                    Response::notFound('Notifications endpoint not found');
                }
                break;

            case 'reports':
                require_once __DIR__ . '/../src/controllers/ReportController.php';
                $ctrl = new ReportController();
                if ($requestMethod === 'GET' && $id === 'kpis') {
                    $ctrl->kpis();
                } elseif ($requestMethod === 'GET' && $id === 'revenue') {
                    $ctrl->revenue();
                } elseif ($requestMethod === 'GET' && $id === 'shipments-status') {
                    $ctrl->shipmentsStatus();
                } elseif ($requestMethod === 'GET' && $id === 'performance') {
                    $ctrl->performance();
                } else {
                    Response::notFound('Reports endpoint not found');
                }
                break;

            default:
                Response::notFound('Endpoint not found');
        }
    } catch (Exception $e) {
        error_log($e->getMessage());
        error_log($e->getTraceAsString());
        Response::serverError('An error occurred: ' . $e->getMessage());
    }
} else {
    Response::notFound('API endpoint not found');
}
