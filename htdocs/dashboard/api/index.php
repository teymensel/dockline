<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'config.php';
require_once 'functions.php';

// Get request method and path
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$segments = explode('/', trim($path, '/'));

// Remove 'dashboard/api' from segments
$segments = array_slice($segments, array_search('api', $segments) + 1);

// Route handling
try {
    switch ($segments[0] ?? '') {
        case 'system':
            handleSystemRequests($method, $segments);
            break;
            
        case 'services':
            handleServiceRequests($method, $segments);
            break;
            
        case 'security':
            handleSecurityRequests($method, $segments);
            break;
            
        case 'logs':
            handleLogRequests($method, $segments);
            break;
            
        case 'analytics':
            handleAnalyticsRequests($method, $segments);
            break;
            
        case 'traffic':
            handleTrafficRequests($method, $segments);
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint not found']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error: ' . $e->getMessage()]);
}

// System endpoint handlers
function handleSystemRequests($method, $segments) {
    switch ($segments[1] ?? '') {
        case 'stats':
            if ($method === 'GET') {
                echo json_encode(getSystemStats());
            }
            break;
            
        case 'info':
            if ($method === 'GET') {
                echo json_encode(getSystemInfo());
            }
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['error' => 'System endpoint not found']);
    }
}

// Service endpoint handlers
function handleServiceRequests($method, $segments) {
    switch ($segments[1] ?? '') {
        case 'status':
            if ($method === 'GET') {
                echo json_encode(getAllServiceStatus());
            }
            break;
            
        case 'start':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $service = $data['service'] ?? '';
                echo json_encode(startService($service));
            }
            break;
            
        case 'stop':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $service = $data['service'] ?? '';
                echo json_encode(stopService($service));
            }
            break;
            
        case 'restart':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $service = $data['service'] ?? '';
                echo json_encode(restartService($service));
            }
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Service endpoint not found']);
    }
}

// Security endpoint handlers
function handleSecurityRequests($method, $segments) {
    switch ($segments[1] ?? '') {
        case 'blocked-ips':
            if ($method === 'GET') {
                echo json_encode(getBlockedIPs());
            }
            break;
            
        case 'block-ip':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $ip = $data['ip'] ?? '';
                echo json_encode(blockIP($ip));
            }
            break;
            
        case 'unblock-ip':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $ip = $data['ip'] ?? '';
                echo json_encode(unblockIP($ip));
            }
            break;
            
        case 'events':
            if ($method === 'GET') {
                $limit = $_GET['limit'] ?? 50;
                echo json_encode(getSecurityEvents($limit));
            }
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Security endpoint not found']);
    }
}

// Log endpoint handlers
function handleLogRequests($method, $segments) {
    switch ($segments[1] ?? '') {
        case 'view':
            if ($method === 'GET') {
                $type = $_GET['type'] ?? 'all';
                $lines = $_GET['lines'] ?? 100;
                echo json_encode(getLogs($type, $lines));
            }
            break;
            
        case 'search':
            if ($method === 'GET') {
                $query = $_GET['q'] ?? '';
                $type = $_GET['type'] ?? 'all';
                echo json_encode(searchLogs($query, $type));
            }
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Log endpoint not found']);
    }
}

// Analytics endpoint handlers
function handleAnalyticsRequests($method, $segments) {
    switch ($segments[1] ?? '') {
        case 'overview':
            if ($method === 'GET') {
                echo json_encode(getAnalyticsOverview());
            }
            break;
            
        case 'countries':
            if ($method === 'GET') {
                echo json_encode(getCountryStats());
            }
            break;
            
        case 'pages':
            if ($method === 'GET') {
                echo json_encode(getPageStats());
            }
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Analytics endpoint not found']);
    }
}

// Traffic endpoint handlers
function handleTrafficRequests($method, $segments) {
    switch ($segments[1] ?? '') {
        case 'realtime':
            if ($method === 'GET') {
                echo json_encode(getRealtimeTraffic());
            }
            break;
            
        case 'active-users':
            if ($method === 'GET') {
                echo json_encode(getActiveUsers());
            }
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Traffic endpoint not found']);
    }
}
?>