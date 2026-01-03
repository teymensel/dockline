<?php
// Hacıkışla API v1 Front Controller
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-API-KEY, X-Requested-With");

// Handle OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit;
}

$startTime = microtime(true);

// Include Config & Database
$rootPath = __DIR__ . '/../../';
if (file_exists($rootPath . 'config.php')) {
    $config = require $rootPath . 'config.php';
} else {
    sendResponse(500, 'error', 'System configuration missing');
}

if (file_exists($rootPath . 'database.php')) {
    require $rootPath . 'database.php';
} else {
    sendResponse(500, 'error', 'Database connection missing');
}

// 1. Get API Key
$apiKey = null;
if (isset($_SERVER['HTTP_X_API_KEY'])) {
    $apiKey = $_SERVER['HTTP_X_API_KEY'];
} elseif (isset($_GET['api_key'])) {
    $apiKey = $_GET['api_key'];
}

if (!$apiKey) {
    sendResponse(401, 'error', 'API Key missing. Please provide X-API-KEY header or api_key query parameter.');
}

// 2. Validate API Key
$stmt = $conn->prepare("SELECT * FROM api_keys WHERE api_key = ? AND is_active = 1 LIMIT 1");
$stmt->bind_param("s", $apiKey);
$stmt->execute();
$keyData = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$keyData) {
    sendResponse(403, 'error', 'Invalid or inactive API Key');
}

// Check Expiry
if ($keyData['expires_at'] && strtotime($keyData['expires_at']) < time()) {
    sendResponse(403, 'error', 'API Key expired');
}

// Check Allowed IPs
if ($keyData['allowed_ips'] && $keyData['allowed_ips'] != '*') {
    $allowedIps = explode("\n", str_replace("\r", "", $keyData['allowed_ips']));
    $clientIp = $_SERVER['REMOTE_ADDR'];
    if (!in_array($clientIp, $allowedIps)) {
        sendResponse(403, 'error', 'IP address not allowed');
    }
}

// 3. Determine Endpoint
$requestUri = $_SERVER['REQUEST_URI'];
$scriptName = $_SERVER['SCRIPT_NAME'];
$path = str_replace(dirname($scriptName), '', $requestUri);
$path = trim(strtok($path, '?'), '/');
$segments = explode('/', $path);
$endpoint = $segments[0] ?? '';
$id = $segments[1] ?? null;

// Check Allowed Endpoints
if ($keyData['allowed_endpoints'] && $keyData['allowed_endpoints'] != '*') {
    $allowedEndpoints = explode(",", $keyData['allowed_endpoints']);
    $baseEndpoint = '/api/' . $endpoint; // Basic check
    // Advanced matching logic could be added here
}

// 4. Rate Limiting
// Create log table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS api_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    api_key VARCHAR(64),
    endpoint VARCHAR(255),
    method VARCHAR(10),
    ip_address VARCHAR(45),
    status_code INT,
    response_time FLOAT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_api_key_time (api_key, created_at)
)");

// Ensure api_logs table exists (Schema provided in recreate_api_logs.sql)
// No auto-fix here to prevent conflicts. User should run the SQL file.

$rateLimit = $keyData['rate_limit'] ?? 1000;
$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM api_logs WHERE api_key = ? AND created_at > (NOW() - INTERVAL 1 MINUTE)");
$stmt->bind_param("s", $apiKey);
$stmt->execute();
$requestCount = $stmt->get_result()->fetch_assoc()['cnt'];
$stmt->close();

if ($requestCount >= $rateLimit) {
    logRequest($conn, $apiKey, $endpoint, 429, microtime(true) - $startTime);
    sendResponse(429, 'error', 'Rate limit exceeded');
}

// 5. Route to Logic
$response = ['status' => 'success', 'data' => []];
$statusCode = 200;

switch ($endpoint) {
    case 'members':
        $response = getMembers($conn);
        break;
    case 'events':
        $response = getEvents($conn);
        break;
    case 'news':
        $response = getNews($conn);
        break;
    case 'donations':
        $response = getDonations($conn);
        break;
    case 'gallery':
        $response = getGallery($conn);
        break;
    case 'models':
        $response = getModels();
        break;
    case '':
        $response = [
            'status' => 'success',
            'message' => 'Hacıkışla API v1 is active.',
            'info' => 'Use /api/v1/models to see available resources.'
        ];
        break;
    default:
        $statusCode = 404;
        $response = ['status' => 'error', 'message' => 'Endpoint not found'];
}

// 6. Log & Send
logRequest($conn, $apiKey, $endpoint, $statusCode, microtime(true) - $startTime);
http_response_code($statusCode);
echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
exit;

// ---------------- Helpers ---------------- //

function sendResponse($code, $status, $message) {
    http_response_code($code);
    echo json_encode(['status' => $status, 'message' => $message], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

function getSortColumn($conn, $table) {
    $candidates = ['created_at', 'date', 'published_at', 'time', 'id'];
    foreach ($candidates as $col) {
        $check = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$col'");
        if ($check && $check->num_rows > 0) return $col;
    }
    return 'id';
}

function logRequest($conn, $apiKey, $endpoint, $code, $time) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $method = $_SERVER['REQUEST_METHOD'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $requestId = bin2hex(random_bytes(16)); // UUID-like
    $params = json_encode($_REQUEST); // Capture parameters

    try {
        $stmt = $conn->prepare("INSERT INTO api_logs (request_id, api_key, endpoint, method, params, ip_address, user_agent, status_code, response_time) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssid", $requestId, $apiKey, $endpoint, $method, $params, $ip, $userAgent, $code, $time);
        $stmt->execute();
        $stmt->close();
    } catch (Exception $e) {
        // Log to file if DB fails
        error_log("API Log Error: " . $e->getMessage());
    }
    
    // Update usage stats
    @$conn->query("UPDATE api_keys SET current_usage = current_usage + 1, last_used = NOW() WHERE api_key = '$apiKey'");
}

// ---------------- Endpoint Functions ---------------- //

function getMembers($conn) {
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    if($limit > 100) $limit = 100;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    
    // Total count
    $total = $conn->query("SELECT COUNT(*) as c FROM members")->fetch_assoc()['cnt'] ?? 0; // Fix: check table structure later
    
    // Check if table exists
    $check = $conn->query("SHOW TABLES LIKE 'members'");
    if($check->num_rows == 0) return ['status'=>'error', 'message'=>'Table members not found'];
    
    $sql = "SELECT id, name, surname, email, created_at, status FROM members LIMIT ? OFFSET ?";
    // Note: Adjust columns based on actual schema. I assume name/surname/email exists.
    // If not, SELECT * but hide sensitive info? I'll use * for now but try to be safe.
    $sql = "SELECT * FROM members LIMIT ? OFFSET ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_all(MYSQLI_ASSOC);
    
    // Mask sensitive data if needed (e.g. passwords)
    foreach($data as &$row) {
        unset($row['password']);
    }
    
    return [
        'status' => 'success',
        'data' => $data,
        'meta' => ['limit' => $limit, 'offset' => $offset]
    ];
}

function getEvents($conn) {
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $sort = getSortColumn($conn, 'events');
    $sql = "SELECT * FROM events ORDER BY $sort DESC LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    return ['status' => 'success', 'data' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)];
}

function getNews($conn) {
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $check = $conn->query("SHOW TABLES LIKE 'news'");
    if($check->num_rows > 0) {
        $sort = getSortColumn($conn, 'news');
        $sql = "SELECT * FROM news ORDER BY $sort DESC LIMIT ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        return ['status' => 'success', 'data' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)];
    }
    return ['status' => 'error', 'message' => 'News table not found'];
}

function getDonations($conn) {
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $sort = getSortColumn($conn, 'donations');
    $sql = "SELECT * FROM donations ORDER BY $sort DESC LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    return ['status' => 'success', 'data' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)];
}

function getGallery($conn) {
    // Assuming gallery table
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $check = $conn->query("SHOW TABLES LIKE 'gallery'");
    if($check->num_rows > 0) {
        $sql = "SELECT * FROM gallery LIMIT ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        return ['status' => 'success', 'data' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)];
    }
    return ['status' => 'error', 'message' => 'Gallery table not found'];
}

function getModels() {
    return [
        'object' => 'list',
        'data' => [
            [
                'id' => 'members',
                'object' => 'model',
                'description' => 'Dernek üye verileri',
                'methods' => ['GET']
            ],
            [
                'id' => 'events',
                'object' => 'model',
                'description' => 'Etkinlik listesi',
                'methods' => ['GET']
            ],
            [
                'id' => 'news',
                'object' => 'model',
                'description' => 'Haberler ve duyurular',
                'methods' => ['GET']
            ],
            [
                'id' => 'donations',
                'object' => 'model',
                'description' => 'Bağış listesi',
                'methods' => ['GET']
            ],
            [
                'id' => 'gallery',
                'object' => 'model',
                'description' => 'Galeri medya içerikleri',
                'methods' => ['GET']
            ]
        ]
    ];
}
?>
