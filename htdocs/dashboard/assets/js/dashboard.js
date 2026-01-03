// Dashboard JavaScript - Real-time Server Management
class DocklineDashboard {
    constructor() {
        this.refreshInterval = 5000; // 5 seconds
        this.intervals = {};
        this.charts = {};
        this.currentTab = 'dashboard';
        this.isRealTimeEnabled = true;
        this.wsConnection = null;
        
        this.init();
    }

    init() {
        this.initializeEventListeners();
        this.initializeCharts();
        this.initializeWebSocket();
        this.loadInitialData();
        this.startRealTimeUpdates();
        
        // Initialize tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }

    initializeEventListeners() {
        // Tab switching
        document.querySelectorAll('[data-bs-toggle="tab"]').forEach(tab => {
            tab.addEventListener('shown.bs.tab', (e) => {
                this.currentTab = e.target.getAttribute('data-bs-target').replace('#', '').replace('-tab', '');
                this.handleTabChange();
            });
        });

        // Service control buttons
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('service-action')) {
                this.handleServiceAction(e.target);
            }
            
            if (e.target.classList.contains('ip-action')) {
                this.handleIPAction(e.target);
            }
            
            if (e.target.id === 'refresh-dashboard') {
                this.refreshAllData();
            }
            
            if (e.target.id === 'toggle-realtime') {
                this.toggleRealTime();
            }
            
            if (e.target.id === 'export-logs') {
                this.exportLogs();
            }
            
            if (e.target.id === 'clear-logs') {
                this.clearLogs();
            }
        });

        // Search functionality
        document.getElementById('log-search')?.addEventListener('input', (e) => {
            this.searchLogs(e.target.value);
        });

        // IP blocking form
        document.getElementById('block-ip-form')?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.blockIPAddress();
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey) {
                switch(e.key) {
                    case 'r':
                        e.preventDefault();
                        this.refreshAllData();
                        break;
                    case 'f':
                        e.preventDefault();
                        document.getElementById('log-search')?.focus();
                        break;
                }
            }
        });
    }

    initializeWebSocket() {
        // WebSocket for real-time updates (if available)
        try {
            this.wsConnection = new WebSocket('ws://localhost:8080/dashboard');
            
            this.wsConnection.onopen = () => {
                console.log('WebSocket connected for real-time updates');
                this.showNotification('Real-time updates enabled', 'success');
            };
            
            this.wsConnection.onmessage = (event) => {
                const data = JSON.parse(event.data);
                this.handleWebSocketData(data);
            };
            
            this.wsConnection.onerror = () => {
                console.log('WebSocket connection failed, using polling instead');
            };
            
        } catch (error) {
            console.log('WebSocket not available, using polling for updates');
        }
    }

    handleWebSocketData(data) {
        switch(data.type) {
            case 'system_stats':
                this.updateSystemStats(data.data);
                break;
            case 'service_status':
                this.updateServiceStatus(data.data);
                break;
            case 'traffic_update':
                this.updateTrafficData(data.data);
                break;
            case 'security_alert':
                this.showSecurityAlert(data.data);
                break;
        }
    }

    initializeCharts() {
        // CPU Usage Chart
        const cpuCtx = document.getElementById('cpu-chart');
        if (cpuCtx) {
            this.charts.cpu = new Chart(cpuCtx, {
                type: 'doughnut',
                data: {
                    datasets: [{
                        data: [0, 100],
                        backgroundColor: ['#007bff', '#e9ecef'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '75%',
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: false }
                    }
                }
            });
        }

        // Memory Usage Chart
        const memoryCtx = document.getElementById('memory-chart');
        if (memoryCtx) {
            this.charts.memory = new Chart(memoryCtx, {
                type: 'doughnut',
                data: {
                    datasets: [{
                        data: [0, 100],
                        backgroundColor: ['#28a745', '#e9ecef'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '75%',
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: false }
                    }
                }
            });
        }

        // Disk Usage Chart
        const diskCtx = document.getElementById('disk-chart');
        if (diskCtx) {
            this.charts.disk = new Chart(diskCtx, {
                type: 'doughnut',
                data: {
                    datasets: [{
                        data: [0, 100],
                        backgroundColor: ['#ffc107', '#e9ecef'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '75%',
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: false }
                    }
                }
            });
        }

        // Performance Chart (Line chart for historical data)
        const performanceCtx = document.getElementById('performance-chart');
        if (performanceCtx) {
            this.charts.performance = new Chart(performanceCtx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [
                        {
                            label: 'CPU %',
                            data: [],
                            borderColor: '#007bff',
                            backgroundColor: 'rgba(0, 123, 255, 0.1)',
                            tension: 0.4,
                            fill: true
                        },
                        {
                            label: 'Memory %',
                            data: [],
                            borderColor: '#28a745',
                            backgroundColor: 'rgba(40, 167, 69, 0.1)',
                            tension: 0.4,
                            fill: false
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                callback: function(value) {
                                    return value + '%';
                                }
                            }
                        },
                        x: {
                            display: true,
                            ticks: {
                                maxTicksLimit: 10
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top'
                        }
                    }
                }
            });
        }

        // Geographic Chart
        const geoCtx = document.getElementById('geographic-chart');
        if (geoCtx) {
            this.charts.geographic = new Chart(geoCtx, {
                type: 'bar',
                data: {
                    labels: ['Turkey', 'USA', 'Germany', 'UK', 'France', 'Others'],
                    datasets: [{
                        label: 'Visitors',
                        data: [0, 0, 0, 0, 0, 0],
                        backgroundColor: [
                            '#007bff', '#28a745', '#ffc107', 
                            '#dc3545', '#6f42c1', '#17a2b8'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }

        // Traffic Chart
        const trafficCtx = document.getElementById('traffic-chart');
        if (trafficCtx) {
            this.charts.traffic = new Chart(trafficCtx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [
                        {
                            label: 'Page Views',
                            data: [],
                            borderColor: '#007bff',
                            backgroundColor: 'rgba(0, 123, 255, 0.1)',
                            tension: 0.4,
                            fill: true
                        },
                        {
                            label: 'Unique Visitors',
                            data: [],
                            borderColor: '#28a745',
                            backgroundColor: 'rgba(40, 167, 69, 0.1)',
                            tension: 0.4,
                            fill: false
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
    }

    async loadInitialData() {
        await Promise.all([
            this.loadSystemStats(),
            this.loadServiceStatus(),
            this.loadAnalyticsData(),
            this.loadTrafficData(),
            this.loadSecurityData(),
            this.loadLogData()
        ]);
    }

    async loadSystemStats() {
        try {
            const response = await fetch('/dashboard/api/system/stats');
            const data = await response.json();
            
            this.updateSystemStats(data);
        } catch (error) {
            console.error('Failed to load system stats:', error);
            this.showNotification('Failed to load system statistics', 'error');
        }
    }

    updateSystemStats(stats) {
        // Update system info cards
        document.getElementById('cpu-usage').textContent = stats.cpu_usage + '%';
        document.getElementById('memory-usage').textContent = 
            `${stats.memory_usage.percent}% (${stats.memory_usage.used}MB / ${stats.memory_usage.total}MB)`;
        document.getElementById('disk-usage').textContent = 
            `${stats.disk_usage.percent}% (${stats.disk_usage.used}GB / ${stats.disk_usage.total}GB)`;
        document.getElementById('system-uptime').textContent = this.formatUptime(stats.uptime);
        document.getElementById('load-average').textContent = 
            stats.load_average.map(l => l.toFixed(2)).join(', ');

        // Update charts
        if (this.charts.cpu) {
            this.charts.cpu.data.datasets[0].data = [stats.cpu_usage, 100 - stats.cpu_usage];
            this.charts.cpu.update('none');
        }

        if (this.charts.memory) {
            this.charts.memory.data.datasets[0].data = [
                stats.memory_usage.percent, 
                100 - stats.memory_usage.percent
            ];
            this.charts.memory.update('none');
        }

        if (this.charts.disk) {
            this.charts.disk.data.datasets[0].data = [
                stats.disk_usage.percent, 
                100 - stats.disk_usage.percent
            ];
            this.charts.disk.update('none');
        }

        // Update performance history chart
        if (this.charts.performance) {
            const now = new Date().toLocaleTimeString();
            const maxDataPoints = 20;
            
            this.charts.performance.data.labels.push(now);
            this.charts.performance.data.datasets[0].data.push(stats.cpu_usage);
            this.charts.performance.data.datasets[1].data.push(stats.memory_usage.percent);
            
            if (this.charts.performance.data.labels.length > maxDataPoints) {
                this.charts.performance.data.labels.shift();
                this.charts.performance.data.datasets[0].data.shift();
                this.charts.performance.data.datasets[1].data.shift();
            }
            
            this.charts.performance.update('none');
        }
    }

    async loadServiceStatus() {
        try {
            const response = await fetch('/dashboard/api/services/status');
            const data = await response.json();
            
            this.updateServiceStatus(data);
        } catch (error) {
            console.error('Failed to load service status:', error);
        }
    }

    updateServiceStatus(services) {
        const servicesContainer = document.getElementById('services-status');
        if (!servicesContainer) return;

        let html = '';
        let runningCount = 0;
        
        Object.keys(services).forEach(serviceKey => {
            const service = services[serviceKey];
            const isRunning = service.status === 'running';
            if (isRunning) runningCount++;
            
            const statusClass = isRunning ? 'text-success' : 'text-danger';
            const statusIcon = isRunning ? 'bi-check-circle-fill' : 'bi-x-circle-fill';
            const actionText = isRunning ? 'Stop' : 'Start';
            const actionClass = isRunning ? 'btn-danger' : 'btn-success';
            
            html += `
                <div class="col-md-6 mb-3">
                    <div class="service-card">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="mb-1">${service.name}</h6>
                                <small class="${statusClass}">
                                    <i class="bi ${statusIcon}"></i> 
                                    ${service.status.toUpperCase()}
                                    ${service.port ? ` (Port: ${service.port})` : ''}
                                </small>
                            </div>
                            <div class="btn-group">
                                <button class="btn btn-sm ${actionClass} service-action" 
                                        data-service="${serviceKey}" 
                                        data-action="${isRunning ? 'stop' : 'start'}">
                                    ${actionText}
                                </button>
                                <button class="btn btn-sm btn-warning service-action" 
                                        data-service="${serviceKey}" 
                                        data-action="restart">
                                    Restart
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
        
        servicesContainer.innerHTML = html;
        
        // Update summary
        const totalServices = Object.keys(services).length;
        document.getElementById('running-services').textContent = 
            `${runningCount} / ${totalServices} services running`;
    }

    async handleServiceAction(button) {
        const service = button.dataset.service;
        const action = button.dataset.action;
        
        // Disable button and show loading
        button.disabled = true;
        const originalText = button.textContent;
        button.textContent = 'Processing...';
        
        try {
            const response = await fetch(`/dashboard/api/services/${action}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ service: service })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showNotification(data.message, 'success');
                
                // Refresh service status after a short delay
                setTimeout(() => {
                    this.loadServiceStatus();
                }, 2000);
            } else {
                this.showNotification(data.error, 'error');
            }
        } catch (error) {
            console.error('Service action failed:', error);
            this.showNotification('Service action failed', 'error');
        } finally {
            button.disabled = false;
            button.textContent = originalText;
        }
    }

    async loadAnalyticsData() {
        try {
            const response = await fetch('/dashboard/api/analytics/overview');
            const data = await response.json();
            
            this.updateAnalyticsData(data);
        } catch (error) {
            console.error('Failed to load analytics data:', error);
        }
    }

    updateAnalyticsData(analytics) {
        // Update analytics cards
        document.getElementById('total-visits').textContent = this.formatNumber(analytics.total_visits);
        document.getElementById('unique-visitors').textContent = this.formatNumber(analytics.unique_visitors);
        document.getElementById('page-views').textContent = this.formatNumber(analytics.page_views);
        document.getElementById('bounce-rate').textContent = analytics.bounce_rate + '%';
        document.getElementById('avg-session').textContent = this.formatDuration(analytics.avg_session_duration);
        
        // Update top pages list
        const topPagesContainer = document.getElementById('top-pages-list');
        if (topPagesContainer && analytics.top_pages) {
            let html = '';
            analytics.top_pages.forEach(page => {
                html += `
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span>${page.page}</span>
                        <span class="badge bg-primary">${this.formatNumber(page.views)}</span>
                    </div>
                `;
            });
            topPagesContainer.innerHTML = html;
        }
    }

    async loadTrafficData() {
        try {
            const [trafficResponse, geoResponse, realtimeResponse] = await Promise.all([
                fetch('/dashboard/api/traffic/realtime'),
                fetch('/dashboard/api/analytics/countries'),
                fetch('/dashboard/api/traffic/active-users')
            ]);
            
            const trafficData = await trafficResponse.json();
            const geoData = await geoResponse.json();
            const realtimeData = await realtimeResponse.json();
            
            this.updateTrafficChart(trafficData);
            this.updateGeographicData(geoData);
            this.updateRealtimeTraffic(trafficData);
        } catch (error) {
            console.error('Failed to load traffic data:', error);
        }
    }

    updateGeographicData(geoStats) {
        if (this.charts.geographic) {
            const labels = [];
            const data = [];
            
            Object.keys(geoStats).forEach(countryCode => {
                const country = geoStats[countryCode];
                labels.push(country.name);
                data.push(country.visits);
            });
            
            this.charts.geographic.data.labels = labels;
            this.charts.geographic.data.datasets[0].data = data;
            this.charts.geographic.update();
        }
    }

    updateRealtimeTraffic(traffic) {
        const container = document.getElementById('realtime-traffic');
        if (!container) return;
        
        let html = '';
        traffic.slice(0, 10).forEach(visitor => {
            const timeAgo = this.timeAgo(visitor.timestamp * 1000);
            html += `
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div>
                        <strong>${visitor.ip}</strong>
                        <small class="text-muted d-block">${visitor.page}</small>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-secondary">${visitor.country}</span>
                        <small class="text-muted d-block">${timeAgo}</small>
                    </div>
                </div>
            `;
        });
        
        container.innerHTML = html;
    }

    async loadSecurityData() {
        try {
            const [blockedResponse, eventsResponse] = await Promise.all([
                fetch('/dashboard/api/security/blocked-ips'),
                fetch('/dashboard/api/security/events')
            ]);
            
            const blockedData = await blockedResponse.json();
            const eventsData = await eventsResponse.json();
            
            this.updateSecurityData({
                blocked_ips: blockedData,
                events: eventsData
            });
        } catch (error) {
            console.error('Failed to load security data:', error);
        }
    }

    updateSecurityData(security) {
        // Update blocked IPs list
        const blockedIPsContainer = document.getElementById('blocked-ips-list');
        if (blockedIPsContainer) {
            let html = '';
            security.blocked_ips.slice(0, 10).forEach(ip => {
                html += `
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div>
                            <strong>${ip.ip}</strong>
                            <small class="text-muted d-block">
                                ${ip.reason} - ${ip.blocked_at}
                            </small>
                        </div>
                        <button class="btn btn-sm btn-success ip-action" 
                                data-action="unblock" 
                                data-ip="${ip.ip}">
                            Unblock
                        </button>
                    </div>
                `;
            });
            blockedIPsContainer.innerHTML = html;
        }
        
        // Update security events
        const eventsContainer = document.getElementById('security-events-list');
        if (eventsContainer) {
            let html = '';
            security.events.slice(0, 10).forEach(event => {
                const severityClass = this.getSeverityClass(event.severity);
                html += `
                    <div class="d-flex align-items-center py-2 border-bottom">
                        <span class="badge ${severityClass} me-2">${event.severity}</span>
                        <div class="flex-grow-1">
                            <div>${event.message}</div>
                            <small class="text-muted">IP: ${event.ip} - ${event.timestamp}</small>
                        </div>
                    </div>
                `;
            });
            eventsContainer.innerHTML = html;
        }
    }

    async loadLogData() {
        try {
            const response = await fetch('/dashboard/api/logs/view?lines=50');
            const data = await response.json();
            
            this.updateLogData(data);
        } catch (error) {
            console.error('Failed to load log data:', error);
        }
    }

    updateLogData(logs) {
        const container = document.getElementById('log-entries');
        if (!container) return;
        
        let html = '';
        logs.forEach(log => {
            const logClass = this.getLogClass(log);
            html += `
                <div class="log-entry ${logClass}">
                    <pre>${log}</pre>
                </div>
            `;
        });
        
        container.innerHTML = html;
    }

    async searchLogs(query) {
        if (!query.trim()) {
            this.loadLogData();
            return;
        }
        
        try {
            const response = await fetch(`/dashboard/api/logs/search?q=${encodeURIComponent(query)}`);
            const data = await response.json();
            
            this.updateLogData(data);
        } catch (error) {
            console.error('Log search failed:', error);
        }
    }

    async handleIPAction(button) {
        const action = button.dataset.action;
        const ip = button.dataset.ip;
        
        button.disabled = true;
        const originalText = button.textContent;
        button.textContent = 'Processing...';
        
        try {
            const response = await fetch(`/dashboard/api/security/${action}-ip`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ ip: ip })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showNotification(data.message, 'success');
                this.loadSecurityData(); // Refresh security data
            } else {
                this.showNotification(data.error, 'error');
            }
        } catch (error) {
            console.error('IP action failed:', error);
            this.showNotification('IP action failed', 'error');
        } finally {
            button.disabled = false;
            button.textContent = originalText;
        }
    }

    async blockIPAddress() {
        const ipInput = document.getElementById('ip-to-block');
        const ip = ipInput.value.trim();
        
        if (!ip) {
            this.showNotification('Please enter an IP address', 'error');
            return;
        }
        
        try {
            const response = await fetch('/dashboard/api/security/block-ip', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ ip: ip })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showNotification(data.message, 'success');
                ipInput.value = '';
                this.loadSecurityData(); // Refresh security data
            } else {
                this.showNotification(data.error, 'error');
            }
        } catch (error) {
            console.error('IP blocking failed:', error);
            this.showNotification('IP blocking failed', 'error');
        }
    }

    startRealTimeUpdates() {
        if (!this.isRealTimeEnabled) return;
        
        // Main dashboard updates
        this.intervals.systemStats = setInterval(() => {
            if (this.currentTab === 'dashboard') {
                this.loadSystemStats();
            }
        }, this.refreshInterval);
        
        this.intervals.services = setInterval(() => {
            if (this.currentTab === 'services' || this.currentTab === 'dashboard') {
                this.loadServiceStatus();
            }
        }, this.refreshInterval);
        
        this.intervals.analytics = setInterval(() => {
            if (this.currentTab === 'analytics') {
                this.loadAnalyticsData();
                this.loadTrafficData();
            }
        }, this.refreshInterval * 2); // Less frequent for analytics
        
        this.intervals.security = setInterval(() => {
            if (this.currentTab === 'security') {
                this.loadSecurityData();
            }
        }, this.refreshInterval);
        
        this.intervals.logs = setInterval(() => {
            if (this.currentTab === 'logs') {
                this.loadLogData();
            }
        }, this.refreshInterval);
    }

    toggleRealTime() {
        this.isRealTimeEnabled = !this.isRealTimeEnabled;
        const button = document.getElementById('toggle-realtime');
        
        if (this.isRealTimeEnabled) {
            this.startRealTimeUpdates();
            button.innerHTML = '<i class="bi bi-pause-fill"></i> Pause Updates';
            button.classList.remove('btn-success');
            button.classList.add('btn-warning');
            this.showNotification('Real-time updates enabled', 'success');
        } else {
            this.stopRealTimeUpdates();
            button.innerHTML = '<i class="bi bi-play-fill"></i> Resume Updates';
            button.classList.remove('btn-warning');
            button.classList.add('btn-success');
            this.showNotification('Real-time updates paused', 'info');
        }
    }

    stopRealTimeUpdates() {
        Object.keys(this.intervals).forEach(key => {
            if (this.intervals[key]) {
                clearInterval(this.intervals[key]);
                delete this.intervals[key];
            }
        });
    }

    refreshAllData() {
        this.showNotification('Refreshing all data...', 'info');
        this.loadInitialData();
    }

    handleTabChange() {
        // Load data for current tab if not loaded recently
        switch(this.currentTab) {
            case 'dashboard':
                this.loadSystemStats();
                this.loadServiceStatus();
                break;
            case 'services':
                this.loadServiceStatus();
                break;
            case 'analytics':
                this.loadAnalyticsData();
                this.loadTrafficData();
                break;
            case 'security':
                this.loadSecurityData();
                break;
            case 'logs':
                this.loadLogData();
                break;
        }
    }

    exportLogs() {
        // Create a simple text export of current logs
        const logEntries = document.querySelectorAll('.log-entry');
        let content = '';
        
        logEntries.forEach(entry => {
            content += entry.textContent + '\n';
        });
        
        const blob = new Blob([content], { type: 'text/plain' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `dockline-logs-${new Date().toISOString().split('T')[0]}.txt`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
        
        this.showNotification('Logs exported successfully', 'success');
    }

    clearLogs() {
        if (confirm('Are you sure you want to clear all logs? This action cannot be undone.')) {
            // This would typically make an API call to clear logs
            document.getElementById('log-entries').innerHTML = 
                '<div class="text-center text-muted py-4">Logs cleared</div>';
            this.showNotification('Logs cleared', 'info');
        }
    }

    showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `alert alert-${this.getAlertClass(type)} alert-dismissible fade show position-fixed`;
        notification.style.cssText = 'top: 20px; right: 20px; z-index: 1050; min-width: 300px;';
        notification.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 5000);
    }

    showSecurityAlert(alert) {
        // Show security-specific notifications with higher priority
        this.showNotification(`Security Alert: ${alert.message}`, 'danger');
        
        // You could add sound notification here
        if ('Notification' in window) {
            new Notification('Dockline Security Alert', {
                body: alert.message,
                icon: '/dashboard/assets/images/icon.png'
            });
        }
    }

    // Utility functions
    formatUptime(seconds) {
        const days = Math.floor(seconds / 86400);
        const hours = Math.floor((seconds % 86400) / 3600);
        const minutes = Math.floor((seconds % 3600) / 60);
        
        return `${days}d ${hours}h ${minutes}m`;
    }

    formatNumber(num) {
        return new Intl.NumberFormat().format(num);
    }

    formatDuration(seconds) {
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = seconds % 60;
        return `${minutes}m ${remainingSeconds}s`;
    }

    timeAgo(timestamp) {
        const now = Date.now();
        const diff = now - timestamp;
        const seconds = Math.floor(diff / 1000);
        
        if (seconds < 60) return `${seconds}s ago`;
        
        const minutes = Math.floor(seconds / 60);
        if (minutes < 60) return `${minutes}m ago`;
        
        const hours = Math.floor(minutes / 60);
        if (hours < 24) return `${hours}h ago`;
        
        const days = Math.floor(hours / 24);
        return `${days}d ago`;
    }

    getSeverityClass(severity) {
        const classes = {
            'low': 'bg-success',
            'medium': 'bg-warning',
            'high': 'bg-danger',
            'critical': 'bg-danger',
            'info': 'bg-info',
            'warning': 'bg-warning',
            'error': 'bg-danger'
        };
        return classes[severity.toLowerCase()] || 'bg-secondary';
    }

    getLogClass(log) {
        const logLower = log.toLowerCase();
        if (logLower.includes('error') || logLower.includes('failed')) {
            return 'log-error';
        }
        if (logLower.includes('warning') || logLower.includes('warn')) {
            return 'log-warning';
        }
        if (logLower.includes('info') || logLower.includes('success')) {
            return 'log-info';
        }
        return 'log-default';
    }

    getAlertClass(type) {
        const classes = {
            'success': 'success',
            'error': 'danger',
            'warning': 'warning',
            'info': 'info'
        };
        return classes[type] || 'info';
    }
}

// Initialize dashboard when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.dashboard = new DocklineDashboard();
    
    // Request notification permission
    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission();
    }
});

// Handle page visibility changes to pause updates when not visible
document.addEventListener('visibilitychange', () => {
    if (window.dashboard) {
        if (document.hidden) {
            window.dashboard.stopRealTimeUpdates();
        } else if (window.dashboard.isRealTimeEnabled) {
            window.dashboard.startRealTimeUpdates();
        }
    }
});