const EventEmitter = require('events');
const fs = require('fs').promises;
const path = require('path');
const geoip = require('geoip-lite');

class SecurityMonitor extends EventEmitter {
    constructor() {
        super();
        this.isActive = true;
        this.blockedIPs = new Set();
        this.whitelistedIPs = new Set();
        this.suspiciousIPs = new Map(); // IP -> { attempts, firstSeen, lastSeen }
        this.securityEvents = [];
        this.attackPatterns = new Map();
        
        // Security thresholds
        this.config = {
            maxRequestsPerMinute: 60,
            maxFailedLogins: 5,
            suspiciousUserAgents: [
                'bot', 'crawler', 'spider', 'scraper', 'curl', 'wget',
                'python-requests', 'scanner', 'sqlmap', 'nikto'
            ],
            blockedPaths: [
                '/admin', '/.env', '/wp-admin', '/phpmyadmin',
                '/.git', '/config', '/backup', '/database'
            ],
            ddosThreshold: 100, // requests per minute from single IP
            geoBlockedCountries: ['CN', 'RU', 'NK'], // Example countries
            maxEventHistory: 1000
        };

        // Attack signatures
        this.attackSignatures = {
            sqlInjection: [
                /(\bunion\b.*\bselect\b)|(\bselect\b.*\bunion\b)/i,
                /(\bor\b\s+\d+\s*=\s*\d+)|(\band\b\s+\d+\s*=\s*\d+)/i,
                /(\'|\")(\s*)(\bunion\b|\bselect\b|\binsert\b|\bupdate\b|\bdelete\b)/i,
                /(\bdrop\b\s+\btable\b)|(\btruncate\b\s+\btable\b)/i
            ],
            xss: [
                /<script[^>]*>.*<\/script>/i,
                /javascript\s*:/i,
                /on\w+\s*=\s*["\'].*["\']/i,
                /<iframe[^>]*>.*<\/iframe>/i
            ],
            pathTraversal: [
                /\.\.\/|\.\.\\/g,
                /\/etc\/passwd/i,
                /\/etc\/hosts/i,
                /\/windows\/system32/i
            ],
            commandInjection: [
                /;\s*(ls|cat|pwd|whoami|id|uname)/i,
                /\|\s*(ls|cat|pwd|whoami|id|uname)/i,
                /`.*`/,
                /\$\(.*\)/
            ]
        };

        this.startMonitoring();
    }

    startMonitoring() {
        console.log('Security Monitor: Starting...');
        
        // Load existing blocked IPs
        this.loadBlockedIPs();
        
        // Load whitelist
        this.loadWhitelist();
        
        // Clean up old events every 5 minutes
        setInterval(() => {
            this.cleanupOldEvents();
        }, 5 * 60 * 1000);

        // Reset suspicious IP counters every hour
        setInterval(() => {
            this.resetSuspiciousCounters();
        }, 60 * 60 * 1000);

        console.log('Security Monitor: Active');
    }

    // Main security check method
    analyzeRequest(req, res, next) {
        if (!this.isActive) return next();

        const clientIP = this.getClientIP(req);
        const userAgent = req.get('User-Agent') || '';
        const url = req.url;
        const method = req.method;
        const timestamp = new Date();

        // Check if IP is blocked
        if (this.blockedIPs.has(clientIP)) {
            this.logSecurityEvent('BLOCKED_IP_ACCESS', {
                ip: clientIP,
                url,
                method,
                userAgent,
                reason: 'IP is blocked'
            });
            return this.blockRequest(res, 'IP Address Blocked');
        }

        // Check if IP is whitelisted (skip other checks)
        if (this.whitelistedIPs.has(clientIP)) {
            return next();
        }

        // Check for suspicious patterns
        const threats = this.detectThreats(req);
        if (threats.length > 0) {
            this.handleThreatDetection(clientIP, threats, req);
            if (threats.some(t => t.severity === 'high')) {
                return this.blockRequest(res, 'Security Threat Detected');
            }
        }

        // Rate limiting check
        if (this.checkRateLimit(clientIP)) {
            this.logSecurityEvent('RATE_LIMIT_EXCEEDED', {
                ip: clientIP,
                url,
                method,
                userAgent
            });
            return this.blockRequest(res, 'Rate Limit Exceeded', 429);
        }

        // DDoS detection
        if (this.detectDDoS(clientIP)) {
            this.blockIP(clientIP, 'DDoS Attack Detected');
            this.logSecurityEvent('DDOS_DETECTED', {
                ip: clientIP,
                url,
                method,
                userAgent
            });
            return this.blockRequest(res, 'DDoS Protection Active', 429);
        }

        // Geographic blocking
        if (this.isGeoBlocked(clientIP)) {
            this.logSecurityEvent('GEO_BLOCKED', {
                ip: clientIP,
                country: geoip.lookup(clientIP)?.country,
                url,
                method
            });
            return this.blockRequest(res, 'Geographic Access Denied');
        }

        // Suspicious user agent check
        if (this.isSuspiciousUserAgent(userAgent)) {
            this.logSecurityEvent('SUSPICIOUS_USER_AGENT', {
                ip: clientIP,
                userAgent,
                url,
                method
            });
            
            this.incrementSuspiciousActivity(clientIP);
        }

        // Path-based security checks
        if (this.isBlockedPath(url)) {
            this.logSecurityEvent('BLOCKED_PATH_ACCESS', {
                ip: clientIP,
                url,
                method,
                userAgent
            });
            
            this.incrementSuspiciousActivity(clientIP);
            return this.blockRequest(res, 'Access Denied');
        }

        next();
    }

    detectThreats(req) {
        const threats = [];
        const params = { ...req.query, ...req.body };
        const url = req.url;
        const headers = req.headers;

        // Check for SQL Injection
        const sqlThreats = this.checkSQLInjection(params, url);
        threats.push(...sqlThreats);

        // Check for XSS
        const xssThreats = this.checkXSS(params, url);
        threats.push(...xssThreats);

        // Check for Path Traversal
        const pathTraversalThreats = this.checkPathTraversal(params, url);
        threats.push(...pathTraversalThreats);

        // Check for Command Injection
        const cmdInjectionThreats = this.checkCommandInjection(params, url);
        threats.push(...cmdInjectionThreats);

        // Check headers for suspicious content
        const headerThreats = this.checkSuspiciousHeaders(headers);
        threats.push(...headerThreats);

        return threats;
    }

    checkSQLInjection(params, url) {
        const threats = [];
        const testString = JSON.stringify(params) + url;
        
        for (const pattern of this.attackSignatures.sqlInjection) {
            if (pattern.test(testString)) {
                threats.push({
                    type: 'SQL_INJECTION',
                    severity: 'high',
                    pattern: pattern.source,
                    location: 'parameters/url'
                });
            }
        }
        
        return threats;
    }

    checkXSS(params, url) {
        const threats = [];
        const testString = JSON.stringify(params) + url;
        
        for (const pattern of this.attackSignatures.xss) {
            if (pattern.test(testString)) {
                threats.push({
                    type: 'XSS',
                    severity: 'medium',
                    pattern: pattern.source,
                    location: 'parameters/url'
                });
            }
        }
        
        return threats;
    }

    checkPathTraversal(params, url) {
        const threats = [];
        const testString = JSON.stringify(params) + url;
        
        for (const pattern of this.attackSignatures.pathTraversal) {
            if (pattern.test(testString)) {
                threats.push({
                    type: 'PATH_TRAVERSAL',
                    severity: 'high',
                    pattern: pattern.source,
                    location: 'parameters/url'
                });
            }
        }
        
        return threats;
    }

    checkCommandInjection(params, url) {
        const threats = [];
        const testString = JSON.stringify(params) + url;
        
        for (const pattern of this.attackSignatures.commandInjection) {
            if (pattern.test(testString)) {
                threats.push({
                    type: 'COMMAND_INJECTION',
                    severity: 'high',
                    pattern: pattern.source,
                    location: 'parameters/url'
                });
            }
        }
        
        return threats;
    }

    checkSuspiciousHeaders(headers) {
        const threats = [];
        
        // Check for suspicious headers
        const suspiciousHeaders = [
            'x-forwarded-for',
            'x-real-ip',
            'x-cluster-client-ip'
        ];
        
        for (const header of suspiciousHeaders) {
            if (headers[header] && headers[header].includes('127.0.0.1')) {
                threats.push({
                    type: 'HEADER_MANIPULATION',
                    severity: 'medium',
                    header,
                    value: headers[header]
                });
            }
        }
        
        return threats;
    }

    handleThreatDetection(ip, threats, req) {
        for (const threat of threats) {
            this.logSecurityEvent('THREAT_DETECTED', {
                ip,
                threat,
                url: req.url,
                method: req.method,
                userAgent: req.get('User-Agent')
            });

            // Increment suspicious activity
            this.incrementSuspiciousActivity(ip, threat.severity === 'high' ? 3 : 1);

            // Auto-block for high severity threats
            if (threat.severity === 'high') {
                const suspiciousData = this.suspiciousIPs.get(ip);
                if (suspiciousData && suspiciousData.attempts >= 2) {
                    this.blockIP(ip, `High severity threat: ${threat.type}`);
                }
            }
        }
    }

    checkRateLimit(ip) {
        const now = Date.now();
        const minute = Math.floor(now / 60000);
        const key = `${ip}:${minute}`;
        
        if (!this.attackPatterns.has(key)) {
            this.attackPatterns.set(key, 0);
        }
        
        this.attackPatterns.set(key, this.attackPatterns.get(key) + 1);
        
        return this.attackPatterns.get(key) > this.config.maxRequestsPerMinute;
    }

    detectDDoS(ip) {
        const now = Date.now();
        const minute = Math.floor(now / 60000);
        const key = `ddos:${ip}:${minute}`;
        
        if (!this.attackPatterns.has(key)) {
            this.attackPatterns.set(key, 0);
        }
        
        this.attackPatterns.set(key, this.attackPatterns.get(key) + 1);
        
        return this.attackPatterns.get(key) > this.config.ddosThreshold;
    }

    isGeoBlocked(ip) {
        const geo = geoip.lookup(ip);
        return geo && this.config.geoBlockedCountries.includes(geo.country);
    }

    isSuspiciousUserAgent(userAgent) {
        const ua = userAgent.toLowerCase();
        return this.config.suspiciousUserAgents.some(pattern => 
            ua.includes(pattern.toLowerCase())
        );
    }

    isBlockedPath(url) {
        return this.config.blockedPaths.some(path => 
            url.toLowerCase().includes(path.toLowerCase())
        );
    }

    incrementSuspiciousActivity(ip, points = 1) {
        const now = new Date();
        
        if (!this.suspiciousIPs.has(ip)) {
            this.suspiciousIPs.set(ip, {
                attempts: 0,
                firstSeen: now,
                lastSeen: now
            });
        }
        
        const data = this.suspiciousIPs.get(ip);
        data.attempts += points;
        data.lastSeen = now;
        
        // Auto-block after threshold
        if (data.attempts >= 10) {
            this.blockIP(ip, 'Excessive suspicious activity');
        }
    }

    blockIP(ip, reason = 'Security violation') {
        this.blockedIPs.add(ip);
        this.saveBlockedIPs();
        
        this.logSecurityEvent('IP_BLOCKED', {
            ip,
            reason,
            timestamp: new Date()
        });
        
        this.emit('ipBlocked', { ip, reason });
    }

    unblockIP(ip) {
        this.blockedIPs.delete(ip);
        this.suspiciousIPs.delete(ip);
        this.saveBlockedIPs();
        
        this.logSecurityEvent('IP_UNBLOCKED', {
            ip,
            timestamp: new Date()
        });
        
        this.emit('ipUnblocked', { ip });
    }

    addToWhitelist(ip) {
        this.whitelistedIPs.add(ip);
        this.saveWhitelist();
        
        this.logSecurityEvent('IP_WHITELISTED', {
            ip,
            timestamp: new Date()
        });
    }

    removeFromWhitelist(ip) {
        this.whitelistedIPs.delete(ip);
        this.saveWhitelist();
        
        this.logSecurityEvent('IP_WHITELIST_REMOVED', {
            ip,
            timestamp: new Date()
        });
    }

    blockRequest(res, message = 'Access Denied', statusCode = 403) {
        res.status(statusCode).json({
            success: false,
            error: message,
            timestamp: new Date(),
            blocked: true
        });
    }

    logSecurityEvent(type, data) {
        const event = {
            id: `sec_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`,
            type,
            timestamp: new Date(),
            severity: this.getSeverityForEventType(type),
            ...data
        };
        
        this.securityEvents.unshift(event);
        
        // Keep only recent events
        if (this.securityEvents.length > this.config.maxEventHistory) {
            this.securityEvents = this.securityEvents.slice(0, this.config.maxEventHistory);
        }
        
        this.emit('securityEvent', event);
        console.log(`Security Event [${type}]:`, data);
    }

    getSeverityForEventType(type) {
        const severityMap = {
            'THREAT_DETECTED': 'high',
            'IP_BLOCKED': 'high',
            'DDOS_DETECTED': 'critical',
            'BLOCKED_IP_ACCESS': 'medium',
            'RATE_LIMIT_EXCEEDED': 'medium',
            'GEO_BLOCKED': 'low',
            'SUSPICIOUS_USER_AGENT': 'low',
            'BLOCKED_PATH_ACCESS': 'medium'
        };
        
        return severityMap[type] || 'low';
    }

    getClientIP(req) {
        return req.ip || 
               req.connection.remoteAddress || 
               req.socket.remoteAddress ||
               (req.connection.socket ? req.connection.socket.remoteAddress : '');
    }

    // Data persistence methods
    async loadBlockedIPs() {
        try {
            const filePath = path.join(__dirname, '..', 'data', 'blocked-ips.json');
            const data = await fs.readFile(filePath, 'utf8');
            const ips = JSON.parse(data);
            this.blockedIPs = new Set(ips);
            console.log(`Loaded ${ips.length} blocked IPs`);
        } catch (error) {
            console.log('No existing blocked IPs file found, starting fresh');
        }
    }

    async saveBlockedIPs() {
        try {
            const filePath = path.join(__dirname, '..', 'data', 'blocked-ips.json');
            await fs.mkdir(path.dirname(filePath), { recursive: true });
            await fs.writeFile(filePath, JSON.stringify([...this.blockedIPs], null, 2));
        } catch (error) {
            console.error('Error saving blocked IPs:', error);
        }
    }

    async loadWhitelist() {
        try {
            const filePath = path.join(__dirname, '..', 'data', 'whitelist-ips.json');
            const data = await fs.readFile(filePath, 'utf8');
            const ips = JSON.parse(data);
            this.whitelistedIPs = new Set(ips);
            console.log(`Loaded ${ips.length} whitelisted IPs`);
        } catch (error) {
            console.log('No existing whitelist file found, starting fresh');
        }
    }

    async saveWhitelist() {
        try {
            const filePath = path.join(__dirname, '..', 'data', 'whitelist-ips.json');
            await fs.mkdir(path.dirname(filePath), { recursive: true });
            await fs.writeFile(filePath, JSON.stringify([...this.whitelistedIPs], null, 2));
        } catch (error) {
            console.error('Error saving whitelist:', error);
        }
    }

    // Cleanup methods
    cleanupOldEvents() {
        const oneDayAgo = new Date(Date.now() - 24 * 60 * 60 * 1000);
        this.securityEvents = this.securityEvents.filter(
            event => new Date(event.timestamp) > oneDayAgo
        );
    }

    resetSuspiciousCounters() {
        // Reset counters for IPs that haven't been active recently
        const oneHourAgo = new Date(Date.now() - 60 * 60 * 1000);
        
        for (const [ip, data] of this.suspiciousIPs.entries()) {
            if (new Date(data.lastSeen) < oneHourAgo) {
                data.attempts = Math.max(0, data.attempts - 2);
                if (data.attempts === 0) {
                    this.suspiciousIPs.delete(ip);
                }
            }
        }
        
        // Clean up old attack patterns
        const now = Date.now();
        const fiveMinutesAgo = Math.floor((now - 5 * 60 * 1000) / 60000);
        
        for (const key of this.attackPatterns.keys()) {
            const minute = parseInt(key.split(':').pop());
            if (minute < fiveMinutesAgo) {
                this.attackPatterns.delete(key);
            }
        }
    }

    // API methods for dashboard
    getSecurityStats() {
        return {
            blockedIPs: this.blockedIPs.size,
            whitelistedIPs: this.whitelistedIPs.size,
            suspiciousIPs: this.suspiciousIPs.size,
            totalEvents: this.securityEvents.length,
            recentEvents: this.securityEvents.slice(0, 10),
            isActive: this.isActive
        };
    }

    getSecurityEvents(limit = 50) {
        return this.securityEvents.slice(0, limit);
    }

    getBlockedIPsList() {
        return [...this.blockedIPs].map(ip => ({
            ip,
            geo: geoip.lookup(ip),
            blocked: true
        }));
    }

    getSuspiciousIPs() {
        return [...this.suspiciousIPs.entries()].map(([ip, data]) => ({
            ip,
            attempts: data.attempts,
            firstSeen: data.firstSeen,
            lastSeen: data.lastSeen,
            geo: geoip.lookup(ip)
        }));
    }

    updateConfig(newConfig) {
        this.config = { ...this.config, ...newConfig };
        this.logSecurityEvent('CONFIG_UPDATED', { newConfig });
    }

    activate() {
        this.isActive = true;
        this.logSecurityEvent('SECURITY_MONITOR_ACTIVATED', {});
    }

    deactivate() {
        this.isActive = false;
        this.logSecurityEvent('SECURITY_MONITOR_DEACTIVATED', {});
    }

    cleanup() {
        console.log('Security Monitor: Shutting down...');
        this.saveBlockedIPs();
        this.saveWhitelist();
    }
}

module.exports = SecurityMonitor;