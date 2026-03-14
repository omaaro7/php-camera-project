<?php
// src\public\index.php
// Initialize the application and route requests to the appropriate controllers.

use App\Controllers\CameraController;
use App\Controllers\AdminController;

require_once __DIR__ . '/../../vendor/autoload.php';

// Start the session
session_start();

$cameraController = new CameraController();
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// Remove base path from request URI
$basePath = '/hack/php-camera-project/src/public';
if (strpos($requestUri, $basePath) === 0) {
    $requestUri = substr($requestUri, strlen($basePath));
}
if (empty($requestUri)) {
    $requestUri = '/';
}

// Handle AJAX and API requests
if ($requestUri === '/get-live-streams') {
    header('Content-Type: application/json');
    echo json_encode($cameraController->getLiveFeeds());
    exit;
}

if ($method === 'POST' && $requestUri === '/start-stream') {
    header('Content-Type: application/json');
    echo json_encode($cameraController->startStream());
    exit;
}

if ($method === 'POST' && $requestUri === '/stop-stream') {
    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true);
    $streamKey = $data['streamKey'] ?? null;
    if ($streamKey) {
        echo json_encode($cameraController->stopStream($streamKey));
    } else {
        echo json_encode(['success' => false, 'error' => 'No stream key provided']);
    }
    exit;
}

// Handle page requests
header('Content-Type: text/html');

if ($requestUri === '/admin' || $requestUri === '/admin/dashboard') {
    $adminController = new AdminController();
    $adminController->showDashboard();
} else {
    $cameraController->showCameraFeed();
}
?>