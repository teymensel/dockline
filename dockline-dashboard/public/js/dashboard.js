// Dockline Control Panel - Modern Dark Theme Dashboard

class DocklineDashboard {
    constructor() {
        this.socket = null;
        this.isConnected = false;
        this.reconnectTimer = null;
        this.charts = {};
        this.systemData = {};
        this.services = {};
        this.activeTab = 'dashboard';
        this.sidebarCollapsed = false;
        
        this.init();
    }

    init() {
        this.initWebSocket();
        this.bindEvents();
        this.initCharts();
        this.startDataUpdates();
        this.loadServices();
        this.updateLastUpdateTime();
    }

    // WebSocket Connection
    initWebSocket() {
        try {
            this.socket = io();
            
            this.socket.on('connect', () => {
                console.log('✅ WebSocket Connected');
                this.isConnected = true;
                this.updateConnectionStatus(true);
                if (this.reconnectTimer) {
                    clearInterval(this.reconnectTimer);
                    this.reconnectTimer = null;
                }
            });

            this.socket.on('disconnect', () => {
                console.log('❌ WebSocket Disconnected');
                this.isConnected = false;
                this.updateConnectionStatus(false);
                this.startReconnectTimer();
            });

            this.socket.on('systemUpdate', (data) => {
                this.systemData = data;
                this.updateSystemStats(data);
                this.updatePerformanceChart(data);
            });

            this.socket.on('serviceUpdate', (data) => {
                this.services = data;
                this.updateServiceToggles(data);
                this.updateFooterStatus(data);
            });

            this.socket.on('logUpdate', (data) => {
                this.addLogEntry(data);
            });

            this.socket.on('securityEvent', (data) => {
                this.addSecurityEvent(data);
                this.showNotification(data.message, data.severity || 'info');
            });

            this.socket.on('analyticsUpdate', (data) => {
                this.updateAnalytics(data);
            });

        } catch (error) {
            console.error('WebSocket connection error:', error);
            this.startReconnectTimer();
        }
    }

    startReconnectTimer() {
        if (this.reconnectTimer) return;
        
        this.reconnectTimer = setInterval(() => {
            if (!this.isConnected) {
                console.log('🔄 Attempting to reconnect...');
                this.initWebSocket();
            }
        }, 5000);
    }

    updateConnectionStatus(connected) {
        const status = document.getElementById('connection-status');
        if (status) {
            if (connected) {
                status.className = 'badge bg-success status-pulse';
                status.textContent = 'Ready';
            } else {
                status.className = 'badge bg-danger';
                status.textContent = 'Disconnected';
            }
        }
    }

    // Event Bindings
    bindEvents() {
        // Tab switching
        document.querySelectorAll('.nav-link[data-tab]').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                this.switchTab(link.dataset.tab);
            });
        });

        // Sidebar toggle
        const sidebarToggle = document.getElementById('sidebar-toggle');
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', () => this.toggleSidebar());
        }

        // Theme toggle
        const themeToggle = document.getElementById('theme-toggle');
        if (themeToggle) {
            themeToggle.addEventListener('click', () => this.toggleTheme());
        }

        // Refresh button
        const refreshBtn = document.getElementById('refresh-btn');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => this.refreshAll());
        }

        // Fullscreen toggle
        const fullscreenBtn = document.getElementById('fullscreen-btn');
        if (fullscreenBtn) {
            fullscreenBtn.addEventListener('click', () => this.toggleFullscreen());
        }

        // Service toggles
        document.querySelectorAll('.service-toggle').forEach(toggle => {
            toggle.addEventListener('change', (e) => {
                const service = e.target.dataset.service;
                const action = e.target.checked ? 'start' : 'stop';
                this.performServiceAction(action, service);
            });
        });

        // Service menus
        document.querySelectorAll('.btn-menu').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const service = e.target.closest('.btn-menu').dataset.service;
                this.showServiceMenu(service, e.target);
            });
        });

        // IP blocking form
        const blockIpForm = document.getElementById('block-ip-form');
        if (blockIpForm) {
            blockIpForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.blockIP();
            });
        }

        // Refresh buttons
        document.querySelectorAll('[data-refresh]').forEach(btn => {
            btn.addEventListener('click', () => {
                const target = btn.dataset.refresh;
                this.refreshData(target);
            });
        });

        // Window resize
        window.addEventListener('resize', () => {
            if (this.charts) {
                Object.values(this.charts).forEach(chart => {
                    if (chart && chart.resize) chart.resize();
                });
            }
        });

        // Mobile detection
        if (window.innerWidth <= 1024) {
            this.sidebarCollapsed = true;
            document.getElementById('sidebar').classList.remove('show');
        }
    }

    // Sidebar Management
    toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('main-content');
        
        this.sidebarCollapsed = !this.sidebarCollapsed;
        
        if (this.sidebarCollapsed) {
            sidebar.classList.remove('show');
            mainContent.classList.add('expanded');
        } else {
            sidebar.classList.add('show');
            mainContent.classList.remove('expanded');
        }
    }

    // Tab Management
    switchTab(tabName) {
        // Update nav links
        document.querySelectorAll('.nav-link').forEach(link => {
            link.classList.remove('active');
        });
        document.querySelector(`[data-tab="${tabName}"]`).classList.add('active');

        // Update tab content
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.remove('active');
        });
        document.getElementById(`${tabName}-tab`).classList.add('active');

        // Update breadcrumb
        const breadcrumb = document.querySelector('.breadcrumb span');
        if (breadcrumb) {
            breadcrumb.textContent = tabName.charAt(0).toUpperCase() + tabName.slice(1);
        }

        this.activeTab = tabName;

        // Load specific data for the tab
        switch(tabName) {
            case 'analytics':
                this.loadAnalytics();
                break;
            case 'security':
                this.loadSecurityEvents();
                break;
            case 'logs':
                this.loadLogs();
                break;
            case 'files':
                this.loadFileManager();
                break;
            case 'services':
                this.loadServicesOverview();
                break;
        }
    }

    // Charts Initialization
    initCharts() {
        const perfCtx = document.getElementById('performance-chart');
        if (perfCtx) {
            this.charts.performance = new Chart(perfCtx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [
                        {
                            label: 'CPU %',
                            data: [],
                            borderColor: '#6366f1',
                            backgroundColor: 'rgba(99, 102, 241, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointRadius: 0,
                            pointHoverRadius: 4
                        },
                        {
                            label: 'Memory %',
                            data: [],
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointRadius: 0,
                            pointHoverRadius: 4
                        },
                        {
                            label: 'Disk %',
                            data: [],
                            borderColor: '#f59e0b',
                            backgroundColor: 'rgba(245, 158, 11, 0.1)',
                            tension: 0.4,
                            fill: false,
                            pointRadius: 0,
                            pointHoverRadius: 4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                color: '#cbd5e1',
                                font: {
                                    size: 12
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                color: '#64748b',
                                font: {
                                    size: 11
                                }
                            },
                            grid: {
                                color: '#334155'
                            }
                        },
                        x: {
                            ticks: {
                                color: '#64748b',
                                font: {
                                    size: 11
                                }
                            },
                            grid: {
                                color: '#334155'
                            }
                        }
                    }
                }
            });
        }
    }

    // System Stats Updates
    updateSystemStats(data) {
        // Update CPU
        if (data.cpu) {
            const cpuElement = document.getElementById('cpu-usage');
            const cpuProgress = document.getElementById('cpu-progress');
            if (cpuElement) {
                cpuElement.textContent = `${Math.round(data.cpu.usage)}%`;
            }
            if (cpuProgress) {
                cpuProgress.style.width = `${data.cpu.usage}%`;
            }
        }

        // Update Memory
        if (data.memory) {
            const memElement = document.getElementById('memory-usage');
            const memProgress = document.getElementById('memory-progress');
            const usage = (data.memory.used / data.memory.total) * 100;
            if (memElement) {
                memElement.textContent = `${Math.round(usage)}%`;
            }
            if (memProgress) {
                memProgress.style.width = `${usage}%`;
            }
        }

        // Update Disk
        if (data.disk) {
            const diskElement = document.getElementById('disk-usage');
            const diskProgress = document.getElementById('disk-progress');
            const usage = (data.disk.used / data.disk.total) * 100;
            if (diskElement) {
                diskElement.textContent = `${Math.round(usage)}%`;
            }
            if (diskProgress) {
                diskProgress.style.width = `${usage}%`;
            }
        }

        // Update Network
        if (data.network) {
            const networkElement = document.getElementById('network-speed');
            if (networkElement) {
                networkElement.textContent = `${this.formatBytes(data.network.rx)}/s`;
                const nextSibling = networkElement.nextElementSibling;
                if (nextSibling) {
                    nextSibling.textContent = `${this.formatBytes(data.network.tx)}/s ↑ ${this.formatBytes(data.network.rx)}/s ↓`;
                }
            }
        }
    }

    updatePerformanceChart(data) {
        if (!this.charts.performance || !data.cpu || !data.memory) return;

        const now = new Date().toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});
        const cpuUsage = Math.round(data.cpu.usage);
        const memUsage = Math.round((data.memory.used / data.memory.total) * 100);
        const diskUsage = data.disk ? Math.round((data.disk.used / data.disk.total) * 100) : 0;

        this.charts.performance.data.labels.push(now);
        this.charts.performance.data.datasets[0].data.push(cpuUsage);
        this.charts.performance.data.datasets[1].data.push(memUsage);
        this.charts.performance.data.datasets[2].data.push(diskUsage);

        // Keep only last 20 data points
        if (this.charts.performance.data.labels.length > 20) {
            this.charts.performance.data.labels.shift();
            this.charts.performance.data.datasets.forEach(dataset => {
                dataset.data.shift();
            });
        }

        this.charts.performance.update('none');
    }

    // Service Management
    updateServiceToggles(services) {
        Object.keys(services).forEach(serviceKey => {
            const toggle = document.getElementById(`${serviceKey}-toggle`);
            if (toggle) {
                toggle.checked = services[serviceKey].running;
            }
        });
    }

    updateFooterStatus(services) {
        const statusItems = document.querySelectorAll('.status-item');
        statusItems.forEach(item => {
            const text = item.textContent.toLowerCase();
            if (text.includes('apache')) {
                const icon = item.querySelector('i');
                const statusText = item.querySelector('small');
                if (services.apache && services.apache.running) {
                    icon.className = 'fas fa-server text-success';
                    statusText.textContent = 'Apache • Running';
                } else {
                    icon.className = 'fas fa-server text-danger';
                    statusText.textContent = 'Apache • Stopped';
                }
            } else if (text.includes('mysql')) {
                const icon = item.querySelector('i');
                const statusText = item.querySelector('small');
                if (services.mysql && services.mysql.running) {
                    icon.className = 'fas fa-database text-success';
                    statusText.textContent = 'MySQL • Running';
                } else {
                    icon.className = 'fas fa-database text-danger';
                    statusText.textContent = 'MySQL • Stopped';
                }
            }
        });
    }

    async performServiceAction(action, service) {
        try {
            this.showLoading(true);
            
            const response = await fetch(`/api/services/${service}/${action}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                }
            });

            const result = await response.json();
            
            if (result.success) {
                const actionText = action === 'start' ? 'başlatıldı' : action === 'stop' ? 'durduruldu' : 'yeniden başlatıldı';
                this.showNotification(`${service} servisi başarıyla ${actionText}`, 'success');
            } else {
                this.showNotification(`${service} servisi ${action} işlemi başarısız: ${result.error}`, 'error');
                // Revert toggle state
                const toggle = document.getElementById(`${service}-toggle`);
                if (toggle) {
                    toggle.checked = !toggle.checked;
                }
            }

        } catch (error) {
            console.error('Service action error:', error);
            this.showNotification('Servis işlemi sırasında hata oluştu', 'error');
            // Revert toggle state
            const toggle = document.getElementById(`${service}-toggle`);
            if (toggle) {
                toggle.checked = !toggle.checked;
            }
        } finally {
            this.showLoading(false);
        }
    }

    showServiceMenu(service, button) {
        // Create context menu for service actions
        const menu = document.createElement('div');
        menu.className = 'service-context-menu';
        menu.innerHTML = `
            <div class="menu-item" onclick="dashboard.performServiceAction('restart', '${service}')">
                <i class="fas fa-redo"></i> Restart
            </div>
            <div class="menu-item" onclick="dashboard.openServiceConfig('${service}')">
                <i class="fas fa-cog"></i> Configuration
            </div>
            <div class="menu-item" onclick="dashboard.viewServiceLogs('${service}')">
                <i class="fas fa-file-alt"></i> View Logs
            </div>
        `;

        // Position menu
        const rect = button.getBoundingClientRect();
        menu.style.position = 'fixed';
        menu.style.top = `${rect.bottom + 5}px`;
        menu.style.left = `${rect.left}px`;
        menu.style.zIndex = '1000';

        document.body.appendChild(menu);

        // Remove menu on click outside
        const removeMenu = (e) => {
            if (!menu.contains(e.target)) {
                menu.remove();
                document.removeEventListener('click', removeMenu);
            }
        };
        setTimeout(() => document.addEventListener('click', removeMenu), 100);
    }

    // Load Services Overview
    async loadServicesOverview() {
        const container = document.getElementById('services-overview');
        if (container) {
            container.innerHTML = '<p class="loading-text">Loading services...</p>';
            
            // Simulate loading services data
            setTimeout(() => {
                container.innerHTML = `
                    <div class="service-overview-card">
                        <div class="service-header">
                            <h4><i class="fas fa-globe"></i> Apache HTTP Server</h4>
                            <span class="status-badge running">Running</span>
                        </div>
                        <div class="service-details">
                            <p>Port: 80, 443</p>
                            <p>Version: 2.4.54</p>
                            <p>Uptime: 2h 15m</p>
                        </div>
                        <div class="service-actions">
                            <button class="btn btn-sm btn-outline-secondary" onclick="dashboard.performServiceAction('restart', 'apache')">
                                <i class="fas fa-redo"></i> Restart
                            </button>
                            <button class="btn btn-sm btn-outline-primary" onclick="dashboard.openServiceConfig('apache')">
                                <i class="fas fa-cog"></i> Config
                            </button>
                        </div>
                    </div>
                    
                    <div class="service-overview-card">
                        <div class="service-header">
                            <h4><i class="fas fa-database"></i> MySQL Database</h4>
                            <span class="status-badge running">Running</span>
                        </div>
                        <div class="service-details">
                            <p>Port: 3306</p>
                            <p>Version: 8.0.32</p>
                            <p>Databases: 5</p>
                        </div>
                        <div class="service-actions">
                            <button class="btn btn-sm btn-outline-secondary" onclick="dashboard.performServiceAction('restart', 'mysql')">
                                <i class="fas fa-redo"></i> Restart
                            </button>
                            <button class="btn btn-sm btn-outline-primary" onclick="dashboard.openServiceConfig('mysql')">
                                <i class="fas fa-cog"></i> Config
                            </button>
                        </div>
                    </div>
                `;
            }, 1000);
        }
    }

    // Theme and UI
    toggleTheme() {
        const html = document.documentElement;
        const currentTheme = html.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        
        html.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        
        const themeToggle = document.getElementById('theme-toggle');
        if (themeToggle) {
            themeToggle.innerHTML = newTheme === 'dark' 
                ? '<i class="fas fa-moon"></i>' 
                : '<i class="fas fa-sun"></i>';
        }
    }

    toggleFullscreen() {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen();
        } else {
            document.exitFullscreen();
        }
    }

    refreshAll() {
        this.showNotification('Refreshing dashboard...', 'info');
        if (this.socket) {
            this.socket.emit('requestSystemData');
            this.socket.emit('requestServiceStatus');
        }
        this.updateLastUpdateTime();
    }

    updateLastUpdateTime() {
        const element = document.getElementById('last-update');
        if (element) {
            element.textContent = new Date().toLocaleTimeString();
        }
    }

    // Data Loading Methods
    async loadServices() {
        // Load initial service status
        if (this.socket) {
            this.socket.emit('requestServiceStatus');
        }
    }

    async loadAnalytics() {
        // Load analytics data
        try {
            const response = await fetch('/api/analytics');
            const data = await response.json();
            this.updateAnalytics(data);
        } catch (error) {
            console.error('Load analytics error:', error);
        }
    }

    async loadSecurityEvents() {
        // Load security events
        const container = document.getElementById('security-events-list');
        if (container) {
            container.innerHTML = '<p class="loading-text">Loading events...</p>';
            // Implement actual loading logic
        }
    }

    async loadLogs() {
        // Load system logs
        const container = document.getElementById('log-container');
        if (container) {
            // Add some sample log entries
            this.addLogEntry({
                level: 'info',
                message: 'Dashboard refreshed',
                timestamp: new Date()
            });
        }
    }

    async loadFileManager() {
        // Load file manager
        const container = document.getElementById('file-browser');
        if (container) {
            container.innerHTML = '<p class="loading-text">Loading files...</p>';
            // Implement actual file loading logic
        }
    }

    // Utility Methods
    updateAnalytics(data) {
        if (data.visitors) {
            const elements = {
                'total-visitors': data.visitors.total,
                'online-visitors': data.visitors.online,
                'today-visitors': data.visitors.today,
                'unique-visitors': data.visitors.unique
            };
            
            Object.keys(elements).forEach(id => {
                const element = document.getElementById(id);
                if (element) {
                    this.animateValue(element, parseInt(element.textContent) || 0, elements[id], 1000);
                }
            });
        }
    }

    addLogEntry(logData) {
        const logContainer = document.getElementById('log-container');
        if (logContainer) {
            const logEntry = document.createElement('div');
            logEntry.className = `log-entry log-${logData.level || 'default'}`;
            logEntry.textContent = `[${new Date(logData.timestamp).toLocaleTimeString()}] ${logData.message}`;
            
            logContainer.appendChild(logEntry);
            logContainer.scrollTop = logContainer.scrollHeight;
            
            // Keep only last 100 log entries
            while (logContainer.children.length > 100) {
                logContainer.removeChild(logContainer.firstChild);
            }
        }
    }

    async blockIP() {
        const ipInput = document.getElementById('ip-address');
        const reasonInput = document.getElementById('block-reason');
        
        if (!ipInput.value) {
            this.showNotification('Lütfen geçerli bir IP adresi girin', 'warning');
            return;
        }

        try {
            const response = await fetch('/api/security/block-ip', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    ip: ipInput.value,
                    reason: reasonInput.value || 'Manual block'
                })
            });

            const result = await response.json();
            
            if (result.success) {
                this.showNotification(`IP adresi ${ipInput.value} başarıyla engellendi`, 'success');
                ipInput.value = '';
                reasonInput.value = '';
            } else {
                this.showNotification(`IP engelleme başarısız: ${result.error}`, 'error');
            }

        } catch (error) {
            console.error('Block IP error:', error);
            this.showNotification('IP engelleme sırasında hata oluştu', 'error');
        }
    }

    startDataUpdates() {
        // Request initial data
        if (this.socket) {
            this.socket.emit('requestSystemData');
            this.socket.emit('requestServiceStatus');
        }
        
        // Update time every second
        setInterval(() => {
            this.updateLastUpdateTime();
        }, 1000);
    }

    refreshData(target) {
        switch(target) {
            case 'system':
                if (this.socket) this.socket.emit('requestSystemData');
                break;
            case 'services':
                if (this.socket) this.socket.emit('requestServiceStatus');
                break;
            case 'security':
                this.loadSecurityEvents();
                break;
            case 'analytics':
                this.loadAnalytics();
                break;
            case 'logs':
                this.loadLogs();
                break;
            case 'files':
                this.loadFileManager();
                break;
        }
    }

    showLoading(show) {
        const overlay = document.getElementById('loading-overlay');
        if (overlay) {
            overlay.style.display = show ? 'flex' : 'none';
        }
    }

    showNotification(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast show bg-${type === 'success' ? 'success' : type === 'error' ? 'danger' : type === 'warning' ? 'warning' : 'info'}`;
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 16px;
            border-radius: 8px;
            color: white;
            font-size: 14px;
            font-weight: 500;
            z-index: 1060;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            max-width: 350px;
            opacity: 0;
            transform: translateX(100%);
            transition: all 0.3s ease;
        `;
        
        toast.innerHTML = `
            <div style="display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'times' : type === 'warning' ? 'exclamation' : 'info'}-circle"></i>
                ${message}
            </div>
        `;

        document.body.appendChild(toast);

        // Animate in
        setTimeout(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translateX(0)';
        }, 100);

        // Remove after 3 seconds
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100%)';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    formatBytes(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    animateValue(element, start, end, duration) {
        let startTime = null;
        
        function animate(currentTime) {
            if (startTime === null) startTime = currentTime;
            const timeElapsed = currentTime - startTime;
            const progress = Math.min(timeElapsed / duration, 1);
            
            const currentValue = Math.floor(progress * (end - start) + start);
            element.textContent = currentValue.toLocaleString();
            
            if (progress < 1) {
                requestAnimationFrame(animate);
            }
        }
        
        requestAnimationFrame(animate);
    }

    // Service Management Methods
    async startAllServices() {
        const services = ['apache', 'mysql', 'postgresql', 'filezilla', 'mercury', 'tomcat'];
        for (const service of services) {
            await this.performServiceAction('start', service);
        }
    }

    async stopAllServices() {
        const services = ['apache', 'mysql', 'postgresql', 'filezilla', 'mercury', 'tomcat'];
        for (const service of services) {
            await this.performServiceAction('stop', service);
        }
    }

    async restartAllServices() {
        const services = ['apache', 'mysql', 'postgresql', 'filezilla', 'mercury', 'tomcat'];
        for (const service of services) {
            await this.performServiceAction('restart', service);
        }
    }

    openServiceConfig(service) {
        this.showNotification(`Opening ${service} configuration...`, 'info');
        // Implement configuration opening logic
    }

    viewServiceLogs(service) {
        this.switchTab('logs');
        this.showNotification(`Viewing ${service} logs...`, 'info');
        // Filter logs for specific service
    }

    clearLogs() {
        const container = document.getElementById('log-container');
        if (container) {
            container.innerHTML = '<div class="log-entry">Logs cleared...</div>';
        }
    }
}

// Initialize Dashboard
let dashboard;
document.addEventListener('DOMContentLoaded', () => {
    dashboard = new DocklineDashboard();
    
    // Auto-hide sidebar on mobile
    if (window.innerWidth <= 1024) {
        setTimeout(() => {
            dashboard.toggleSidebar();
        }, 1000);
    }
});

// Global functions for inline event handlers
window.dashboard = dashboard;

// Add some CSS for service context menu and overview cards
const style = document.createElement('style');
style.textContent = `
.service-context-menu {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 8px;
    box-shadow: var(--shadow-lg);
    min-width: 150px;
    z-index: 1000;
}

.service-context-menu .menu-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1rem;
    cursor: pointer;
    font-size: 13px;
    color: var(--text-secondary);
    transition: all 0.2s ease;
}

.service-context-menu .menu-item:hover {
    background-color: var(--bg-hover);
    color: var(--text-primary);
}

.service-context-menu .menu-item:first-child {
    border-top-left-radius: 8px;
    border-top-right-radius: 8px;
}

.service-context-menu .menu-item:last-child {
    border-bottom-left-radius: 8px;
    border-bottom-right-radius: 8px;
}

.service-overview-card {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 1rem;
    transition: all 0.3s ease;
}

.service-overview-card:hover {
    box-shadow: var(--shadow-lg);
    border-color: var(--border-light);
}

.service-overview-card .service-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.service-overview-card .service-header h4 {
    font-size: 16px;
    font-weight: 600;
    color: var(--text-primary);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.status-badge {
    font-size: 11px;
    font-weight: 600;
    padding: 4px 8px;
    border-radius: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-badge.running {
    background-color: var(--success-color);
    color: white;
}

.status-badge.stopped {
    background-color: var(--danger-color);
    color: white;
}

.service-overview-card .service-details {
    margin-bottom: 1rem;
}

.service-overview-card .service-details p {
    margin: 0 0 0.25rem;
    font-size: 13px;
    color: var(--text-secondary);
}

.service-overview-card .service-actions {
    display: flex;
    gap: 0.5rem;
}
`;
document.head.appendChild(style);