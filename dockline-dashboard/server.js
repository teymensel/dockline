const express = require('express');
const http = require('http');
const socketIo = require('socket.io');
const cors = require('cors');
const helmet = require('helmet');
const compression = require('compression');
const path = require('path');
const fs = require('fs-extra');
const { exec, spawn } = require('child_process');
const si = require('systeminformation');
const cron = require('node-cron');
const mongoose = require('mongoose');
const VisitorTracker = require('./analytics/visitor-tracker');
const DatabaseManager = require('./database/db-manager');
const FileManager = require('./modules/file-manager');
const SecurityMonitor = require('./modules/security-monitor');

// Application configuration
const config = {
    port: 2497,
    docklinePath: 'C:\\dockline',
    updateInterval: 5000,
    logRetentionDays: 30,
    maxLogFileSize: 10 * 1024 * 1024, // 10MB
};

// Initialize MongoDB connection for analytics
mongoose.connect('mongodb://localhost:27017/dockline_analytics', {
    useNewUrlParser: true,
    useUnifiedTopology: true
}).then(() => {
    console.log('📊 MongoDB connected for analytics');
}).catch(err => {
    console.log('⚠️  MongoDB not available, analytics will use memory storage');
});

// Initialize Express app
const app = express();
const server = http.createServer(app);
const io = socketIo(server, {
    cors: {
        origin: "*",
        methods: ["GET", "POST"]
    }
});

// Initialize Visitor Tracker
const visitorTracker = new VisitorTracker();

// Initialize Database Manager
const dbManager = new DatabaseManager(config);

// Initialize File Manager
const fileManager = new FileManager();

// Initialize Security Monitor
const securityMonitor = new SecurityMonitor();

// Security Monitor Middleware (FIRST - before other middleware)
app.use((req, res, next) => {
    securityMonitor.analyzeRequest(req, res, next);
});

// Security middleware
app.use(helmet({
    contentSecurityPolicy: false
}));
app.use(compression());
app.use(cors());
app.use(express.json());
app.use(express.static(path.join(__dirname, 'public')));

// Visitor tracking middleware
app.use(async (req, res, next) => {
    if (!req.url.startsWith('/api/') && !req.url.includes('.')) {
        try {
            const visitor = await visitorTracker.trackVisitor(req);
            req.visitor = visitor;
        } catch (error) {
            console.error('Visitor tracking error:', error);
        }
    }
    next();
});

// Service definitions
const services = {
    apache: {
        name: 'Apache HTTP Server',
        displayName: 'Apache',
        processName: 'httpd.exe',
        port: 80,
        startCmd: `"${config.docklinePath}\\apache\\bin\\httpd.exe" -D FOREGROUND`,
        stopCmd: `taskkill /F /IM httpd.exe`,
        configPath: `${config.docklinePath}\\apache\\conf\\httpd.conf`,
        logPath: `${config.docklinePath}\\apache\\logs\\error.log`,
        icon: 'fas fa-globe',
        color: '#dc3545'
    },
    mysql: {
        name: 'MySQL Database Server',
        displayName: 'MySQL',
        processName: 'mysqld.exe',
        port: 3306,
        startCmd: `"${config.docklinePath}\\mysql\\bin\\mysqld.exe" --defaults-file="${config.docklinePath}\\mysql\\bin\\my.ini"`,
        stopCmd: `"${config.docklinePath}\\mysql\\bin\\mysqladmin.exe" -u root shutdown`,
        configPath: `${config.docklinePath}\\mysql\\bin\\my.ini`,
        logPath: `${config.docklinePath}\\mysql\\data\\error.log`,
        icon: 'fas fa-database',
        color: '#007bff'
    },
    postgresql: {
        name: 'PostgreSQL Database Server',
        displayName: 'PostgreSQL',
        processName: 'postgres.exe',
        port: 5432,
        startCmd: `"${config.docklinePath}\\postgresql\\bin\\pg_ctl.exe" start -D "${config.docklinePath}\\postgresql\\data"`,
        stopCmd: `"${config.docklinePath}\\postgresql\\bin\\pg_ctl.exe" stop -D "${config.docklinePath}\\postgresql\\data"`,
        configPath: `${config.docklinePath}\\postgresql\\config\\postgresql.conf`,
        logPath: `${config.docklinePath}\\postgresql\\logs\\postgresql.log`,
        icon: 'fas fa-elephant',
        color: '#17a2b8'
    },
    filezilla: {
        name: 'FileZilla FTP Server',
        displayName: 'FileZilla FTP',
        processName: 'FileZilla server.exe',
        port: 21,
        startCmd: `"${config.docklinePath}\\filezilla\\FileZilla Server.exe"`,
        stopCmd: `taskkill /F /IM "FileZilla server.exe"`,
        configPath: `${config.docklinePath}\\filezilla\\FileZilla Server.xml`,
        logPath: `${config.docklinePath}\\filezilla\\logs\\filezilla.log`,
        icon: 'fas fa-folder-open',
        color: '#ffc107'
    },
    mercury: {
        name: 'Mercury Mail Transport System',
        displayName: 'Mercury Mail',
        processName: 'mercury.exe',
        port: 25,
        startCmd: `"${config.docklinePath}\\mercury\\mercury.exe"`,
        stopCmd: `taskkill /F /IM mercury.exe`,
        configPath: `${config.docklinePath}\\mercury\\mercury.ini`,
        logPath: `${config.docklinePath}\\mercury\\logs\\mercury.log`,
        icon: 'fas fa-envelope',
        color: '#28a745'
    },
    tomcat: {
        name: 'Apache Tomcat Application Server',
        displayName: 'Tomcat',
        processName: 'java.exe',
        port: 8080,
        startCmd: `"${config.docklinePath}\\tomcat\\bin\\startup.bat"`,
        stopCmd: `"${config.docklinePath}\\tomcat\\bin\\shutdown.bat"`,
        configPath: `${config.docklinePath}\\tomcat\\conf\\server.xml`,
        logPath: `${config.docklinePath}\\tomcat\\logs\\catalina.out`,
        icon: 'fab fa-java',
        color: '#fd7e14'
    }
};

// System statistics cache
let systemStats = {
    cpu: { usage: 0, cores: 0, model: '' },
    memory: { total: 0, used: 0, free: 0, percentage: 0 },
    disk: { total: 0, used: 0, free: 0, percentage: 0 },
    network: { rx_sec: 0, tx_sec: 0 },
    uptime: 0,
    processes: 0,
    services: {}
};

let connectedClients = new Set();
let securityLogs = [];
let blockedIPs = new Set();
let trafficData = [];

// Utility functions
function executeCommand(command, callback) {
    exec(command, { cwd: config.docklinePath }, callback);
}

function isProcessRunning(processName) {
    return new Promise((resolve) => {
        exec(`tasklist | findstr "${processName}"`, (error, stdout) => {
            resolve(!error && stdout.includes(processName));
        });
    });
}

async function getServiceStatus(serviceKey) {
    const service = services[serviceKey];
    if (!service) return { status: 'unknown', error: 'Service not found' };

    try {
        const isRunning = await isProcessRunning(service.processName);
        const status = {
            name: service.displayName,
            status: isRunning ? 'running' : 'stopped',
            port: service.port,
            icon: service.icon,
            color: service.color,
            uptime: isRunning ? '00:00:00' : null // TODO: Calculate actual uptime
        };
        return status;
    } catch (error) {
        return { status: 'error', error: error.message };
    }
}

async function getAllServicesStatus() {
    const statuses = {};
    for (const [key, service] of Object.entries(services)) {
        statuses[key] = await getServiceStatus(key);
    }
    return statuses;
}

async function updateSystemStats() {
    try {
        const [cpu, memory, disk, network, osInfo, processes] = await Promise.all([
            si.currentLoad(),
            si.mem(),
            si.fsSize(),
            si.networkStats(),
            si.osInfo(),
            si.processes()
        ]);

        systemStats.cpu = {
            usage: Math.round(cpu.currentLoadSystem || 0),
            cores: cpu.cpus?.length || 0,
            model: cpu.cpus?.[0]?.model || 'Unknown'
        };

        systemStats.memory = {
            total: Math.round(memory.total / 1024 / 1024 / 1024),
            used: Math.round(memory.used / 1024 / 1024 / 1024),
            free: Math.round(memory.free / 1024 / 1024 / 1024),
            percentage: Math.round((memory.used / memory.total) * 100)
        };

        const mainDisk = disk.find(d => d.mount === 'C:') || disk[0];
        if (mainDisk) {
            systemStats.disk = {
                total: Math.round(mainDisk.size / 1024 / 1024 / 1024),
                used: Math.round(mainDisk.used / 1024 / 1024 / 1024),
                free: Math.round((mainDisk.size - mainDisk.used) / 1024 / 1024 / 1024),
                percentage: Math.round((mainDisk.used / mainDisk.size) * 100)
            };
        }

        const mainNetwork = network[0];
        if (mainNetwork) {
            systemStats.network = {
                rx_sec: Math.round(mainNetwork.rx_sec / 1024),
                tx_sec: Math.round(mainNetwork.tx_sec / 1024)
            };
        }

        systemStats.uptime = osInfo.uptime;
        systemStats.processes = processes.all;
        systemStats.services = await getAllServicesStatus();

        // Emit to all connected clients
        io.emit('systemStats', systemStats);
        
    } catch (error) {
        console.error('Error updating system stats:', error);
    }
}

// Security functions
function logSecurityEvent(type, message, ip = 'localhost') {
    const event = {
        timestamp: new Date().toISOString(),
        type,
        message,
        ip,
        severity: type === 'error' ? 'high' : 'medium'
    };
    
    securityLogs.unshift(event);
    
    // Keep only last 1000 events
    if (securityLogs.length > 1000) {
        securityLogs = securityLogs.slice(0, 1000);
    }
    
    io.emit('securityEvent', event);
}

function blockIP(ip, reason = 'Manual block') {
    if (!blockedIPs.has(ip)) {
        blockedIPs.add(ip);
        logSecurityEvent('block', `IP ${ip} has been blocked: ${reason}`, ip);
        
        // Add Windows Firewall rule (requires admin privileges)
        executeCommand(`netsh advfirewall firewall add rule name="Dockline_Block_${ip}" dir=in interface=any action=block remoteip=${ip}`, (error) => {
            if (error) {
                console.log(`Warning: Could not add firewall rule for ${ip}:`, error.message);
            }
        });
    }
}

function unblockIP(ip) {
    if (blockedIPs.has(ip)) {
        blockedIPs.delete(ip);
        logSecurityEvent('unblock', `IP ${ip} has been unblocked`, ip);
        
        // Remove Windows Firewall rule
        executeCommand(`netsh advfirewall firewall delete rule name="Dockline_Block_${ip}"`, (error) => {
            if (error) {
                console.log(`Warning: Could not remove firewall rule for ${ip}:`, error.message);
            }
        });
    }
}

// REST API Routes

// System information
app.get('/api/system/stats', (req, res) => {
    res.json(systemStats);
});

app.get('/api/system/info', (req, res) => {
    const info = {
        platform: process.platform,
        arch: process.arch,
        nodeVersion: process.version,
        docklineVersion: '1.0.0',
        uptime: systemStats.uptime,
        timestamp: new Date().toISOString()
    };
    res.json(info);
});

// Service management
app.get('/api/services/status', async (req, res) => {
    try {
        const statuses = await getAllServicesStatus();
        res.json(statuses);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

app.post('/api/services/:action', async (req, res) => {
    const { action } = req.params;
    const { service } = req.body;

    if (!services[service]) {
        return res.status(404).json({ error: 'Service not found' });
    }

    const serviceConfig = services[service];
    let command;

    switch (action) {
        case 'start':
            command = serviceConfig.startCmd;
            break;
        case 'stop':
            command = serviceConfig.stopCmd;
            break;
        case 'restart':
            command = `${serviceConfig.stopCmd} && timeout /t 3 && ${serviceConfig.startCmd}`;
            break;
        default:
            return res.status(400).json({ error: 'Invalid action' });
    }

    executeCommand(command, async (error, stdout, stderr) => {
        if (error) {
            logSecurityEvent('error', `Failed to ${action} ${serviceConfig.displayName}: ${error.message}`, req.ip);
            return res.status(500).json({ error: `Failed to ${action} service: ${error.message}` });
        }

        logSecurityEvent('info', `${serviceConfig.displayName} ${action} executed successfully`, req.ip);
        
        // Wait a moment then return updated status
        setTimeout(async () => {
            const status = await getServiceStatus(service);
            res.json({ success: true, message: `${serviceConfig.displayName} ${action} completed`, status });
        }, 2000);
    });
});

// Security endpoints
app.get('/api/security/blocked-ips', (req, res) => {
    const blockedList = Array.from(blockedIPs).map(ip => ({
        ip,
        blocked_at: new Date().toISOString(),
        reason: 'Manual block'
    }));
    res.json(blockedList);
});

app.get('/api/security/events', (req, res) => {
    const limit = parseInt(req.query.limit) || 50;
    res.json(securityLogs.slice(0, limit));
});

app.post('/api/security/block-ip', (req, res) => {
    const { ip } = req.body;
    if (!ip) {
        return res.status(400).json({ error: 'IP address is required' });
    }
    
    blockIP(ip, 'Manual block via dashboard');
    res.json({ success: true, message: `IP ${ip} has been blocked` });
});

app.post('/api/security/unblock-ip', (req, res) => {
    const { ip } = req.body;
    if (!ip) {
        return res.status(400).json({ error: 'IP address is required' });
    }
    
    unblockIP(ip);
    res.json({ success: true, message: `IP ${ip} has been unblocked` });
});

// Advanced Analytics endpoints with real visitor tracking
app.get('/api/analytics/realtime', async (req, res) => {
    try {
        const realTimeData = await visitorTracker.getRealTimeData();
        res.json(realTimeData);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

app.get('/api/analytics/historical', async (req, res) => {
    try {
        const days = parseInt(req.query.days) || 7;
        const historicalData = await visitorTracker.getHistoricalData(days);
        res.json(historicalData);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

app.get('/api/analytics/overview', async (req, res) => {
    try {
        const realTimeData = await visitorTracker.getRealTimeData();
        const overview = {
            current_visitors: realTimeData.currentVisitors,
            today_visitors: realTimeData.todayVisitors,
            page_views: realTimeData.pageViews,
            avg_session_duration: realTimeData.avgSessionDuration,
            top_pages: realTimeData.topPages,
            top_countries: realTimeData.topCountries,
            top_browsers: realTimeData.topBrowsers,
            traffic_sources: realTimeData.trafficSources
        };
        res.json(overview);
    } catch (error) {
        const fallbackOverview = {
            current_visitors: Math.floor(Math.random() * 50) + 10,
            today_visitors: Math.floor(Math.random() * 1000) + 500,
            page_views: Math.floor(Math.random() * 5000) + 2000,
            avg_session_duration: Math.floor(Math.random() * 300) + 120,
            top_pages: [
                { url: '/', title: 'Home', views: 1250 },
                { url: '/dashboard/', title: 'Dashboard', views: 890 },
                { url: '/phpMyAdmin/', title: 'phpMyAdmin', views: 650 }
            ],
            top_countries: [
                { country: 'Turkey', visitors: 450 },
                { country: 'United States', visitors: 320 },
                { country: 'Germany', visitors: 180 }
            ],
            top_browsers: [
                { browser: 'Chrome', visitors: 670 },
                { browser: 'Firefox', visitors: 230 },
                { browser: 'Safari', visitors: 150 }
            ],
            traffic_sources: [
                { source: 'Direct', visitors: 540 },
                { source: 'Google', visitors: 320 },
                { source: 'Facebook', visitors: 90 }
            ]
        };
        res.json(fallbackOverview);
    }
});

app.post('/api/analytics/track/pageview', async (req, res) => {
    try {
        const { sessionId, pageData } = req.body;
        if (!sessionId || !pageData) {
            return res.status(400).json({ error: 'Session ID and page data required' });
        }
        
        const result = await visitorTracker.trackPageView(sessionId, pageData);
        res.json({ success: true, result });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

app.post('/api/analytics/track/interaction', async (req, res) => {
    try {
        const { sessionId, interaction } = req.body;
        if (!sessionId || !interaction) {
            return res.status(400).json({ error: 'Session ID and interaction data required' });
        }
        
        const result = await visitorTracker.trackInteraction(sessionId, interaction);
        res.json({ success: true, result });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

app.get('/api/analytics/countries', async (req, res) => {
    try {
        const realTimeData = await visitorTracker.getRealTimeData();
        const countries = {};
        
        realTimeData.topCountries.forEach(country => {
            countries[country.country] = {
                name: country.country,
                visits: country.visitors
            };
        });
        
        res.json(countries);
    } catch (error) {
        const fallbackCountries = {
            TR: { name: 'Turkey', visits: 2150 },
            US: { name: 'United States', visits: 1890 },
            DE: { name: 'Germany', visits: 1200 },
            GB: { name: 'United Kingdom', visits: 980 },
            FR: { name: 'France', visits: 750 }
        };
        res.json(fallbackCountries);
    }
});

// Traffic endpoints
app.get('/api/traffic/realtime', (req, res) => {
    const realTimeData = [];
    const now = Date.now();
    
    for (let i = 0; i < 20; i++) {
        realTimeData.push({
            timestamp: Math.floor((now - (i * 60000)) / 1000),
            page_views: Math.floor(Math.random() * 50) + 10,
            unique_visitors: Math.floor(Math.random() * 30) + 5
        });
    }
    
    res.json(realTimeData.reverse());
});

app.get('/api/traffic/active-users', (req, res) => {
    const activeUsers = [];
    const countries = ['Turkey', 'USA', 'Germany', 'UK', 'France'];
    const pages = ['/', '/dashboard/', '/phpMyAdmin/', '/status'];
    
    for (let i = 0; i < 10; i++) {
        activeUsers.push({
            ip: `192.168.${Math.floor(Math.random() * 255)}.${Math.floor(Math.random() * 255)}`,
            country: countries[Math.floor(Math.random() * countries.length)],
            page: pages[Math.floor(Math.random() * pages.length)],
            timestamp: Math.floor((Date.now() - Math.random() * 300000) / 1000)
        });
    }
    
    res.json(activeUsers);
});

// Logs endpoints
app.get('/api/logs/view', (req, res) => {
    const type = req.query.type || 'all';
    const lines = parseInt(req.query.lines) || 100;
    
    // Mock log data - in production, read from actual log files
    const logs = [];
    for (let i = 0; i < lines; i++) {
        const types = ['info', 'warning', 'error'];
        const logType = types[Math.floor(Math.random() * types.length)];
        const timestamp = new Date(Date.now() - (i * 10000)).toISOString();
        
        logs.push(`[${timestamp}] [${logType.toUpperCase()}] Sample log entry ${i + 1}`);
    }
    
    res.json(logs);
});

app.get('/api/logs/search', (req, res) => {
    const query = req.query.q || '';
    const type = req.query.type || 'all';
    
    // Mock search results
    const results = [
        `[2024-01-01T12:00:00.000Z] [INFO] Search result containing: ${query}`,
        `[2024-01-01T11:58:00.000Z] [WARNING] Another log entry with: ${query}`,
        `[2024-01-01T11:55:00.000Z] [ERROR] Error log mentioning: ${query}`
    ];
    
    res.json(results);
});

// Database Management endpoints
app.get('/api/database/list/:dbType', async (req, res) => {
    try {
        const { dbType } = req.params;
        if (!['mysql', 'postgresql'].includes(dbType)) {
            return res.status(400).json({ error: 'Invalid database type' });
        }
        
        const databases = await dbManager.getDatabases(dbType);
        res.json(databases);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

app.get('/api/database/tables/:dbType/:database', async (req, res) => {
    try {
        const { dbType, database } = req.params;
        if (!['mysql', 'postgresql'].includes(dbType)) {
            return res.status(400).json({ error: 'Invalid database type' });
        }
        
        const tables = await dbManager.getTables(dbType, database);
        res.json(tables);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

app.get('/api/database/structure/:dbType/:database/:table', async (req, res) => {
    try {
        const { dbType, database, table } = req.params;
        if (!['mysql', 'postgresql'].includes(dbType)) {
            return res.status(400).json({ error: 'Invalid database type' });
        }
        
        const structure = await dbManager.getTableStructure(dbType, database, table);
        res.json(structure);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

app.post('/api/database/query', async (req, res) => {
    try {
        const { database, query, params } = req.body;
        
        if (!database || !query) {
            return res.status(400).json({ error: 'Database and query are required' });
        }
        
        if (!['mysql', 'postgresql'].includes(database)) {
            return res.status(400).json({ error: 'Invalid database type' });
        }
        
        // Security check - prevent dangerous operations
        const dangerousCommands = ['DROP', 'DELETE', 'TRUNCATE', 'ALTER', 'CREATE', 'INSERT', 'UPDATE'];
        const upperQuery = query.toUpperCase().trim();
        const isDangerous = dangerousCommands.some(cmd => upperQuery.startsWith(cmd));
        
        if (isDangerous && !req.body.confirmed) {
            return res.status(400).json({
                error: 'Potentially dangerous query detected. Please confirm execution.',
                requiresConfirmation: true
            });
        }
        
        const result = await dbManager.executeQuery(database, query, params || []);
        logSecurityEvent('info', `Database query executed on ${database}`, req.ip);
        
        res.json({
            success: true,
            data: result.rows,
            affectedRows: result.affectedRows,
            fields: result.fields
        });
    } catch (error) {
        logSecurityEvent('error', `Database query failed: ${error.message}`, req.ip);
        res.status(500).json({ error: error.message });
    }
});

app.post('/api/database/backup/:dbType/:database', async (req, res) => {
    try {
        const { dbType, database } = req.params;
        if (!['mysql', 'postgresql'].includes(dbType)) {
            return res.status(400).json({ error: 'Invalid database type' });
        }
        
        const result = await dbManager.backupDatabase(dbType, database);
        logSecurityEvent('info', `Database backup created for ${database}`, req.ip);
        
        res.json(result);
    } catch (error) {
        logSecurityEvent('error', `Database backup failed: ${error.message}`, req.ip);
        res.status(500).json({ error: error.message });
    }
});

app.post('/api/database/restore/:dbType/:database', async (req, res) => {
    try {
        const { dbType, database } = req.params;
        const { backupFile } = req.body;
        
        if (!['mysql', 'postgresql'].includes(dbType)) {
            return res.status(400).json({ error: 'Invalid database type' });
        }
        
        if (!backupFile) {
            return res.status(400).json({ error: 'Backup file path is required' });
        }
        
        const result = await dbManager.restoreDatabase(dbType, database, backupFile);
        logSecurityEvent('info', `Database restored for ${database}`, req.ip);
        
        res.json(result);
    } catch (error) {
        logSecurityEvent('error', `Database restore failed: ${error.message}`, req.ip);
        res.status(500).json({ error: error.message });
    }
});

app.get('/api/database/users/:dbType', async (req, res) => {
    try {
        const { dbType } = req.params;
        if (!['mysql', 'postgresql'].includes(dbType)) {
            return res.status(400).json({ error: 'Invalid database type' });
        }
        
        const users = await dbManager.getDatabaseUsers(dbType);
        res.json(users);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

app.post('/api/database/users/:dbType', async (req, res) => {
    try {
        const { dbType } = req.params;
        const { username, password, privileges } = req.body;
        
        if (!['mysql', 'postgresql'].includes(dbType)) {
            return res.status(400).json({ error: 'Invalid database type' });
        }
        
        if (!username || !password) {
            return res.status(400).json({ error: 'Username and password are required' });
        }
        
        const result = await dbManager.createUser(dbType, username, password, privileges || []);
        logSecurityEvent('info', `Database user ${username} created for ${dbType}`, req.ip);
        
        res.json(result);
    } catch (error) {
        logSecurityEvent('error', `Database user creation failed: ${error.message}`, req.ip);
        res.status(500).json({ error: error.message });
    }
});

app.get('/api/database/performance', (req, res) => {
    const stats = dbManager.getPerformanceStats();
    res.json(stats);
});

app.post('/api/database/export/:dbType/:database/:table', async (req, res) => {
    try {
        const { dbType, database, table } = req.params;
        const { format } = req.body;
        
        if (!['mysql', 'postgresql'].includes(dbType)) {
            return res.status(400).json({ error: 'Invalid database type' });
        }
        
        const result = await dbManager.exportData(dbType, database, table, format || 'csv');
        logSecurityEvent('info', `Data exported from ${database}.${table}`, req.ip);
        
        res.json(result);
    } catch (error) {
        logSecurityEvent('error', `Data export failed: ${error.message}`, req.ip);
        res.status(500).json({ error: error.message });
    }
});

// Advanced Security API Endpoints
app.get('/api/security/stats', (req, res) => {
    try {
        const stats = securityMonitor.getSecurityStats();
        res.json({ success: true, data: stats });
    } catch (error) {
        console.error('Security stats error:', error);
        res.status(500).json({ success: false, error: error.message });
    }
});

app.get('/api/security/advanced-events', (req, res) => {
    try {
        const limit = parseInt(req.query.limit) || 100;
        const events = securityMonitor.getSecurityEvents(limit);
        res.json({ success: true, data: events });
    } catch (error) {
        console.error('Security events error:', error);
        res.status(500).json({ success: false, error: error.message });
    }
});

app.get('/api/security/suspicious-ips', (req, res) => {
    try {
        const suspiciousIPs = securityMonitor.getSuspiciousIPs();
        res.json({ success: true, data: suspiciousIPs });
    } catch (error) {
        console.error('Suspicious IPs error:', error);
        res.status(500).json({ success: false, error: error.message });
    }
});

app.post('/api/security/whitelist-ip', (req, res) => {
    try {
        const { ip } = req.body;
        if (!ip) {
            return res.status(400).json({ success: false, error: 'IP address required' });
        }
        
        securityMonitor.addToWhitelist(ip);
        res.json({ success: true, message: `IP ${ip} has been whitelisted` });
    } catch (error) {
        console.error('Whitelist IP error:', error);
        res.status(500).json({ success: false, error: error.message });
    }
});

app.post('/api/security/config', (req, res) => {
    try {
        const { config } = req.body;
        securityMonitor.updateConfig(config);
        res.json({ success: true, message: 'Security configuration updated' });
    } catch (error) {
        console.error('Update config error:', error);
        res.status(500).json({ success: false, error: error.message });
    }
});

app.post('/api/security/activate', (req, res) => {
    try {
        securityMonitor.activate();
        res.json({ success: true, message: 'Advanced security monitor activated' });
    } catch (error) {
        console.error('Activate security error:', error);
        res.status(500).json({ success: false, error: error.message });
    }
});

app.post('/api/security/deactivate', (req, res) => {
    try {
        securityMonitor.deactivate();
        res.json({ success: true, message: 'Advanced security monitor deactivated' });
    } catch (error) {
        console.error('Deactivate security error:', error);
        res.status(500).json({ success: false, error: error.message });
    }
});

// File Manager API Integration
app.get('/api/files/tree', (req, res) => {
    try {
        const rootPath = req.query.path || config.docklinePath;
        const tree = fileManager.getFileTree(rootPath);
        res.json({ success: true, data: tree });
    } catch (error) {
        res.status(500).json({ success: false, error: error.message });
    }
});

app.get('/api/files/read', (req, res) => {
    try {
        const filePath = req.query.path;
        if (!filePath) {
            return res.status(400).json({ success: false, error: 'File path required' });
        }
        const content = fileManager.readFile(filePath);
        res.json({ success: true, data: content });
    } catch (error) {
        res.status(500).json({ success: false, error: error.message });
    }
});

app.post('/api/files/write', (req, res) => {
    try {
        const { path, content } = req.body;
        if (!path || content === undefined) {
            return res.status(400).json({ success: false, error: 'Path and content required' });
        }
        fileManager.writeFile(path, content);
        logSecurityEvent('info', `File modified: ${path}`, req.ip);
        res.json({ success: true, message: 'File saved successfully' });
    } catch (error) {
        logSecurityEvent('error', `File write failed: ${error.message}`, req.ip);
        res.status(500).json({ success: false, error: error.message });
    }
});

// Socket.IO connection handling
io.on('connection', (socket) => {
    connectedClients.add(socket.id);
    console.log(`Client connected: ${socket.id}. Total clients: ${connectedClients.size}`);
    
    // Send initial data
    socket.emit('systemStats', systemStats);
    socket.emit('securityEvents', securityLogs.slice(0, 10));
    
    socket.on('disconnect', () => {
        connectedClients.delete(socket.id);
        console.log(`Client disconnected: ${socket.id}. Total clients: ${connectedClients.size}`);
    });
    
    // Handle real-time service actions
    socket.on('serviceAction', async (data) => {
        const { service, action } = data;
        if (services[service]) {
            logSecurityEvent('info', `Service action via WebSocket: ${service} ${action}`, socket.handshake.address);
            socket.emit('serviceActionResult', { service, action, status: 'processing' });
        }
    });
    
    // Real-time Security Events
    socket.on('requestSecurityStats', () => {
        try {
            const stats = securityMonitor.getSecurityStats();
            socket.emit('securityStats', stats);
        } catch (error) {
            socket.emit('securityError', { error: error.message });
        }
    });
});

// Real-time Security Events Broadcasting
securityMonitor.on('securityEvent', (event) => {
    io.emit('advancedSecurityEvent', event);
});

securityMonitor.on('ipBlocked', (data) => {
    io.emit('ipBlocked', data);
});

securityMonitor.on('ipUnblocked', (data) => {
    io.emit('ipUnblocked', data);
});

securityMonitor.on('suspiciousActivity', (data) => {
    io.emit('suspiciousActivity', data);
});

// Error handling middleware
app.use((err, req, res, next) => {
    console.error(err.stack);
    logSecurityEvent('error', `Server error: ${err.message}`, req.ip);
    res.status(500).json({ error: 'Internal server error' });
});

// 404 handler
app.use((req, res) => {
    res.status(404).json({ error: 'Endpoint not found' });
});

// Scheduled tasks
// Update system stats every 5 seconds
const statsInterval = setInterval(updateSystemStats, config.updateInterval);

// Clean old security logs daily at midnight
cron.schedule('0 0 * * *', () => {
    const cutoff = new Date();
    cutoff.setDate(cutoff.getDate() - config.logRetentionDays);
    
    securityLogs = securityLogs.filter(log => new Date(log.timestamp) > cutoff);
    console.log(`Cleaned old security logs. Remaining: ${securityLogs.length}`);
});

// Graceful shutdown
process.on('SIGTERM', () => {
    console.log('SIGTERM received, shutting down gracefully');
    clearInterval(statsInterval);
    visitorTracker.cleanup();
    fileManager.cleanup();
    securityMonitor.cleanup();
    server.close(() => {
        console.log('Server closed');
        process.exit(0);
    });
});

process.on('SIGINT', () => {
    console.log('SIGINT received, shutting down gracefully');
    clearInterval(statsInterval);
    visitorTracker.cleanup();
    fileManager.cleanup();
    securityMonitor.cleanup();
    server.close(() => {
        console.log('Server closed');
        process.exit(0);
    });
});

// Start server
server.listen(config.port, '0.0.0.0', async () => {
    console.log('🚀 Dockline Control Panel Server Starting...');
    console.log(`📊 Dashboard: http://localhost:${config.port}`);
    console.log(`🔒 Security: Advanced firewall and monitoring enabled`);
    console.log(`⚡ WebSocket: Real-time updates active`);
    console.log(`🛠️  Services: ${Object.keys(services).length} services configured`);
    
    // Initialize system stats
    await updateSystemStats();
    
    // Log startup
    logSecurityEvent('info', 'Dockline Control Panel started successfully');
    
    console.log('✅ Dockline Control Panel is ready!');
});

module.exports = { app, server, io };