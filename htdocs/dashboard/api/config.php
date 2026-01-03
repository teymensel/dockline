<?php
// Dockline Control Panel API Configuration

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'dockline_dashboard');
define('DB_USER', 'root');
define('DB_PASS', '');

// Paths configuration
define('DOCKLINE_ROOT', 'C:/dockline/');
define('APACHE_PATH', DOCKLINE_ROOT . 'apache/');
define('MYSQL_PATH', DOCKLINE_ROOT . 'mysql/');
define('POSTGRESQL_PATH', DOCKLINE_ROOT . 'postgresql/');
define('FILEZILLA_PATH', DOCKLINE_ROOT . 'filezilla/');
define('MERCURY_PATH', DOCKLINE_ROOT . 'mercury/');
define('TOMCAT_PATH', DOCKLINE_ROOT . 'tomcat/');

// Log paths
define('APACHE_LOG', APACHE_PATH . 'logs/');
define('MYSQL_LOG', MYSQL_PATH . 'logs/');
define('POSTGRESQL_LOG', POSTGRESQL_PATH . 'logs/');
define('SYSTEM_LOG', DOCKLINE_ROOT . 'logs/');

// Service configuration
$SERVICES = [
    'apache' => [
        'name' => 'Apache Web Server',
        'executable' => APACHE_PATH . 'bin/httpd.exe',
        'config' => APACHE_PATH . 'conf/httpd.conf',
        'port' => 80,
        'ssl_port' => 443,
        'log_file' => APACHE_LOG . 'access.log',
        'error_log' => APACHE_LOG . 'error.log'
    ],
    'mysql' => [
        'name' => 'MySQL Database',
        'executable' => MYSQL_PATH . 'bin/mysqld.exe',
        'config' => MYSQL_PATH . 'my.cnf',
        'port' => 3306,
        'log_file' => MYSQL_LOG . 'mysql.log',
        'error_log' => MYSQL_LOG . 'error.log'
    ],
    'postgresql' => [
        'name' => 'PostgreSQL Database',
        'executable' => POSTGRESQL_PATH . 'bin/postgres.exe',
        'config' => POSTGRESQL_PATH . 'config/postgresql.conf',
        'port' => 5432,
        'log_file' => POSTGRESQL_LOG . 'postgresql.log',
        'error_log' => POSTGRESQL_LOG . 'error.log'
    ],
    'filezilla' => [
        'name' => 'FileZilla FTP Server',
        'executable' => FILEZILLA_PATH . 'FileZilla Server.exe',
        'config' => FILEZILLA_PATH . 'FileZilla Server.xml',
        'port' => 21,
        'log_file' => FILEZILLA_PATH . 'logs/filezilla.log',
        'error_log' => FILEZILLA_PATH . 'logs/error.log'
    ],
    'mercury' => [
        'name' => 'Mercury Mail Server',
        'executable' => MERCURY_PATH . 'mercury.exe',
        'config' => MERCURY_PATH . 'mercury.ini',
        'port' => 25,
        'log_file' => MERCURY_PATH . 'logs/mercury.log',
        'error_log' => MERCURY_PATH . 'logs/error.log'
    ],
    'tomcat' => [
        'name' => 'Apache Tomcat',
        'executable' => TOMCAT_PATH . 'bin/catalina.bat',
        'config' => TOMCAT_PATH . 'conf/server.xml',
        'port' => 8080,
        'log_file' => TOMCAT_PATH . 'logs/catalina.out',
        'error_log' => TOMCAT_PATH . 'logs/error.log'
    ]
];

// Security configuration
define('BLOCKED_IPS_FILE', SYSTEM_LOG . 'blocked_ips.json');
define('SECURITY_EVENTS_FILE', SYSTEM_LOG . 'security_events.json');
define('ACCESS_LOG_FILE', SYSTEM_LOG . 'access.log');

// API configuration
define('API_VERSION', '1.0');
define('MAX_LOG_LINES', 1000);
define('CACHE_DURATION', 30); // seconds
define('MAX_BLOCKED_IPS', 1000);

// Country IP ranges (simplified for demo)
$COUNTRY_IP_RANGES = [
    'TR' => ['85.108.0.0/16', '176.88.0.0/16', '78.160.0.0/16'],
    'US' => ['8.8.0.0/16', '173.194.0.0/16', '74.125.0.0/16'],
    'DE' => ['85.114.0.0/16', '92.60.0.0/16', '176.74.0.0/16'],
    'GB' => ['81.2.0.0/16', '92.40.0.0/16', '151.224.0.0/16'],
    'FR' => ['80.12.0.0/16', '90.0.0.0/16', '176.162.0.0/16']
];

// Performance thresholds
define('CPU_WARNING_THRESHOLD', 70);
define('CPU_CRITICAL_THRESHOLD', 90);
define('MEMORY_WARNING_THRESHOLD', 80);
define('MEMORY_CRITICAL_THRESHOLD', 95);
define('DISK_WARNING_THRESHOLD', 80);
define('DISK_CRITICAL_THRESHOLD', 95);

// Rate limiting configuration
define('RATE_LIMIT_REQUESTS', 100); // requests per minute
define('RATE_LIMIT_WINDOW', 60); // seconds
define('RATE_LIMIT_BAN_DURATION', 3600); // seconds (1 hour)

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', SYSTEM_LOG . 'php_errors.log');

// Timezone
date_default_timezone_set('Europe/Istanbul');

// CORS settings
$ALLOWED_ORIGINS = [
    'http://localhost',
    'http://127.0.0.1',
    'http://localhost:80',
    'http://127.0.0.1:80'
];

// Session configuration
session_start();

// Database connection helper
function getDatabase() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // If database connection fails, use file-based storage
            error_log("Database connection failed: " . $e->getMessage());
            $pdo = false;
        }
    }
    
    return $pdo;
}

// Create necessary directories if they don't exist
$directories = [
    SYSTEM_LOG,
    APACHE_LOG,
    MYSQL_LOG,
    POSTGRESQL_LOG
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Initialize blocked IPs file if it doesn't exist
if (!file_exists(BLOCKED_IPS_FILE)) {
    file_put_contents(BLOCKED_IPS_FILE, json_encode([]));
}

// Initialize security events file if it doesn't exist
if (!file_exists(SECURITY_EVENTS_FILE)) {
    file_put_contents(SECURITY_EVENTS_FILE, json_encode([]));
}

// Helper function to log security events
function logSecurityEvent($type, $message, $ip = null, $severity = 'info') {
    $event = [
        'timestamp' => date('Y-m-d H:i:s'),
        'type' => $type,
        'message' => $message,
        'ip' => $ip ?: $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'severity' => $severity,
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
    ];
    
    $events = json_decode(file_get_contents(SECURITY_EVENTS_FILE), true) ?: [];
    array_unshift($events, $event);
    
    // Keep only last 1000 events
    $events = array_slice($events, 0, 1000);
    
    file_put_contents(SECURITY_EVENTS_FILE, json_encode($events, JSON_PRETTY_PRINT));
}

// Helper function to get client IP
function getClientIP() {
    $ip_keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($ip_keys as $key) {
        if (array_key_exists($key, $_SERVER) && !empty($_SERVER[$key])) {
            $ip = $_SERVER[$key];
            if (strpos($ip, ',') !== false) {
                $ip = explode(',', $ip)[0];
            }
            return trim($ip);
        }
    }
    return 'unknown';
}

// Helper function to validate IP address
function isValidIP($ip) {
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

// Helper function to get country from IP (simplified)
function getCountryFromIP($ip) {
    global $COUNTRY_IP_RANGES;
    
    // This is a simplified implementation
    // In production, you would use a proper GeoIP database
    foreach ($COUNTRY_IP_RANGES as $country => $ranges) {
        foreach ($ranges as $range) {
            if (ip_in_range($ip, $range)) {
                return $country;
            }
        }
    }
    
    return 'XX'; // Unknown country
}

// Helper function to check if IP is in range
function ip_in_range($ip, $range) {
    if (strpos($range, '/') == false) {
        $range .= '/32';
    }
    
    list($range, $netmask) = explode('/', $range, 2);
    $range_decimal = ip2long($range);
    $ip_decimal = ip2long($ip);
    $wildcard_decimal = pow(2, (32 - $netmask)) - 1;
    $netmask_decimal = ~ $wildcard_decimal;
    
    return (($ip_decimal & $netmask_decimal) == ($range_decimal & $netmask_decimal));
}

// Rate limiting helper
function checkRateLimit($ip) {
    $cache_file = SYSTEM_LOG . 'rate_limit_' . md5($ip) . '.json';
    $now = time();
    
    if (file_exists($cache_file)) {
        $data = json_decode(file_get_contents($cache_file), true);
        $data['requests'] = array_filter($data['requests'], function($timestamp) use ($now) {
            return ($now - $timestamp) < RATE_LIMIT_WINDOW;
        });
    } else {
        $data = ['requests' => []];
    }
    
    $data['requests'][] = $now;
    
    if (count($data['requests']) > RATE_LIMIT_REQUESTS) {
        logSecurityEvent('rate_limit_exceeded', "Rate limit exceeded for IP: $ip", $ip, 'warning');
        return false;
    }
    
    file_put_contents($cache_file, json_encode($data));
    return true;
}

// Clean up old cache files periodically
if (rand(1, 100) === 1) { // 1% chance on each request
    $cache_files = glob(SYSTEM_LOG . 'rate_limit_*.json');
    $now = time();
    foreach ($cache_files as $file) {
        if (($now - filemtime($file)) > RATE_LIMIT_WINDOW) {
            unlink($file);
        }
    }
}
?>