<?php
require_once 'config.php';

// System Stats Functions
function getSystemStats() {
    $stats = [
        'cpu_usage' => getCPUUsage(),
        'memory_usage' => getMemoryUsage(),
        'disk_usage' => getDiskUsage(),
        'network_usage' => getNetworkUsage(),
        'uptime' => getSystemUptime(),
        'load_average' => getLoadAverage(),
        'timestamp' => time()
    ];
    
    return $stats;
}

function getCPUUsage() {
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        // Windows implementation
        $output = shell_exec('wmic cpu get loadpercentage /value');
        if ($output) {
            preg_match('/LoadPercentage=(\d+)/', $output, $matches);
            return isset($matches[1]) ? (int)$matches[1] : 0;
        }
    } else {
        // Linux implementation
        $load = sys_getloadavg();
        return $load ? round($load[0] * 100 / 4, 2) : 0; // Assuming 4 cores
    }
    return rand(10, 90); // Fallback simulation
}

function getMemoryUsage() {
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        // Windows implementation
        $output = shell_exec('wmic OS get TotalVisibleMemorySize,FreePhysicalMemory /value');
        if ($output) {
            preg_match('/FreePhysicalMemory=(\d+)/', $output, $free);
            preg_match('/TotalVisibleMemorySize=(\d+)/', $output, $total);
            
            if (isset($free[1]) && isset($total[1])) {
                $free_mb = round($free[1] / 1024);
                $total_mb = round($total[1] / 1024);
                $used_mb = $total_mb - $free_mb;
                $usage_percent = round(($used_mb / $total_mb) * 100, 2);
                
                return [
                    'used' => $used_mb,
                    'total' => $total_mb,
                    'free' => $free_mb,
                    'percent' => $usage_percent
                ];
            }
        }
    } else {
        // Linux implementation
        $meminfo = file_get_contents('/proc/meminfo');
        if ($meminfo) {
            preg_match('/MemTotal:\s+(\d+)/', $meminfo, $total);
            preg_match('/MemAvailable:\s+(\d+)/', $meminfo, $available);
            
            if (isset($total[1]) && isset($available[1])) {
                $total_kb = $total[1];
                $available_kb = $available[1];
                $used_kb = $total_kb - $available_kb;
                $usage_percent = round(($used_kb / $total_kb) * 100, 2);
                
                return [
                    'used' => round($used_kb / 1024),
                    'total' => round($total_kb / 1024),
                    'free' => round($available_kb / 1024),
                    'percent' => $usage_percent
                ];
            }
        }
    }
    
    // Fallback simulation
    $total = 8192; // 8GB
    $used = rand(2048, 6144);
    return [
        'used' => $used,
        'total' => $total,
        'free' => $total - $used,
        'percent' => round(($used / $total) * 100, 2)
    ];
}

function getDiskUsage() {
    $disk_total = disk_total_space(DOCKLINE_ROOT);
    $disk_free = disk_free_space(DOCKLINE_ROOT);
    
    if ($disk_total && $disk_free) {
        $disk_used = $disk_total - $disk_free;
        $usage_percent = round(($disk_used / $disk_total) * 100, 2);
        
        return [
            'used' => round($disk_used / 1024 / 1024 / 1024, 2), // GB
            'total' => round($disk_total / 1024 / 1024 / 1024, 2), // GB
            'free' => round($disk_free / 1024 / 1024 / 1024, 2), // GB
            'percent' => $usage_percent
        ];
    }
    
    // Fallback simulation
    return [
        'used' => rand(50, 200),
        'total' => 500,
        'free' => rand(300, 450),
        'percent' => rand(10, 40)
    ];
}

function getNetworkUsage() {
    // This is a simplified implementation
    // In production, you would track actual network interfaces
    return [
        'bytes_in' => rand(1000000, 10000000),
        'bytes_out' => rand(500000, 5000000),
        'packets_in' => rand(1000, 10000),
        'packets_out' => rand(500, 5000)
    ];
}

function getSystemUptime() {
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        $output = shell_exec('wmic OS get LastBootUpTime /value');
        if ($output) {
            preg_match('/LastBootUpTime=(\d{4})(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})/', $output, $matches);
            if ($matches) {
                $boot_time = mktime($matches[5], $matches[6], 0, $matches[3], $matches[4], $matches[1]);
                return time() - $boot_time;
            }
        }
    } else {
        $uptime = file_get_contents('/proc/uptime');
        if ($uptime) {
            return (int)floatval(explode(' ', $uptime)[0]);
        }
    }
    
    return rand(86400, 604800); // 1-7 days simulation
}

function getLoadAverage() {
    if (function_exists('sys_getloadavg')) {
        return sys_getloadavg();
    }
    
    // Windows doesn't have load average, simulate it
    return [rand(10, 80) / 100, rand(10, 80) / 100, rand(10, 80) / 100];
}

function getSystemInfo() {
    return [
        'os' => php_uname('s'),
        'hostname' => php_uname('n'),
        'architecture' => php_uname('m'),
        'php_version' => phpversion(),
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? DOCKLINE_ROOT,
        'server_admin' => $_SERVER['SERVER_ADMIN'] ?? 'admin@localhost'
    ];
}

// Service Management Functions
function getAllServiceStatus() {
    global $SERVICES;
    $status = [];
    
    foreach ($SERVICES as $service => $config) {
        $status[$service] = getServiceStatus($service);
    }
    
    return $status;
}

function getServiceStatus($service) {
    global $SERVICES;
    
    if (!isset($SERVICES[$service])) {
        return ['status' => 'unknown', 'message' => 'Service not found'];
    }
    
    $config = $SERVICES[$service];
    $is_running = isServiceRunning($service);
    
    return [
        'name' => $config['name'],
        'status' => $is_running ? 'running' : 'stopped',
        'port' => $config['port'],
        'pid' => $is_running ? getServicePID($service) : null,
        'uptime' => $is_running ? getServiceUptime($service) : null,
        'last_check' => time()
    ];
}

function isServiceRunning($service) {
    global $SERVICES;
    
    if (!isset($SERVICES[$service])) {
        return false;
    }
    
    $config = $SERVICES[$service];
    
    // Check if port is listening
    if (isset($config['port'])) {
        $connection = @fsockopen('localhost', $config['port'], $errno, $errstr, 1);
        if ($connection) {
            fclose($connection);
            return true;
        }
    }
    
    // Check if process is running (Windows specific)
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        $executable_name = basename($config['executable']);
        $output = shell_exec("tasklist /FI \"IMAGENAME eq {$executable_name}\" /FO CSV");
        
        if ($output && strpos($output, $executable_name) !== false) {
            return true;
        }
    }
    
    return false;
}

function getServicePID($service) {
    global $SERVICES;
    
    if (!isset($SERVICES[$service])) {
        return null;
    }
    
    $config = $SERVICES[$service];
    
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        $executable_name = basename($config['executable']);
        $output = shell_exec("tasklist /FI \"IMAGENAME eq {$executable_name}\" /FO CSV");
        
        if ($output) {
            $lines = explode("\n", $output);
            foreach ($lines as $line) {
                if (strpos($line, $executable_name) !== false) {
                    $parts = str_getcsv($line);
                    return isset($parts[1]) ? (int)str_replace('"', '', $parts[1]) : null;
                }
            }
        }
    }
    
    return null;
}

function getServiceUptime($service) {
    $pid = getServicePID($service);
    if (!$pid) {
        return null;
    }
    
    // This is a simplified implementation
    return rand(3600, 86400); // 1-24 hours simulation
}

function startService($service) {
    global $SERVICES;
    
    if (!isset($SERVICES[$service])) {
        return ['success' => false, 'error' => 'Service not found'];
    }
    
    if (isServiceRunning($service)) {
        return ['success' => false, 'error' => 'Service is already running'];
    }
    
    $config = $SERVICES[$service];
    
    // Log the start attempt
    logSecurityEvent('service_start', "Attempting to start {$config['name']}", getClientIP(), 'info');
    
    // Execute start command based on service type
    $success = false;
    
    switch ($service) {
        case 'apache':
            $success = startApacheService();
            break;
        case 'mysql':
            $success = startMySQLService();
            break;
        case 'postgresql':
            $success = startPostgreSQLService();
            break;
        case 'filezilla':
            $success = startFileZillaService();
            break;
        case 'mercury':
            $success = startMercuryService();
            break;
        case 'tomcat':
            $success = startTomcatService();
            break;
        default:
            return ['success' => false, 'error' => 'Unknown service'];
    }
    
    if ($success) {
        logSecurityEvent('service_start', "Successfully started {$config['name']}", getClientIP(), 'info');
        return ['success' => true, 'message' => "{$config['name']} started successfully"];
    } else {
        logSecurityEvent('service_start_failed', "Failed to start {$config['name']}", getClientIP(), 'error');
        return ['success' => false, 'error' => "Failed to start {$config['name']}"];
    }
}

function stopService($service) {
    global $SERVICES;
    
    if (!isset($SERVICES[$service])) {
        return ['success' => false, 'error' => 'Service not found'];
    }
    
    if (!isServiceRunning($service)) {
        return ['success' => false, 'error' => 'Service is not running'];
    }
    
    $config = $SERVICES[$service];
    
    // Log the stop attempt
    logSecurityEvent('service_stop', "Attempting to stop {$config['name']}", getClientIP(), 'info');
    
    // Execute stop command based on service type
    $success = false;
    
    switch ($service) {
        case 'apache':
            $success = stopApacheService();
            break;
        case 'mysql':
            $success = stopMySQLService();
            break;
        case 'postgresql':
            $success = stopPostgreSQLService();
            break;
        case 'filezilla':
            $success = stopFileZillaService();
            break;
        case 'mercury':
            $success = stopMercuryService();
            break;
        case 'tomcat':
            $success = stopTomcatService();
            break;
        default:
            return ['success' => false, 'error' => 'Unknown service'];
    }
    
    if ($success) {
        logSecurityEvent('service_stop', "Successfully stopped {$config['name']}", getClientIP(), 'info');
        return ['success' => true, 'message' => "{$config['name']} stopped successfully"];
    } else {
        logSecurityEvent('service_stop_failed', "Failed to stop {$config['name']}", getClientIP(), 'error');
        return ['success' => false, 'error' => "Failed to stop {$config['name']}"];
    }
}

function restartService($service) {
    $stop_result = stopService($service);
    if (!$stop_result['success']) {
        return $stop_result;
    }
    
    // Wait a moment before starting
    sleep(2);
    
    return startService($service);
}

// Individual service start/stop functions
function startApacheService() {
    $command = '"' . APACHE_PATH . 'bin/httpd.exe" -D FOREGROUND';
    return executeServiceCommand($command, true);
}

function stopApacheService() {
    $command = '"' . APACHE_PATH . 'bin/httpd.exe" -k shutdown';
    return executeServiceCommand($command);
}

function startMySQLService() {
    $command = '"' . MYSQL_PATH . 'bin/mysqld.exe" --defaults-file="' . MYSQL_PATH . 'my.cnf"';
    return executeServiceCommand($command, true);
}

function stopMySQLService() {
    $command = '"' . MYSQL_PATH . 'bin/mysqladmin.exe" -u root shutdown';
    return executeServiceCommand($command);
}

function startPostgreSQLService() {
    $command = '"' . POSTGRESQL_PATH . 'bin/postgres.exe" -D "' . POSTGRESQL_PATH . 'data"';
    return executeServiceCommand($command, true);
}

function stopPostgreSQLService() {
    $command = '"' . POSTGRESQL_PATH . 'bin/pg_ctl.exe" -D "' . POSTGRESQL_PATH . 'data" -m fast stop';
    return executeServiceCommand($command);
}

function startFileZillaService() {
    $command = '"' . FILEZILLA_PATH . 'FileZilla Server.exe"';
    return executeServiceCommand($command, true);
}

function stopFileZillaService() {
    return killServiceByName('FileZilla Server.exe');
}

function startMercuryService() {
    $command = '"' . MERCURY_PATH . 'mercury.exe"';
    return executeServiceCommand($command, true);
}

function stopMercuryService() {
    return killServiceByName('mercury.exe');
}

function startTomcatService() {
    $command = '"' . TOMCAT_PATH . 'bin/catalina.bat" start';
    return executeServiceCommand($command, true);
}

function stopTomcatService() {
    $command = '"' . TOMCAT_PATH . 'bin/catalina.bat" stop';
    return executeServiceCommand($command);
}

function executeServiceCommand($command, $background = false) {
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        if ($background) {
            $command = "start /B " . $command;
        }
        
        $output = shell_exec($command . " 2>&1");
        
        // Check if command was successful (very basic check)
        return $output !== null;
    }
    
    return false;
}

function killServiceByName($process_name) {
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        $command = "taskkill /F /IM \"$process_name\"";
        $output = shell_exec($command . " 2>&1");
        
        return $output !== null && strpos($output, "SUCCESS") !== false;
    }
    
    return false;
}

// Security Functions
function getBlockedIPs() {
    $blocked_ips = json_decode(file_get_contents(BLOCKED_IPS_FILE), true) ?: [];
    return $blocked_ips;
}

function blockIP($ip) {
    if (!isValidIP($ip)) {
        return ['success' => false, 'error' => 'Invalid IP address'];
    }
    
    $blocked_ips = getBlockedIPs();
    
    // Check if IP is already blocked
    foreach ($blocked_ips as $blocked) {
        if ($blocked['ip'] === $ip) {
            return ['success' => false, 'error' => 'IP is already blocked'];
        }
    }
    
    // Add IP to blocked list
    $blocked_entry = [
        'ip' => $ip,
        'blocked_at' => date('Y-m-d H:i:s'),
        'blocked_by' => getClientIP(),
        'reason' => 'Manual block',
        'country' => getCountryFromIP($ip)
    ];
    
    $blocked_ips[] = $blocked_entry;
    
    // Keep only last MAX_BLOCKED_IPS entries
    $blocked_ips = array_slice($blocked_ips, -MAX_BLOCKED_IPS);
    
    file_put_contents(BLOCKED_IPS_FILE, json_encode($blocked_ips, JSON_PRETTY_PRINT));
    
    logSecurityEvent('ip_blocked', "IP $ip has been blocked", $ip, 'warning');
    
    return ['success' => true, 'message' => "IP $ip has been blocked"];
}

function unblockIP($ip) {
    $blocked_ips = getBlockedIPs();
    $found = false;
    
    foreach ($blocked_ips as $key => $blocked) {
        if ($blocked['ip'] === $ip) {
            unset($blocked_ips[$key]);
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        return ['success' => false, 'error' => 'IP is not blocked'];
    }
    
    $blocked_ips = array_values($blocked_ips); // Re-index array
    file_put_contents(BLOCKED_IPS_FILE, json_encode($blocked_ips, JSON_PRETTY_PRINT));
    
    logSecurityEvent('ip_unblocked', "IP $ip has been unblocked", $ip, 'info');
    
    return ['success' => true, 'message' => "IP $ip has been unblocked"];
}

function getSecurityEvents($limit = 50) {
    $events = json_decode(file_get_contents(SECURITY_EVENTS_FILE), true) ?: [];
    return array_slice($events, 0, $limit);
}

// Log Functions
function getLogs($type = 'all', $lines = 100) {
    $logs = [];
    
    switch ($type) {
        case 'apache':
            $logs = getApacheLogs($lines);
            break;
        case 'mysql':
            $logs = getMySQLLogs($lines);
            break;
        case 'postgresql':
            $logs = getPostgreSQLLogs($lines);
            break;
        case 'security':
            $logs = getSecurityLogs($lines);
            break;
        case 'error':
            $logs = getErrorLogs($lines);
            break;
        case 'all':
        default:
            $logs = getAllLogs($lines);
            break;
    }
    
    return $logs;
}

function getApacheLogs($lines = 100) {
    $log_file = APACHE_LOG . 'access.log';
    return readLogFile($log_file, $lines);
}

function getMySQLLogs($lines = 100) {
    $log_file = MYSQL_LOG . 'mysql.log';
    return readLogFile($log_file, $lines);
}

function getPostgreSQLLogs($lines = 100) {
    $log_file = POSTGRESQL_LOG . 'postgresql.log';
    return readLogFile($log_file, $lines);
}

function getSecurityLogs($lines = 100) {
    $events = getSecurityEvents($lines);
    $logs = [];
    
    foreach ($events as $event) {
        $logs[] = "[{$event['timestamp']}] {$event['severity']}: {$event['message']} (IP: {$event['ip']})";
    }
    
    return $logs;
}

function getErrorLogs($lines = 100) {
    $log_file = SYSTEM_LOG . 'php_errors.log';
    return readLogFile($log_file, $lines);
}

function getAllLogs($lines = 100) {
    $logs = [];
    
    // Combine logs from different sources
    $logs = array_merge($logs, getApacheLogs($lines / 4));
    $logs = array_merge($logs, getMySQLLogs($lines / 4));
    $logs = array_merge($logs, getSecurityLogs($lines / 4));
    $logs = array_merge($logs, getErrorLogs($lines / 4));
    
    // Sort by timestamp (this is a simplified approach)
    sort($logs);
    
    return array_slice($logs, -$lines);
}

function readLogFile($file, $lines = 100) {
    if (!file_exists($file)) {
        return ["Log file not found: $file"];
    }
    
    $log_lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    if (!$log_lines) {
        return ["Log file is empty: $file"];
    }
    
    return array_slice($log_lines, -$lines);
}

function searchLogs($query, $type = 'all') {
    $logs = getLogs($type, MAX_LOG_LINES);
    $results = [];
    
    foreach ($logs as $log) {
        if (stripos($log, $query) !== false) {
            $results[] = $log;
        }
    }
    
    return $results;
}

// Analytics Functions
function getAnalyticsOverview() {
    // This would typically come from a database
    // For now, we'll return sample data
    return [
        'total_visits' => rand(10000, 50000),
        'unique_visitors' => rand(5000, 25000),
        'page_views' => rand(20000, 100000),
        'bounce_rate' => rand(30, 70),
        'avg_session_duration' => rand(120, 600), // seconds
        'top_pages' => [
            ['page' => '/index.php', 'views' => rand(1000, 5000)],
            ['page' => '/dashboard/', 'views' => rand(500, 2000)],
            ['page' => '/admin/', 'views' => rand(200, 1000)],
            ['page' => '/api/data', 'views' => rand(100, 500)],
            ['page' => '/login.php', 'views' => rand(50, 200)]
        ]
    ];
}

function getCountryStats() {
    return [
        'TR' => ['name' => 'Turkey', 'visits' => rand(5000, 15000), 'percentage' => 45],
        'US' => ['name' => 'United States', 'visits' => rand(3000, 8000), 'percentage' => 23],
        'DE' => ['name' => 'Germany', 'visits' => rand(1000, 4000), 'percentage' => 12],
        'GB' => ['name' => 'United Kingdom', 'visits' => rand(800, 2500), 'percentage' => 8],
        'FR' => ['name' => 'France', 'visits' => rand(600, 2000), 'percentage' => 6],
        'XX' => ['name' => 'Other', 'visits' => rand(400, 1500), 'percentage' => 6]
    ];
}

function getPageStats() {
    return [
        ['page' => '/index.php', 'views' => rand(5000, 15000), 'unique' => rand(3000, 10000)],
        ['page' => '/dashboard/', 'views' => rand(2000, 8000), 'unique' => rand(1500, 6000)],
        ['page' => '/admin/', 'views' => rand(1000, 4000), 'unique' => rand(800, 3000)],
        ['page' => '/api/data', 'views' => rand(500, 2000), 'unique' => rand(400, 1500)],
        ['page' => '/login.php', 'views' => rand(200, 1000), 'unique' => rand(150, 800)]
    ];
}

// Traffic Functions
function getRealtimeTraffic() {
    // Generate random real-time traffic data
    $traffic = [];
    $countries = ['TR', 'US', 'DE', 'GB', 'FR', 'XX'];
    $pages = ['/index.php', '/dashboard/', '/admin/', '/api/data', '/login.php'];
    $ips = ['192.168.1.', '203.45.67.', '85.108.45.', '176.88.123.', '91.145.67.'];
    
    for ($i = 0; $i < rand(5, 20); $i++) {
        $ip = $ips[array_rand($ips)] . rand(1, 254);
        $country = $countries[array_rand($countries)];
        $page = $pages[array_rand($pages)];
        
        $traffic[] = [
            'ip' => $ip,
            'country' => $country,
            'page' => $page,
            'timestamp' => time() - rand(0, 300), // Last 5 minutes
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
        ];
    }
    
    // Sort by timestamp descending
    usort($traffic, function($a, $b) {
        return $b['timestamp'] - $a['timestamp'];
    });
    
    return $traffic;
}

function getActiveUsers() {
    return [
        'current' => rand(10, 100),
        'today' => rand(500, 2000),
        'this_week' => rand(3000, 10000),
        'this_month' => rand(15000, 50000)
    ];
}

// Cache helper functions
function getCacheKey($prefix, $params = []) {
    return $prefix . '_' . md5(serialize($params));
}

function getCache($key) {
    $cache_file = SYSTEM_LOG . 'cache_' . $key . '.json';
    
    if (file_exists($cache_file)) {
        $data = json_decode(file_get_contents($cache_file), true);
        
        if ($data && $data['expires'] > time()) {
            return $data['data'];
        }
    }
    
    return null;
}

function setCache($key, $data, $duration = null) {
    if ($duration === null) {
        $duration = CACHE_DURATION;
    }
    
    $cache_file = SYSTEM_LOG . 'cache_' . $key . '.json';
    $cache_data = [
        'data' => $data,
        'expires' => time() + $duration
    ];
    
    file_put_contents($cache_file, json_encode($cache_data));
}

function clearCache($pattern = '*') {
    $cache_files = glob(SYSTEM_LOG . 'cache_' . $pattern . '.json');
    foreach ($cache_files as $file) {
        unlink($file);
    }
}
?>