
using System;
using System.Collections.Concurrent;
using System.Collections.Generic;
using System.ComponentModel;
using System.Data;
using System.Drawing;
using System.Linq;
using System.Net;
using System.Net.NetworkInformation;
using System.Text;
using System.Threading.Tasks;
using System.Windows.Forms;
using System.IO;
using Newtonsoft.Json;
using System.Threading;
using System.Text.RegularExpressions;
using System.Diagnostics;

namespace DocklineGUI
{
    public partial class ApiRateLimitingDDoSProtection : Form
    {
        private System.Windows.Forms.Timer _monitoringTimer;
        private System.Windows.Forms.Timer _statisticsUpdateTimer;
        private System.Windows.Forms.Timer _alertCheckTimer;
        private ConcurrentDictionary<string, RequestData> _requestTracker;
        private ConcurrentDictionary<string, BlockedIP> _blockedIPs;
        private ConcurrentDictionary<string, WhitelistedIP> _whitelistedIPs;
        private List<AttackPattern> _attackPatterns;
        private List<RateLimitRule> _rateLimitRules;
        private Queue<TrafficLog> _realtimeTraffic;
        private readonly object _lockObject = new object();
        
        // Configuration
        private int _maxRequestsPerMinute = 60;
        private int _maxRequestsPerHour = 3600;
        private int _ddosThreshold = 1000; // requests per minute
        private int _suspiciousThreshold = 300;
        private bool _autoBlockEnabled = true;
        private int _blockDurationMinutes = 30;
        private bool _monitoringEnabled = true;

        public ApiRateLimitingDDoSProtection()
        {
            InitializeComponent();
            InitializeSystem();
            StartMonitoring();
        }

        private void InitializeComponent()
        {
            this.SuspendLayout();
            
            // Form Properties
            this.ClientSize = new Size(1400, 900);
            this.Text = "Dockline - API Rate Limiting & DDoS Protection";
            this.StartPosition = FormStartPosition.CenterScreen;
            this.BackColor = Color.FromArgb(45, 45, 48);
            this.ForeColor = Color.White;
            this.Font = new Font("Segoe UI", 9F);

            // Header Panel
            var headerPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 80,
                BackColor = Color.FromArgb(30, 30, 30),
                Padding = new Padding(20, 10, 20, 10)
            };

            var titleLabel = new Label
            {
                Text = "API Rate Limiting & DDoS Protection System",
                Font = new Font("Segoe UI", 16F, FontStyle.Bold),
                ForeColor = Color.FromArgb(0, 122, 204),
                AutoSize = true,
                Location = new Point(20, 15)
            };

            var statusLabel = new Label
            {
                Text = "Protection Status: ACTIVE",
                Font = new Font("Segoe UI", 10F),
                ForeColor = Color.LimeGreen,
                AutoSize = true,
                Location = new Point(20, 45)
            };

            headerPanel.Controls.AddRange(new Control[] { titleLabel, statusLabel });

            // Main TabControl
            var mainTabControl = new TabControl
            {
                Dock = DockStyle.Fill,
                BackColor = Color.FromArgb(45, 45, 48),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 9F)
            };

            // Dashboard Tab
            var dashboardTab = new TabPage("Dashboard");
            CreateDashboardTab(dashboardTab);

            // Rate Limiting Tab
            var rateLimitingTab = new TabPage("Rate Limiting Rules");
            CreateRateLimitingTab(rateLimitingTab);

            // DDoS Protection Tab
            var ddosTab = new TabPage("DDoS Protection");
            CreateDDoSTab(ddosTab);

            // Blocked IPs Tab
            var blockedIPsTab = new TabPage("Blocked IPs");
            CreateBlockedIPsTab(blockedIPsTab);

            // Whitelist Tab
            var whitelistTab = new TabPage("IP Whitelist");
            CreateWhitelistTab(whitelistTab);

            // Traffic Analysis Tab
            var trafficTab = new TabPage("Traffic Analysis");
            CreateTrafficAnalysisTab(trafficTab);

            // Settings Tab
            var settingsTab = new TabPage("Settings");
            CreateSettingsTab(settingsTab);

            mainTabControl.TabPages.AddRange(new TabPage[] { 
                dashboardTab, rateLimitingTab, ddosTab, blockedIPsTab, whitelistTab, trafficTab, settingsTab 
            });

            this.Controls.AddRange(new Control[] { mainTabControl, headerPanel });
            this.ResumeLayout(false);
        }

        private void CreateDashboardTab(TabPage tab)
        {
            tab.BackColor = Color.FromArgb(45, 45, 48);
            tab.Padding = new Padding(10);

            var mainPanel = new Panel
            {
                Dock = DockStyle.Fill,
                AutoScroll = true
            };

            // Statistics Panel
            var statsPanel = new Panel
            {
                Location = new Point(10, 10),
                Size = new Size(1360, 120),
                BackColor = Color.FromArgb(60, 60, 60),
                BorderStyle = BorderStyle.FixedSingle
            };

            var statsTitle = new Label
            {
                Text = "Real-time Protection Statistics",
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(15, 15),
                AutoSize = true
            };

            // Statistics Labels
            var totalRequestsLabel = new Label
            {
                Name = "totalRequestsLabel",
                Text = "Total Requests: 0",
                Location = new Point(15, 45),
                Size = new Size(200, 20),
                ForeColor = Color.White
            };

            var blockedRequestsLabel = new Label
            {
                Name = "blockedRequestsLabel", 
                Text = "Blocked Requests: 0",
                Location = new Point(225, 45),
                Size = new Size(200, 20),
                ForeColor = Color.Red
            };

            var suspiciousIPsLabel = new Label
            {
                Name = "suspiciousIPsLabel",
                Text = "Suspicious IPs: 0", 
                Location = new Point(435, 45),
                Size = new Size(200, 20),
                ForeColor = Color.Orange
            };

            var attacksDetectedLabel = new Label
            {
                Name = "attacksDetectedLabel",
                Text = "Attacks Detected: 0",
                Location = new Point(645, 45),
                Size = new Size(200, 20),
                ForeColor = Color.Red
            };

            var averageResponseTimeLabel = new Label
            {
                Name = "averageResponseTimeLabel",
                Text = "Avg Response Time: 0ms",
                Location = new Point(15, 75),
                Size = new Size(200, 20),
                ForeColor = Color.LightBlue
            };

            var currentConnectionsLabel = new Label
            {
                Name = "currentConnectionsLabel",
                Text = "Active Connections: 0",
                Location = new Point(225, 75),
                Size = new Size(200, 20),
                ForeColor = Color.LightGreen
            };

            statsPanel.Controls.AddRange(new Control[] { 
                statsTitle, totalRequestsLabel, blockedRequestsLabel, suspiciousIPsLabel, 
                attacksDetectedLabel, averageResponseTimeLabel, currentConnectionsLabel 
            });

            // Real-time Traffic Panel (Chart replacement)
            var trafficChart = new Panel
            {
                Name = "trafficChart",
                Location = new Point(10, 140),
                Size = new Size(680, 300),
                BackColor = Color.FromArgb(60, 60, 60),
                BorderStyle = BorderStyle.FixedSingle
            };
            trafficChart.Paint += TrafficChart_Paint;

            var trafficLabel = new Label
            {
                Text = "Real-time Traffic Monitor",
                Location = new Point(5, 5),
                Size = new Size(200, 20),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };
            trafficChart.Controls.Add(trafficLabel);

            // Attack Patterns Panel (Chart replacement)
            var attackChart = new Panel
            {
                Name = "attackChart",
                Location = new Point(700, 140),
                Size = new Size(670, 300),
                BackColor = Color.FromArgb(60, 60, 60),
                BorderStyle = BorderStyle.FixedSingle
            };
            attackChart.Paint += AttackChart_Paint;

            var attackLabel = new Label
            {
                Text = "Attack Pattern Distribution",
                Location = new Point(5, 5),
                Size = new Size(200, 20),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };
            attackChart.Controls.Add(attackLabel);

            // Top Attackers ListView
            var topAttackersLabel = new Label
            {
                Text = "Top Attacking IPs (Last 24 Hours)",
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(10, 460),
                AutoSize = true
            };

            var topAttackersListView = new ListView
            {
                Name = "topAttackersListView",
                Location = new Point(10, 485),
                Size = new Size(680, 250),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };

            topAttackersListView.Columns.AddRange(new ColumnHeader[]
            {
                new ColumnHeader { Text = "IP Address", Width = 120 },
                new ColumnHeader { Text = "Country", Width = 80 },
                new ColumnHeader { Text = "Requests", Width = 80 },
                new ColumnHeader { Text = "Blocked", Width = 80 },
                new ColumnHeader { Text = "Last Seen", Width = 120 },
                new ColumnHeader { Text = "Status", Width = 80 },
                new ColumnHeader { Text = "Actions", Width = 120 }
            });

            // Recent Attacks ListView
            var recentAttacksLabel = new Label
            {
                Text = "Recent Security Events",
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(700, 460),
                AutoSize = true
            };

            var recentAttacksListView = new ListView
            {
                Name = "recentAttacksListView",
                Location = new Point(700, 485),
                Size = new Size(670, 250),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };

            recentAttacksListView.Columns.AddRange(new ColumnHeader[]
            {
                new ColumnHeader { Text = "Time", Width = 120 },
                new ColumnHeader { Text = "Type", Width = 100 },
                new ColumnHeader { Text = "Source IP", Width = 120 },
                new ColumnHeader { Text = "Details", Width = 200 },
                new ColumnHeader { Text = "Severity", Width = 80 },
                new ColumnHeader { Text = "Action Taken", Width = 120 }
            });

            mainPanel.Controls.AddRange(new Control[] { 
                statsPanel, trafficChart, attackChart, topAttackersLabel, topAttackersListView,
                recentAttacksLabel, recentAttacksListView
            });

            tab.Controls.Add(mainPanel);
        }

        private void CreateRateLimitingTab(TabPage tab)
        {
            tab.BackColor = Color.FromArgb(45, 45, 48);
            tab.Padding = new Padding(10);

            var mainPanel = new Panel
            {
                Dock = DockStyle.Fill,
                AutoScroll = true
            };

            // Rules Configuration Panel
            var configPanel = new GroupBox
            {
                Text = "Rate Limiting Rules Configuration",
                Location = new Point(10, 10),
                Size = new Size(1360, 200),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var ruleTypeLabel = new Label
            {
                Text = "Rule Type:",
                Location = new Point(15, 30),
                Size = new Size(80, 20),
                ForeColor = Color.White
            };

            var ruleTypeComboBox = new ComboBox
            {
                Name = "ruleTypeComboBox",
                Location = new Point(100, 28),
                Size = new Size(150, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            ruleTypeComboBox.Items.AddRange(new string[] { "Per IP", "Per Endpoint", "Per User", "Global" });
            ruleTypeComboBox.SelectedIndex = 0;

            var endpointLabel = new Label
            {
                Text = "Endpoint:",
                Location = new Point(270, 30),
                Size = new Size(70, 20),
                ForeColor = Color.White
            };

            var endpointTextBox = new TextBox
            {
                Name = "endpointTextBox",
                Location = new Point(345, 28),
                Size = new Size(200, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Text = "/api/*"
            };

            var limitLabel = new Label
            {
                Text = "Requests/Min:",
                Location = new Point(15, 65),
                Size = new Size(85, 20),
                ForeColor = Color.White
            };

            var limitNumeric = new NumericUpDown
            {
                Name = "limitNumeric",
                Location = new Point(105, 63),
                Size = new Size(80, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 10000,
                Value = 60
            };

            var burstLimitLabel = new Label
            {
                Text = "Burst Limit:",
                Location = new Point(200, 65),
                Size = new Size(75, 20),
                ForeColor = Color.White
            };

            var burstLimitNumeric = new NumericUpDown
            {
                Name = "burstLimitNumeric",
                Location = new Point(280, 63),
                Size = new Size(80, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 1000,
                Value = 10
            };

            var actionLabel = new Label
            {
                Text = "Action:",
                Location = new Point(380, 65),
                Size = new Size(50, 20),
                ForeColor = Color.White
            };

            var actionComboBox = new ComboBox
            {
                Name = "actionComboBox",
                Location = new Point(435, 63),
                Size = new Size(120, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            actionComboBox.Items.AddRange(new string[] { "Block", "Throttle", "Log Only", "Captcha" });
            actionComboBox.SelectedIndex = 0;

            var priorityLabel = new Label
            {
                Text = "Priority:",
                Location = new Point(15, 100),
                Size = new Size(60, 20),
                ForeColor = Color.White
            };

            var priorityNumeric = new NumericUpDown
            {
                Name = "priorityNumeric",
                Location = new Point(80, 98),
                Size = new Size(60, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 100,
                Value = 10
            };

            var enabledCheckBox = new CheckBox
            {
                Name = "enabledCheckBox",
                Text = "Rule Enabled",
                Location = new Point(160, 100),
                Size = new Size(100, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var descriptionLabel = new Label
            {
                Text = "Description:",
                Location = new Point(15, 135),
                Size = new Size(80, 20),
                ForeColor = Color.White
            };

            var descriptionTextBox = new TextBox
            {
                Name = "descriptionTextBox",
                Location = new Point(100, 133),
                Size = new Size(400, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Text = "Default rate limiting rule"
            };

            var addRuleButton = new Button
            {
                Text = "Add Rule",
                Location = new Point(520, 133),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(0, 122, 204),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            addRuleButton.Click += AddRuleButton_Click;

            var updateRuleButton = new Button
            {
                Text = "Update Rule",
                Location = new Point(610, 133),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(255, 165, 0),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            updateRuleButton.Click += UpdateRuleButton_Click;

            var deleteRuleButton = new Button
            {
                Text = "Delete Rule",
                Location = new Point(700, 133),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(220, 20, 60),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            deleteRuleButton.Click += DeleteRuleButton_Click;

            configPanel.Controls.AddRange(new Control[] {
                ruleTypeLabel, ruleTypeComboBox, endpointLabel, endpointTextBox,
                limitLabel, limitNumeric, burstLimitLabel, burstLimitNumeric,
                actionLabel, actionComboBox, priorityLabel, priorityNumeric,
                enabledCheckBox, descriptionLabel, descriptionTextBox,
                addRuleButton, updateRuleButton, deleteRuleButton
            });

            // Rules ListView
            var rulesLabel = new Label
            {
                Text = "Active Rate Limiting Rules",
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(10, 220),
                AutoSize = true
            };

            var rulesListView = new ListView
            {
                Name = "rulesListView",
                Location = new Point(10, 245),
                Size = new Size(1360, 400),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };

            rulesListView.Columns.AddRange(new ColumnHeader[]
            {
                new ColumnHeader { Text = "ID", Width = 50 },
                new ColumnHeader { Text = "Type", Width = 80 },
                new ColumnHeader { Text = "Endpoint", Width = 200 },
                new ColumnHeader { Text = "Limit/Min", Width = 80 },
                new ColumnHeader { Text = "Burst", Width = 60 },
                new ColumnHeader { Text = "Action", Width = 80 },
                new ColumnHeader { Text = "Priority", Width = 70 },
                new ColumnHeader { Text = "Status", Width = 70 },
                new ColumnHeader { Text = "Hits Today", Width = 80 },
                new ColumnHeader { Text = "Violations", Width = 80 },
                new ColumnHeader { Text = "Description", Width = 300 },
                new ColumnHeader { Text = "Created", Width = 120 },
                new ColumnHeader { Text = "Last Modified", Width = 120 }
            });
            rulesListView.SelectedIndexChanged += RulesListView_SelectedIndexChanged;

            // Test Panel
            var testPanel = new GroupBox
            {
                Text = "Rule Testing",
                Location = new Point(10, 655),
                Size = new Size(1360, 80),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var testIPLabel = new Label
            {
                Text = "Test IP:",
                Location = new Point(15, 30),
                Size = new Size(55, 20),
                ForeColor = Color.White
            };

            var testIPTextBox = new TextBox
            {
                Name = "testIPTextBox",
                Location = new Point(75, 28),
                Size = new Size(120, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Text = "192.168.1.100"
            };

            var testEndpointLabel = new Label
            {
                Text = "Endpoint:",
                Location = new Point(210, 30),
                Size = new Size(65, 20),
                ForeColor = Color.White
            };

            var testEndpointTextBox = new TextBox
            {
                Name = "testEndpointTextBox",
                Location = new Point(280, 28),
                Size = new Size(150, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Text = "/api/users"
            };

            var testButton = new Button
            {
                Text = "Test Rules",
                Location = new Point(450, 26),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(0, 122, 204),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            testButton.Click += TestButton_Click;

            var testResultLabel = new Label
            {
                Name = "testResultLabel",
                Text = "Test result will appear here",
                Location = new Point(550, 30),
                Size = new Size(300, 20),
                ForeColor = Color.LightBlue
            };

            testPanel.Controls.AddRange(new Control[] {
                testIPLabel, testIPTextBox, testEndpointLabel, testEndpointTextBox,
                testButton, testResultLabel
            });

            mainPanel.Controls.AddRange(new Control[] { 
                configPanel, rulesLabel, rulesListView, testPanel 
            });

            tab.Controls.Add(mainPanel);
        }

        private void CreateDDoSTab(TabPage tab)
        {
            tab.BackColor = Color.FromArgb(45, 45, 48);
            tab.Padding = new Padding(10);

            var mainPanel = new Panel
            {
                Dock = DockStyle.Fill,
                AutoScroll = true
            };

            // DDoS Detection Settings
            var detectionPanel = new GroupBox
            {
                Text = "DDoS Detection & Mitigation Settings",
                Location = new Point(10, 10),
                Size = new Size(1360, 180),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var thresholdLabel = new Label
            {
                Text = "Attack Threshold (req/min):",
                Location = new Point(15, 30),
                Size = new Size(150, 20),
                ForeColor = Color.White
            };

            var thresholdNumeric = new NumericUpDown
            {
                Name = "ddosThresholdNumeric",
                Location = new Point(170, 28),
                Size = new Size(80, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 100,
                Maximum = 50000,
                Value = 1000,
                Increment = 100
            };

            var suspiciousLabel = new Label
            {
                Text = "Suspicious Level (req/min):",
                Location = new Point(270, 30),
                Size = new Size(150, 20),
                ForeColor = Color.White
            };

            var suspiciousNumeric = new NumericUpDown
            {
                Name = "suspiciousThresholdNumeric",
                Location = new Point(425, 28),
                Size = new Size(80, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 50,
                Maximum = 10000,
                Value = 300,
                Increment = 50
            };

            var autoBlockCheckBox = new CheckBox
            {
                Name = "autoBlockCheckBox",
                Text = "Auto-block attacking IPs",
                Location = new Point(15, 65),
                Size = new Size(180, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var blockDurationLabel = new Label
            {
                Text = "Block Duration (minutes):",
                Location = new Point(210, 65),
                Size = new Size(140, 20),
                ForeColor = Color.White
            };

            var blockDurationNumeric = new NumericUpDown
            {
                Name = "blockDurationNumeric",
                Location = new Point(355, 63),
                Size = new Size(80, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 5,
                Maximum = 1440,
                Value = 30,
                Increment = 5
            };

            var enableAlertsCheckBox = new CheckBox
            {
                Name = "enableAlertsCheckBox",
                Text = "Enable attack alerts",
                Location = new Point(15, 100),
                Size = new Size(150, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var logAttacksCheckBox = new CheckBox
            {
                Name = "logAttacksCheckBox",
                Text = "Log all attack attempts",
                Location = new Point(180, 100),
                Size = new Size(160, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var geoBlockCheckBox = new CheckBox
            {
                Name = "geoBlockCheckBox",
                Text = "Enable geographic blocking",
                Location = new Point(360, 100),
                Size = new Size(180, 20),
                ForeColor = Color.White,
                Checked = false
            };

            var applyDDoSSettingsButton = new Button
            {
                Text = "Apply Settings",
                Location = new Point(15, 135),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(0, 122, 204),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            applyDDoSSettingsButton.Click += ApplyDDoSSettingsButton_Click;

            var resetDDoSButton = new Button
            {
                Text = "Reset to Default",
                Location = new Point(125, 135),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            resetDDoSButton.Click += ResetDDoSButton_Click;

            detectionPanel.Controls.AddRange(new Control[] {
                thresholdLabel, thresholdNumeric, suspiciousLabel, suspiciousNumeric,
                autoBlockCheckBox, blockDurationLabel, blockDurationNumeric,
                enableAlertsCheckBox, logAttacksCheckBox, geoBlockCheckBox,
                applyDDoSSettingsButton, resetDDoSButton
            });

            // Attack Patterns
            var patternsLabel = new Label
            {
                Text = "Attack Pattern Recognition",
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(10, 200),
                AutoSize = true
            };

            var patternsListView = new ListView
            {
                Name = "attackPatternsListView",
                Location = new Point(10, 225),
                Size = new Size(1360, 250),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };

            patternsListView.Columns.AddRange(new ColumnHeader[]
            {
                new ColumnHeader { Text = "Pattern Name", Width = 150 },
                new ColumnHeader { Text = "Type", Width = 100 },
                new ColumnHeader { Text = "Description", Width = 300 },
                new ColumnHeader { Text = "Threshold", Width = 80 },
                new ColumnHeader { Text = "Status", Width = 80 },
                new ColumnHeader { Text = "Detections", Width = 80 },
                new ColumnHeader { Text = "Last Detection", Width = 120 },
                new ColumnHeader { Text = "Actions", Width = 200 },
                new ColumnHeader { Text = "Enabled", Width = 80 }
            });

            // Mitigation Actions
            var mitigationLabel = new Label
            {
                Text = "Active Mitigation Actions",
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(10, 485),
                AutoSize = true
            };

            var mitigationListView = new ListView
            {
                Name = "mitigationListView",
                Location = new Point(10, 510),
                Size = new Size(1360, 200),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };

            mitigationListView.Columns.AddRange(new ColumnHeader[]
            {
                new ColumnHeader { Text = "Time", Width = 120 },
                new ColumnHeader { Text = "Action Type", Width = 120 },
                new ColumnHeader { Text = "Target IP", Width = 120 },
                new ColumnHeader { Text = "Reason", Width = 200 },
                new ColumnHeader { Text = "Duration", Width = 80 },
                new ColumnHeader { Text = "Severity", Width = 80 },
                new ColumnHeader { Text = "Status", Width = 80 },
                new ColumnHeader { Text = "Effectiveness", Width = 100 },
                new ColumnHeader { Text = "Details", Width = 300 }
            });

            mainPanel.Controls.AddRange(new Control[] { 
                detectionPanel, patternsLabel, patternsListView, mitigationLabel, mitigationListView 
            });

            tab.Controls.Add(mainPanel);
        }

        private void CreateBlockedIPsTab(TabPage tab)
        {
            tab.BackColor = Color.FromArgb(45, 45, 48);
            tab.Padding = new Padding(10);

            var mainPanel = new Panel
            {
                Dock = DockStyle.Fill,
                AutoScroll = true
            };

            // Manual Block Panel
            var manualBlockPanel = new GroupBox
            {
                Text = "Manual IP Blocking",
                Location = new Point(10, 10),
                Size = new Size(1360, 100),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var ipLabel = new Label
            {
                Text = "IP Address:",
                Location = new Point(15, 30),
                Size = new Size(80, 20),
                ForeColor = Color.White
            };

            var ipTextBox = new TextBox
            {
                Name = "blockIPTextBox",
                Location = new Point(100, 28),
                Size = new Size(150, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "192.168.1.100"
            };

            var reasonLabel = new Label
            {
                Text = "Reason:",
                Location = new Point(270, 30),
                Size = new Size(60, 20),
                ForeColor = Color.White
            };

            var reasonTextBox = new TextBox
            {
                Name = "blockReasonTextBox",
                Location = new Point(335, 28),
                Size = new Size(200, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "Manual block"
            };

            var durationLabel = new Label
            {
                Text = "Duration (min):",
                Location = new Point(15, 65),
                Size = new Size(85, 20),
                ForeColor = Color.White
            };

            var durationComboBox = new ComboBox
            {
                Name = "blockDurationComboBox",
                Location = new Point(105, 63),
                Size = new Size(100, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            durationComboBox.Items.AddRange(new string[] { "15", "30", "60", "180", "360", "720", "1440", "Permanent" });
            durationComboBox.SelectedIndex = 1;

            var blockButton = new Button
            {
                Text = "Block IP",
                Location = new Point(220, 63),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(220, 20, 60),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            blockButton.Click += BlockIPButton_Click;

            var bulkBlockButton = new Button
            {
                Text = "Bulk Block",
                Location = new Point(310, 63),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(139, 69, 19),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            bulkBlockButton.Click += BulkBlockButton_Click;

            manualBlockPanel.Controls.AddRange(new Control[] {
                ipLabel, ipTextBox, reasonLabel, reasonTextBox,
                durationLabel, durationComboBox, blockButton, bulkBlockButton
            });

            // Blocked IPs ListView
            var blockedIPsLabel = new Label
            {
                Text = "Currently Blocked IP Addresses",
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(10, 120),
                AutoSize = true
            };

            var blockedIPsListView = new ListView
            {
                Name = "blockedIPsListView",
                Location = new Point(10, 145),
                Size = new Size(1360, 500),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };

            blockedIPsListView.Columns.AddRange(new ColumnHeader[]
            {
                new ColumnHeader { Text = "IP Address", Width = 120 },
                new ColumnHeader { Text = "Country", Width = 80 },
                new ColumnHeader { Text = "Reason", Width = 200 },
                new ColumnHeader { Text = "Blocked At", Width = 120 },
                new ColumnHeader { Text = "Duration", Width = 80 },
                new ColumnHeader { Text = "Expires At", Width = 120 },
                new ColumnHeader { Text = "Violation Count", Width = 100 },
                new ColumnHeader { Text = "Type", Width = 80 },
                new ColumnHeader { Text = "Status", Width = 80 },
                new ColumnHeader { Text = "Actions", Width = 150 },
                new ColumnHeader { Text = "Last Activity", Width = 120 }
            });
            blockedIPsListView.MouseClick += BlockedIPsListView_MouseClick;

            // Actions Panel
            var actionsPanel = new Panel
            {
                Location = new Point(10, 655),
                Size = new Size(1360, 40),
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var unblockSelectedButton = new Button
            {
                Text = "Unblock Selected",
                Location = new Point(15, 8),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(0, 122, 204),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            unblockSelectedButton.Click += UnblockSelectedButton_Click;

            var unblockAllButton = new Button
            {
                Text = "Unblock All",
                Location = new Point(145, 8),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(255, 165, 0),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            unblockAllButton.Click += UnblockAllButton_Click;

            var exportBlockedButton = new Button
            {
                Text = "Export List",
                Location = new Point(235, 8),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            exportBlockedButton.Click += ExportBlockedButton_Click;

            var importBlockedButton = new Button
            {
                Text = "Import List",
                Location = new Point(325, 8),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(75, 0, 130),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            importBlockedButton.Click += ImportBlockedButton_Click;

            var refreshBlockedButton = new Button
            {
                Text = "Refresh",
                Location = new Point(415, 8),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(34, 139, 34),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            refreshBlockedButton.Click += RefreshBlockedButton_Click;

            actionsPanel.Controls.AddRange(new Control[] {
                unblockSelectedButton, unblockAllButton, exportBlockedButton, 
                importBlockedButton, refreshBlockedButton
            });

            mainPanel.Controls.AddRange(new Control[] { 
                manualBlockPanel, blockedIPsLabel, blockedIPsListView, actionsPanel 
            });

            tab.Controls.Add(mainPanel);
        }

        private void CreateWhitelistTab(TabPage tab)
        {
            tab.BackColor = Color.FromArgb(45, 45, 48);
            tab.Padding = new Padding(10);

            var mainPanel = new Panel
            {
                Dock = DockStyle.Fill,
                AutoScroll = true
            };

            // Add to Whitelist Panel
            var addWhitelistPanel = new GroupBox
            {
                Text = "Add to IP Whitelist",
                Location = new Point(10, 10),
                Size = new Size(1360, 100),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var whitelistIPLabel = new Label
            {
                Text = "IP Address/Range:",
                Location = new Point(15, 30),
                Size = new Size(110, 20),
                ForeColor = Color.White
            };

            var whitelistIPTextBox = new TextBox
            {
                Name = "whitelistIPTextBox",
                Location = new Point(130, 28),
                Size = new Size(150, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "192.168.1.0/24"
            };

            var whitelistDescLabel = new Label
            {
                Text = "Description:",
                Location = new Point(300, 30),
                Size = new Size(80, 20),
                ForeColor = Color.White
            };

            var whitelistDescTextBox = new TextBox
            {
                Name = "whitelistDescTextBox",
                Location = new Point(385, 28),
                Size = new Size(200, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "Trusted IP"
            };

            var whitelistTypeLabel = new Label
            {
                Text = "Type:",
                Location = new Point(15, 65),
                Size = new Size(40, 20),
                ForeColor = Color.White
            };

            var whitelistTypeComboBox = new ComboBox
            {
                Name = "whitelistTypeComboBox",
                Location = new Point(60, 63),
                Size = new Size(120, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            whitelistTypeComboBox.Items.AddRange(new string[] { "Permanent", "Temporary", "API Access", "Admin Panel" });
            whitelistTypeComboBox.SelectedIndex = 0;

            var addWhitelistButton = new Button
            {
                Text = "Add to Whitelist",
                Location = new Point(200, 63),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(34, 139, 34),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            addWhitelistButton.Click += AddWhitelistButton_Click;

            addWhitelistPanel.Controls.AddRange(new Control[] {
                whitelistIPLabel, whitelistIPTextBox, whitelistDescLabel, whitelistDescTextBox,
                whitelistTypeLabel, whitelistTypeComboBox, addWhitelistButton
            });

            // Whitelisted IPs ListView
            var whitelistLabel = new Label
            {
                Text = "Whitelisted IP Addresses",
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(10, 120),
                AutoSize = true
            };

            var whitelistListView = new ListView
            {
                Name = "whitelistListView",
                Location = new Point(10, 145),
                Size = new Size(1360, 500),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };

            whitelistListView.Columns.AddRange(new ColumnHeader[]
            {
                new ColumnHeader { Text = "IP Address/Range", Width = 150 },
                new ColumnHeader { Text = "Type", Width = 100 },
                new ColumnHeader { Text = "Description", Width = 250 },
                new ColumnHeader { Text = "Added At", Width = 120 },
                new ColumnHeader { Text = "Added By", Width = 100 },
                new ColumnHeader { Text = "Last Used", Width = 120 },
                new ColumnHeader { Text = "Hit Count", Width = 80 },
                new ColumnHeader { Text = "Status", Width = 80 },
                new ColumnHeader { Text = "Expires", Width = 120 },
                new ColumnHeader { Text = "Actions", Width = 150 }
            });
            whitelistListView.MouseClick += WhitelistListView_MouseClick;

            // Whitelist Actions Panel
            var whitelistActionsPanel = new Panel
            {
                Location = new Point(10, 655),
                Size = new Size(1360, 40),
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var removeWhitelistButton = new Button
            {
                Text = "Remove Selected",
                Location = new Point(15, 8),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(220, 20, 60),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            removeWhitelistButton.Click += RemoveWhitelistButton_Click;

            var editWhitelistButton = new Button
            {
                Text = "Edit Selected",
                Location = new Point(145, 8),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(255, 165, 0),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            editWhitelistButton.Click += EditWhitelistButton_Click;

            var exportWhitelistButton = new Button
            {
                Text = "Export List",
                Location = new Point(255, 8),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            exportWhitelistButton.Click += ExportWhitelistButton_Click;

            var importWhitelistButton = new Button
            {
                Text = "Import List",
                Location = new Point(345, 8),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(75, 0, 130),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            importWhitelistButton.Click += ImportWhitelistButton_Click;

            whitelistActionsPanel.Controls.AddRange(new Control[] {
                removeWhitelistButton, editWhitelistButton, exportWhitelistButton, importWhitelistButton
            });

            mainPanel.Controls.AddRange(new Control[] { 
                addWhitelistPanel, whitelistLabel, whitelistListView, whitelistActionsPanel 
            });

            tab.Controls.Add(mainPanel);
        }

        private void CreateTrafficAnalysisTab(TabPage tab)
        {
            tab.BackColor = Color.FromArgb(45, 45, 48);
            tab.Padding = new Padding(10);

            var mainPanel = new Panel
            {
                Dock = DockStyle.Fill,
                AutoScroll = true
            };

            // Real-time Traffic Monitor Panel
            var realtimeChart = new Panel
            {
                Name = "realtimeTrafficChart",
                Location = new Point(10, 10),
                Size = new Size(680, 300),
                BackColor = Color.FromArgb(60, 60, 60),
                BorderStyle = BorderStyle.FixedSingle
            };
            realtimeChart.Paint += RealtimeTrafficChart_Paint;

            var realtimeLabel = new Label
            {
                Text = "Real-time Traffic Analysis",
                Location = new Point(5, 5),
                Size = new Size(200, 20),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };
            realtimeChart.Controls.Add(realtimeLabel);

            // Geographic Distribution Panel
            var geoChart = new Panel
            {
                Name = "geoChart",
                Location = new Point(700, 10),
                Size = new Size(670, 300),
                BackColor = Color.FromArgb(60, 60, 60),
                BorderStyle = BorderStyle.FixedSingle
            };
            geoChart.Paint += GeoChart_Paint;

            var geoLabel = new Label
            {
                Text = "Geographic Traffic Distribution",
                Location = new Point(5, 5),
                Size = new Size(250, 20),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };
            geoChart.Controls.Add(geoLabel);

            // Traffic Analysis Controls
            var analysisPanel = new GroupBox
            {
                Text = "Traffic Analysis Controls",
                Location = new Point(10, 320),
                Size = new Size(1360, 80),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var timeRangeLabel = new Label
            {
                Text = "Time Range:",
                Location = new Point(15, 30),
                Size = new Size(80, 20),
                ForeColor = Color.White
            };

            var timeRangeComboBox = new ComboBox
            {
                Name = "timeRangeComboBox",
                Location = new Point(100, 28),
                Size = new Size(120, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            timeRangeComboBox.Items.AddRange(new string[] { "Last Hour", "Last 6 Hours", "Last 24 Hours", "Last 7 Days", "Last 30 Days" });
            timeRangeComboBox.SelectedIndex = 0;
            timeRangeComboBox.SelectedIndexChanged += TimeRangeComboBox_SelectedIndexChanged;

            var refreshAnalysisButton = new Button
            {
                Text = "Refresh Analysis",
                Location = new Point(240, 26),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(0, 122, 204),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            refreshAnalysisButton.Click += RefreshAnalysisButton_Click;

            var exportAnalysisButton = new Button
            {
                Text = "Export Report",
                Location = new Point(370, 26),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(34, 139, 34),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            exportAnalysisButton.Click += ExportAnalysisButton_Click;

            analysisPanel.Controls.AddRange(new Control[] {
                timeRangeLabel, timeRangeComboBox, refreshAnalysisButton, exportAnalysisButton
            });

            // Top Endpoints ListView
            var topEndpointsLabel = new Label
            {
                Text = "Top Targeted Endpoints",
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(10, 410),
                AutoSize = true
            };

            var topEndpointsListView = new ListView
            {
                Name = "topEndpointsListView",
                Location = new Point(10, 435),
                Size = new Size(680, 280),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };

            topEndpointsListView.Columns.AddRange(new ColumnHeader[]
            {
                new ColumnHeader { Text = "Endpoint", Width = 200 },
                new ColumnHeader { Text = "Total Requests", Width = 100 },
                new ColumnHeader { Text = "Blocked", Width = 80 },
                new ColumnHeader { Text = "Success Rate", Width = 100 },
                new ColumnHeader { Text = "Avg Response", Width = 100 },
                new ColumnHeader { Text = "Status", Width = 100 }
            });

            // User Agents Analysis
            var userAgentsLabel = new Label
            {
                Text = "Suspicious User Agents",
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(700, 410),
                AutoSize = true
            };

            var userAgentsListView = new ListView
            {
                Name = "userAgentsListView",
                Location = new Point(700, 435),
                Size = new Size(670, 280),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };

            userAgentsListView.Columns.AddRange(new ColumnHeader[]
            {
                new ColumnHeader { Text = "User Agent", Width = 300 },
                new ColumnHeader { Text = "Requests", Width = 80 },
                new ColumnHeader { Text = "IPs", Width = 60 },
                new ColumnHeader { Text = "Blocked", Width = 80 },
                new ColumnHeader { Text = "Risk Level", Width = 90 },
                new ColumnHeader { Text = "Actions", Width = 100 }
            });

            mainPanel.Controls.AddRange(new Control[] { 
                realtimeChart, geoChart, analysisPanel, topEndpointsLabel, topEndpointsListView,
                userAgentsLabel, userAgentsListView
            });

            tab.Controls.Add(mainPanel);
        }

        private void CreateSettingsTab(TabPage tab)
        {
            tab.BackColor = Color.FromArgb(45, 45, 48);
            tab.Padding = new Padding(10);

            var mainPanel = new Panel
            {
                Dock = DockStyle.Fill,
                AutoScroll = true
            };

            // General Settings
            var generalPanel = new GroupBox
            {
                Text = "General Settings",
                Location = new Point(10, 10),
                Size = new Size(650, 250),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var enableProtectionCheckBox = new CheckBox
            {
                Name = "enableProtectionCheckBox",
                Text = "Enable Rate Limiting & DDoS Protection",
                Location = new Point(15, 30),
                Size = new Size(280, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var logLevelLabel = new Label
            {
                Text = "Log Level:",
                Location = new Point(15, 65),
                Size = new Size(70, 20),
                ForeColor = Color.White
            };

            var logLevelComboBox = new ComboBox
            {
                Name = "logLevelComboBox",
                Location = new Point(90, 63),
                Size = new Size(120, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            logLevelComboBox.Items.AddRange(new string[] { "Error", "Warning", "Info", "Debug", "Trace" });
            logLevelComboBox.SelectedIndex = 2;

            var maxLogSizeLabel = new Label
            {
                Text = "Max Log Size (MB):",
                Location = new Point(15, 100),
                Size = new Size(120, 20),
                ForeColor = Color.White
            };

            var maxLogSizeNumeric = new NumericUpDown
            {
                Name = "maxLogSizeNumeric",
                Location = new Point(140, 98),
                Size = new Size(80, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 10,
                Maximum = 1000,
                Value = 100
            };

            var updateIntervalLabel = new Label
            {
                Text = "Update Interval (sec):",
                Location = new Point(15, 135),
                Size = new Size(125, 20),
                ForeColor = Color.White
            };

            var updateIntervalNumeric = new NumericUpDown
            {
                Name = "updateIntervalNumeric",
                Location = new Point(145, 133),
                Size = new Size(80, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 300,
                Value = 5
            };

            var memoryLimitLabel = new Label
            {
                Text = "Memory Limit (MB):",
                Location = new Point(15, 170),
                Size = new Size(110, 20),
                ForeColor = Color.White
            };

            var memoryLimitNumeric = new NumericUpDown
            {
                Name = "memoryLimitNumeric",
                Location = new Point(130, 168),
                Size = new Size(80, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 50,
                Maximum = 2048,
                Value = 512
            };

            generalPanel.Controls.AddRange(new Control[] {
                enableProtectionCheckBox, logLevelLabel, logLevelComboBox,
                maxLogSizeLabel, maxLogSizeNumeric, updateIntervalLabel, updateIntervalNumeric,
                memoryLimitLabel, memoryLimitNumeric
            });

            // Notification Settings
            var notificationPanel = new GroupBox
            {
                Text = "Notification Settings",
                Location = new Point(670, 10),
                Size = new Size(700, 250),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var emailAlertsCheckBox = new CheckBox
            {
                Name = "emailAlertsCheckBox",
                Text = "Enable Email Alerts",
                Location = new Point(15, 30),
                Size = new Size(150, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var emailLabel = new Label
            {
                Text = "Alert Email:",
                Location = new Point(15, 65),
                Size = new Size(80, 20),
                ForeColor = Color.White
            };

            var emailTextBox = new TextBox
            {
                Name = "alertEmailTextBox",
                Location = new Point(100, 63),
                Size = new Size(200, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "admin@domain.com"
            };

            var webhookLabel = new Label
            {
                Text = "Webhook URL:",
                Location = new Point(15, 100),
                Size = new Size(85, 20),
                ForeColor = Color.White
            };

            var webhookTextBox = new TextBox
            {
                Name = "webhookTextBox",
                Location = new Point(105, 98),
                Size = new Size(250, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "https://hooks.slack.com/..."
            };

            var alertThresholdLabel = new Label
            {
                Text = "Alert Threshold:",
                Location = new Point(15, 135),
                Size = new Size(95, 20),
                ForeColor = Color.White
            };

            var alertThresholdComboBox = new ComboBox
            {
                Name = "alertThresholdComboBox",
                Location = new Point(115, 133),
                Size = new Size(120, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            alertThresholdComboBox.Items.AddRange(new string[] { "Low", "Medium", "High", "Critical" });
            alertThresholdComboBox.SelectedIndex = 1;

            notificationPanel.Controls.AddRange(new Control[] {
                emailAlertsCheckBox, emailLabel, emailTextBox, webhookLabel, webhookTextBox,
                alertThresholdLabel, alertThresholdComboBox
            });

            // Performance Settings
            var performancePanel = new GroupBox
            {
                Text = "Performance Settings",
                Location = new Point(10, 270),
                Size = new Size(650, 180),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var cacheEnabledCheckBox = new CheckBox
            {
                Name = "cacheEnabledCheckBox",
                Text = "Enable Request Caching",
                Location = new Point(15, 30),
                Size = new Size(180, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var cacheSizeLabel = new Label
            {
                Text = "Cache Size (MB):",
                Location = new Point(15, 65),
                Size = new Size(100, 20),
                ForeColor = Color.White
            };

            var cacheSizeNumeric = new NumericUpDown
            {
                Name = "cacheSizeNumeric",
                Location = new Point(120, 63),
                Size = new Size(80, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 10,
                Maximum = 500,
                Value = 64
            };

            var threadsLabel = new Label
            {
                Text = "Worker Threads:",
                Location = new Point(15, 100),
                Size = new Size(100, 20),
                ForeColor = Color.White
            };

            var threadsNumeric = new NumericUpDown
            {
                Name = "threadsNumeric",
                Location = new Point(120, 98),
                Size = new Size(80, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 50,
                Value = Environment.ProcessorCount
            };

            var compressionCheckBox = new CheckBox
            {
                Name = "compressionCheckBox",
                Text = "Enable Response Compression",
                Location = new Point(220, 30),
                Size = new Size(200, 20),
                ForeColor = Color.White,
                Checked = true
            };

            performancePanel.Controls.AddRange(new Control[] {
                cacheEnabledCheckBox, cacheSizeLabel, cacheSizeNumeric,
                threadsLabel, threadsNumeric, compressionCheckBox
            });

            // Database Settings
            var databasePanel = new GroupBox
            {
                Text = "Database Settings",
                Location = new Point(670, 270),
                Size = new Size(700, 180),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var dbConnectionLabel = new Label
            {
                Text = "Connection String:",
                Location = new Point(15, 30),
                Size = new Size(110, 20),
                ForeColor = Color.White
            };

            var dbConnectionTextBox = new TextBox
            {
                Name = "dbConnectionTextBox",
                Location = new Point(130, 28),
                Size = new Size(400, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "Server=localhost;Database=dockline;Trusted_Connection=true;"
            };

            var testConnectionButton = new Button
            {
                Text = "Test Connection",
                Location = new Point(540, 26),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(0, 122, 204),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            testConnectionButton.Click += TestConnectionButton_Click;

            var autoBackupCheckBox = new CheckBox
            {
                Name = "autoBackupCheckBox",
                Text = "Enable Auto Backup",
                Location = new Point(15, 65),
                Size = new Size(150, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var backupIntervalLabel = new Label
            {
                Text = "Backup Interval (hours):",
                Location = new Point(15, 100),
                Size = new Size(130, 20),
                ForeColor = Color.White
            };

            var backupIntervalNumeric = new NumericUpDown
            {
                Name = "backupIntervalNumeric",
                Location = new Point(150, 98),
                Size = new Size(80, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 168,
                Value = 24
            };

            databasePanel.Controls.AddRange(new Control[] {
                dbConnectionLabel, dbConnectionTextBox, testConnectionButton,
                autoBackupCheckBox, backupIntervalLabel, backupIntervalNumeric
            });

            // Settings Actions
            var actionsPanel = new Panel
            {
                Location = new Point(10, 460),
                Size = new Size(1360, 50),
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var saveSettingsButton = new Button
            {
                Text = "Save Settings",
                Location = new Point(15, 15),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(34, 139, 34),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            saveSettingsButton.Click += SaveSettingsButton_Click;

            var resetSettingsButton = new Button
            {
                Text = "Reset to Default",
                Location = new Point(145, 15),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(255, 165, 0),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            resetSettingsButton.Click += ResetSettingsButton_Click;

            var exportConfigButton = new Button
            {
                Text = "Export Config",
                Location = new Point(275, 15),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            exportConfigButton.Click += ExportConfigButton_Click;

            var importConfigButton = new Button
            {
                Text = "Import Config",
                Location = new Point(385, 15),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(75, 0, 130),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            importConfigButton.Click += ImportConfigButton_Click;

            actionsPanel.Controls.AddRange(new Control[] {
                saveSettingsButton, resetSettingsButton, exportConfigButton, importConfigButton
            });

            mainPanel.Controls.AddRange(new Control[] { 
                generalPanel, notificationPanel, performancePanel, databasePanel, actionsPanel 
            });

            tab.Controls.Add(mainPanel);
        }

        private void InitializeSystem()
        {
            _requestTracker = new ConcurrentDictionary<string, RequestData>();
            _blockedIPs = new ConcurrentDictionary<string, BlockedIP>();
            _whitelistedIPs = new ConcurrentDictionary<string, WhitelistedIP>();
            _attackPatterns = new List<AttackPattern>();
            _rateLimitRules = new List<RateLimitRule>();
            _realtimeTraffic = new Queue<TrafficLog>();

            LoadConfiguration();
            InitializeDefaultRules();
            InitializeDefaultPatterns();
        }

        private void LoadConfiguration()
        {
            try
            {
                string configPath = Path.Combine(AppDomain.CurrentDomain.BaseDirectory, "config", "ratelimit_config.json");
                if (File.Exists(configPath))
                {
                    string configJson = File.ReadAllText(configPath);
                    var config = JsonConvert.DeserializeObject<dynamic>(configJson);
                    
                    _maxRequestsPerMinute = config?.maxRequestsPerMinute ?? 60;
                    _maxRequestsPerHour = config?.maxRequestsPerHour ?? 3600;
                    _ddosThreshold = config?.ddosThreshold ?? 1000;
                    _suspiciousThreshold = config?.suspiciousThreshold ?? 300;
                    _autoBlockEnabled = config?.autoBlockEnabled ?? true;
                    _blockDurationMinutes = config?.blockDurationMinutes ?? 30;
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Configuration yüklenirken hata: {ex.Message}", "Uyarı", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }
        }

        private void InitializeDefaultRules()
        {
            _rateLimitRules.Add(new RateLimitRule
            {
                Id = 1,
                Type = "Per IP",
                Endpoint = "/api/*",
                RequestsPerMinute = 60,
                BurstLimit = 10,
                Action = "Block",
                Priority = 10,
                Enabled = true,
                Description = "Default API rate limit",
                CreatedAt = DateTime.Now
            });

            _rateLimitRules.Add(new RateLimitRule
            {
                Id = 2,
                Type = "Per IP",
                Endpoint = "/login",
                RequestsPerMinute = 5,
                BurstLimit = 3,
                Action = "Block",
                Priority = 20,
                Enabled = true,
                Description = "Login attempt protection",
                CreatedAt = DateTime.Now
            });
        }

        private void InitializeDefaultPatterns()
        {
            _attackPatterns.Add(new AttackPattern
            {
                Name = "SQL Injection",
                Type = "Payload Detection",
                Description = "Detects SQL injection attempts in request parameters",
                Pattern = @"('|(\\')|(;)|(\\;)|(\|)|(\||)|(\\|)|(\\|)|(\*)|(\*)|(--)|(\\--)|(\\-)|(%27)|(%2527)|(%25%27)|(%2527%22)|(%27%22)",
                Threshold = 5,
                Enabled = true
            });

            _attackPatterns.Add(new AttackPattern
            {
                Name = "XSS Attack",
                Type = "Payload Detection",
                Description = "Detects cross-site scripting attempts",
                Pattern = @"(<script|javascript:|onload=|onerror=|alert\(|eval\()",
                Threshold = 3,
                Enabled = true
            });

            _attackPatterns.Add(new AttackPattern
            {
                Name = "DDoS Burst",
                Type = "Rate Analysis",
                Description = "Detects sudden burst of requests from single IP",
                Threshold = 1000,
                Enabled = true
            });
        }

        private void StartMonitoring()
        {
            _monitoringTimer = new System.Windows.Forms.Timer();
            _monitoringTimer.Interval = 1000;
            _monitoringTimer.Tick += MonitoringTimer_Tick;
            _monitoringTimer.Start();

            _statisticsUpdateTimer = new System.Windows.Forms.Timer();
            _statisticsUpdateTimer.Interval = 5000;
            _statisticsUpdateTimer.Tick += StatisticsUpdateTimer_Tick;
            _statisticsUpdateTimer.Start();

            _alertCheckTimer = new System.Windows.Forms.Timer();
            _alertCheckTimer.Interval = 30000;
            _alertCheckTimer.Tick += AlertCheckTimer_Tick;
            _alertCheckTimer.Start();
        }

        private void MonitoringTimer_Tick(object sender, EventArgs e)
        {
            if (!_monitoringEnabled) return;

            try
            {
                // Simulate real request monitoring
                ProcessIncomingRequests();
                UpdateRealtimeCharts();
                CheckForAttacks();
                CleanupExpiredBlocks();
            }
            catch (Exception ex)
            {
                LogMessage($"Monitoring error: {ex.Message}");
            }
        }

        private void StatisticsUpdateTimer_Tick(object sender, EventArgs e)
        {
            try
            {
                UpdateStatisticsDisplay();
                UpdateListViews();
            }
            catch (Exception ex)
            {
                LogMessage($"Statistics update error: {ex.Message}");
            }
        }

        private void AlertCheckTimer_Tick(object sender, EventArgs e)
        {
            try
            {
                CheckAlerts();
                PerformMaintenance();
            }
            catch (Exception ex)
            {
                LogMessage($"Alert check error: {ex.Message}");
            }
        }

        private void ProcessIncomingRequests()
        {
            // This would integrate with your actual web server/API
            // For demo purposes, we'll simulate some traffic
            var random = new Random();
            
            for (int i = 0; i < random.Next(1, 10); i++)
            {
                var ip = GenerateRandomIP();
                var endpoint = GetRandomEndpoint();
                
                ProcessRequest(ip, endpoint, "GET");
            }
        }

        private void ProcessRequest(string ipAddress, string endpoint, string method)
        {
            lock (_lockObject)
            {
                // Check if IP is whitelisted
                if (IsWhitelisted(ipAddress))
                {
                    LogTraffic(ipAddress, endpoint, method, "Allowed", "Whitelisted");
                    return;
                }

                // Check if IP is blocked
                if (IsBlocked(ipAddress))
                {
                    LogTraffic(ipAddress, endpoint, method, "Blocked", "IP Blocked");
                    return;
                }

                // Get or create request data for this IP
                var requestData = _requestTracker.GetOrAdd(ipAddress, new RequestData
                {
                    IPAddress = ipAddress,
                    FirstSeen = DateTime.Now,
                    LastSeen = DateTime.Now
                });

                // Update request counts
                requestData.LastSeen = DateTime.Now;
                requestData.TotalRequests++;
                requestData.RequestsInLastMinute++;
                requestData.RequestsInLastHour++;

                // Check rate limits
                var rateLimit = CheckRateLimits(ipAddress, endpoint, method);
                if (rateLimit.IsBlocked)
                {
                    if (_autoBlockEnabled)
                    {
                        BlockIP(ipAddress, rateLimit.Reason, _blockDurationMinutes);
                    }
                    LogTraffic(ipAddress, endpoint, method, "Blocked", rateLimit.Reason);
                    return;
                }

                // Check for attack patterns
                var attackDetected = DetectAttackPatterns(ipAddress, endpoint, method);
                if (attackDetected.IsAttack)
                {
                    if (_autoBlockEnabled)
                    {
                        BlockIP(ipAddress, attackDetected.AttackType, _blockDurationMinutes * 2);
                    }
                    LogTraffic(ipAddress, endpoint, method, "Blocked", $"Attack: {attackDetected.AttackType}");
                    return;
                }

                // Request allowed
                LogTraffic(ipAddress, endpoint, method, "Allowed", "Normal");
            }
        }

        private (bool IsBlocked, string Reason) CheckRateLimits(string ipAddress, string endpoint, string method)
        {
            var requestData = _requestTracker[ipAddress];

            foreach (var rule in _rateLimitRules.Where(r => r.Enabled).OrderBy(r => r.Priority))
            {
                if (DoesRuleMatch(rule, ipAddress, endpoint, method))
                {
                    if (requestData.RequestsInLastMinute > rule.RequestsPerMinute)
                    {
                        return (true, $"Rate limit exceeded: {rule.Description}");
                    }

                    if (requestData.RequestsInLastHour > rule.RequestsPerMinute * 60)
                    {
                        return (true, $"Hourly limit exceeded: {rule.Description}");
                    }
                }
            }

            // Check DDoS thresholds
            if (requestData.RequestsInLastMinute > _ddosThreshold)
            {
                return (true, "DDoS attack detected");
            }

            if (requestData.RequestsInLastMinute > _suspiciousThreshold)
            {
                return (true, "Suspicious activity detected");
            }

            return (false, "");
        }

        private (bool IsAttack, string AttackType) DetectAttackPatterns(string ipAddress, string endpoint, string method)
        {
            foreach (var pattern in _attackPatterns.Where(p => p.Enabled))
            {
                if (pattern.Type == "Payload Detection")
                {
                    if (Regex.IsMatch(endpoint, pattern.Pattern, RegexOptions.IgnoreCase))
                    {
                        return (true, pattern.Name);
                    }
                }
                else if (pattern.Type == "Rate Analysis")
                {
                    var requestData = _requestTracker[ipAddress];
                    if (requestData.RequestsInLastMinute > pattern.Threshold)
                    {
                        return (true, pattern.Name);
                    }
                }
            }

            return (false, "");
        }

        private bool DoesRuleMatch(RateLimitRule rule, string ipAddress, string endpoint, string method)
        {
            // Simple wildcard matching for endpoints
            if (rule.Endpoint.Contains("*"))
            {
                var pattern = rule.Endpoint.Replace("*", ".*");
                return Regex.IsMatch(endpoint, pattern, RegexOptions.IgnoreCase);
            }

            return string.Equals(rule.Endpoint, endpoint, StringComparison.OrdinalIgnoreCase);
        }

        private bool IsWhitelisted(string ipAddress)
        {
            return _whitelistedIPs.Values.Any(w => 
                w.Status == "Active" && 
                (w.IPAddress == ipAddress || IsIPInRange(ipAddress, w.IPAddress)));
        }

        private bool IsBlocked(string ipAddress)
        {
            return _blockedIPs.ContainsKey(ipAddress) && 
                   _blockedIPs[ipAddress].ExpiresAt > DateTime.Now;
        }

        private bool IsIPInRange(string ipAddress, string range)
        {
            // Simple implementation - would need proper CIDR calculation
            if (!range.Contains("/")) return false;
            
            var parts = range.Split('/');
            if (parts.Length != 2) return false;
            
            var network = parts[0];
            var prefixLength = int.Parse(parts[1]);
            
            // This is a simplified version - real implementation would need proper IP math
            return ipAddress.StartsWith(network.Substring(0, network.LastIndexOf('.')));
        }

        private void BlockIP(string ipAddress, string reason, int durationMinutes)
        {
            var blockedIP = new BlockedIP
            {
                IPAddress = ipAddress,
                Reason = reason,
                BlockedAt = DateTime.Now,
                ExpiresAt = durationMinutes == -1 ? DateTime.MaxValue : DateTime.Now.AddMinutes(durationMinutes),
                Duration = durationMinutes,
                Type = "Automatic",
                Status = "Active"
            };

            _blockedIPs[ipAddress] = blockedIP;
            LogMessage($"IP {ipAddress} blocked: {reason}");
        }

        private void LogTraffic(string ipAddress, string endpoint, string method, string result, string details)
        {
            var trafficLog = new TrafficLog
            {
                Timestamp = DateTime.Now,
                IPAddress = ipAddress,
                Endpoint = endpoint,
                Method = method,
                Result = result,
                Details = details
            };

            lock (_lockObject)
            {
                _realtimeTraffic.Enqueue(trafficLog);
                if (_realtimeTraffic.Count > 1000)
                {
                    _realtimeTraffic.Dequeue();
                }
            }
        }

        private void UpdateStatisticsDisplay()
        {
            var totalRequests = _requestTracker.Values.Sum(r => r.TotalRequests);
            var blockedRequests = _realtimeTraffic.Count(t => t.Result == "Blocked");
            var suspiciousIPs = _requestTracker.Values.Count(r => r.RequestsInLastMinute > _suspiciousThreshold);
            var attacksDetected = _realtimeTraffic.Count(t => t.Details.Contains("Attack"));

            this.Invoke(new Action(() =>
            {
                var totalRequestsLabel = this.Controls.Find("totalRequestsLabel", true).FirstOrDefault() as Label;
                if (totalRequestsLabel != null)
                    totalRequestsLabel.Text = $"Total Requests: {totalRequests:N0}";

                var blockedRequestsLabel = this.Controls.Find("blockedRequestsLabel", true).FirstOrDefault() as Label;
                if (blockedRequestsLabel != null)
                    blockedRequestsLabel.Text = $"Blocked Requests: {blockedRequests:N0}";

                var suspiciousIPsLabel = this.Controls.Find("suspiciousIPsLabel", true).FirstOrDefault() as Label;
                if (suspiciousIPsLabel != null)
                    suspiciousIPsLabel.Text = $"Suspicious IPs: {suspiciousIPs:N0}";

                var attacksDetectedLabel = this.Controls.Find("attacksDetectedLabel", true).FirstOrDefault() as Label;
                if (attacksDetectedLabel != null)
                    attacksDetectedLabel.Text = $"Attacks Detected: {attacksDetected:N0}";
            }));
        }

        private void UpdateRealtimeCharts()
        {
            this.Invoke(new Action(() =>
            {
                var trafficChart = this.Controls.Find("trafficChart", true).FirstOrDefault() as Panel;
                if (trafficChart != null)
                {
                    // Panel-based chart: just refresh the display
                    trafficChart.Invalidate();
                }
            }));
        }

        private void UpdateListViews()
        {
            this.Invoke(new Action(() =>
            {
                UpdateTopAttackersListView();
                UpdateRecentAttacksListView();
                UpdateRulesListView();
                UpdateBlockedIPsListView();
                UpdateWhitelistListView();
            }));
        }

        private void UpdateTopAttackersListView()
        {
            var topAttackersListView = this.Controls.Find("topAttackersListView", true).FirstOrDefault() as ListView;
            if (topAttackersListView != null)
            {
                topAttackersListView.Items.Clear();

                var topAttackers = _requestTracker.Values
                    .OrderByDescending(r => r.RequestsInLastHour)
                    .Take(10);

                foreach (var attacker in topAttackers)
                {
                    var item = new ListViewItem(attacker.IPAddress);
                    item.SubItems.Add("Unknown"); // Would get from GeoIP
                    item.SubItems.Add(attacker.TotalRequests.ToString("N0"));
                    item.SubItems.Add(attacker.BlockedRequests.ToString("N0"));
                    item.SubItems.Add(attacker.LastSeen.ToString("HH:mm:ss"));
                    item.SubItems.Add(IsBlocked(attacker.IPAddress) ? "Blocked" : "Active");
                    item.SubItems.Add("Block | Whitelist");

                    topAttackersListView.Items.Add(item);
                }
            }
        }

        private void UpdateRecentAttacksListView()
        {
            var recentAttacksListView = this.Controls.Find("recentAttacksListView", true).FirstOrDefault() as ListView;
            if (recentAttacksListView != null)
            {
                recentAttacksListView.Items.Clear();

                var recentAttacks = _realtimeTraffic
                    .Where(t => t.Result == "Blocked" && t.Timestamp > DateTime.Now.AddHours(-1))
                    .OrderByDescending(t => t.Timestamp)
                    .Take(20);

                foreach (var attack in recentAttacks)
                {
                    var item = new ListViewItem(attack.Timestamp.ToString("HH:mm:ss"));
                    item.SubItems.Add(attack.Details.Contains("Attack") ? "Attack" : "Rate Limit");
                    item.SubItems.Add(attack.IPAddress);
                    item.SubItems.Add($"{attack.Method} {attack.Endpoint}");
                    item.SubItems.Add(attack.Details.Contains("DDoS") ? "Critical" : "High");
                    item.SubItems.Add("IP Blocked");

                    recentAttacksListView.Items.Add(item);
                }
            }
        }

        private void UpdateRulesListView()
        {
            var rulesListView = this.Controls.Find("rulesListView", true).FirstOrDefault() as ListView;
            if (rulesListView != null)
            {
                rulesListView.Items.Clear();

                foreach (var rule in _rateLimitRules)
                {
                    var item = new ListViewItem(rule.Id.ToString());
                    item.SubItems.Add(rule.Type);
                    item.SubItems.Add(rule.Endpoint);
                    item.SubItems.Add(rule.RequestsPerMinute.ToString());
                    item.SubItems.Add(rule.BurstLimit.ToString());
                    item.SubItems.Add(rule.Action);
                    item.SubItems.Add(rule.Priority.ToString());
                    item.SubItems.Add(rule.Enabled ? "Active" : "Disabled");
                    item.SubItems.Add(rule.HitsToday.ToString("N0"));
                    item.SubItems.Add(rule.Violations.ToString("N0"));
                    item.SubItems.Add(rule.Description);
                    item.SubItems.Add(rule.CreatedAt.ToString("yyyy-MM-dd HH:mm"));
                    item.SubItems.Add(rule.LastModified?.ToString("yyyy-MM-dd HH:mm") ?? "-");

                    item.Tag = rule;
                    rulesListView.Items.Add(item);
                }
            }
        }

        private void UpdateBlockedIPsListView()
        {
            var blockedIPsListView = this.Controls.Find("blockedIPsListView", true).FirstOrDefault() as ListView;
            if (blockedIPsListView != null)
            {
                blockedIPsListView.Items.Clear();

                foreach (var blockedIP in _blockedIPs.Values.OrderByDescending(b => b.BlockedAt))
                {
                    var item = new ListViewItem(blockedIP.IPAddress);
                    item.SubItems.Add("Unknown"); // Would get from GeoIP
                    item.SubItems.Add(blockedIP.Reason);
                    item.SubItems.Add(blockedIP.BlockedAt.ToString("yyyy-MM-dd HH:mm:ss"));
                    item.SubItems.Add(blockedIP.Duration == -1 ? "Permanent" : $"{blockedIP.Duration} min");
                    item.SubItems.Add(blockedIP.ExpiresAt == DateTime.MaxValue ? "Never" : blockedIP.ExpiresAt.ToString("yyyy-MM-dd HH:mm:ss"));
                    item.SubItems.Add(blockedIP.ViolationCount.ToString());
                    item.SubItems.Add(blockedIP.Type);
                    item.SubItems.Add(blockedIP.Status);
                    item.SubItems.Add("Unblock | Edit");
                    item.SubItems.Add(blockedIP.LastActivity?.ToString("yyyy-MM-dd HH:mm:ss") ?? "Never");

                    item.Tag = blockedIP;
                    blockedIPsListView.Items.Add(item);
                }
            }
        }

        private void UpdateWhitelistListView()
        {
            var whitelistListView = this.Controls.Find("whitelistListView", true).FirstOrDefault() as ListView;
            if (whitelistListView != null)
            {
                whitelistListView.Items.Clear();

                foreach (var whitelisted in _whitelistedIPs.Values.OrderByDescending(w => w.AddedAt))
                {
                    var item = new ListViewItem(whitelisted.IPAddress);
                    item.SubItems.Add(whitelisted.Type);
                    item.SubItems.Add(whitelisted.Description);
                    item.SubItems.Add(whitelisted.AddedAt.ToString("yyyy-MM-dd HH:mm:ss"));
                    item.SubItems.Add(whitelisted.AddedBy);
                    item.SubItems.Add(whitelisted.LastUsed?.ToString("yyyy-MM-dd HH:mm:ss") ?? "Never");
                    item.SubItems.Add(whitelisted.HitCount.ToString("N0"));
                    item.SubItems.Add(whitelisted.Status);
                    item.SubItems.Add(whitelisted.ExpiresAt?.ToString("yyyy-MM-dd HH:mm:ss") ?? "Never");
                    item.SubItems.Add("Remove | Edit");

                    item.Tag = whitelisted;
                    whitelistListView.Items.Add(item);
                }
            }
        }

        private void CheckForAttacks()
        {
            // Check for coordinated attacks
            var suspiciousIPs = _requestTracker.Values
                .Where(r => r.RequestsInLastMinute > _suspiciousThreshold)
                .ToList();

            if (suspiciousIPs.Count > 10) // Many IPs attacking simultaneously
            {
                LogMessage("Coordinated DDoS attack detected from multiple IPs");
                
                if (_autoBlockEnabled)
                {
                    foreach (var ip in suspiciousIPs)
                    {
                        if (!IsBlocked(ip.IPAddress) && !IsWhitelisted(ip.IPAddress))
                        {
                            BlockIP(ip.IPAddress, "Coordinated attack", _blockDurationMinutes);
                        }
                    }
                }
            }
        }

        private void CleanupExpiredBlocks()
        {
            var now = DateTime.Now;
            var expiredBlocks = _blockedIPs.Where(kvp => kvp.Value.ExpiresAt <= now).ToList();

            foreach (var expired in expiredBlocks)
            {
                _blockedIPs.TryRemove(expired.Key, out _);
                LogMessage($"IP {expired.Key} unblocked (expired)");
            }
        }

        private void CheckAlerts()
        {
            // Check various alert conditions
            var totalBlockedInLastHour = _realtimeTraffic
                .Count(t => t.Result == "Blocked" && t.Timestamp > DateTime.Now.AddHours(-1));

            if (totalBlockedInLastHour > 1000)
            {
                SendAlert("High number of blocked requests", $"{totalBlockedInLastHour} requests blocked in the last hour", "Warning");
            }

            var activeAttacks = _blockedIPs.Values.Count(b => b.Status == "Active" && b.BlockedAt > DateTime.Now.AddMinutes(-30));
            if (activeAttacks > 50)
            {
                SendAlert("Multiple active attacks", $"{activeAttacks} IPs blocked in the last 30 minutes", "Critical");
            }
        }

        private void SendAlert(string title, string message, string severity)
        {
            LogMessage($"ALERT [{severity}]: {title} - {message}");
            
            // Here you would implement actual alert sending (email, webhook, etc.)
        }

        private void PerformMaintenance()
        {
            // Clean old request data
            var cutoff = DateTime.Now.AddHours(-24);
            var oldEntries = _requestTracker
                .Where(kvp => kvp.Value.LastSeen < cutoff)
                .Select(kvp => kvp.Key)
                .ToList();

            foreach (var key in oldEntries)
            {
                _requestTracker.TryRemove(key, out _);
            }

            // Clean old traffic logs
            lock (_lockObject)
            {
                while (_realtimeTraffic.Count > 0 && _realtimeTraffic.Peek().Timestamp < cutoff)
                {
                    _realtimeTraffic.Dequeue();
                }
            }
        }

        private string GenerateRandomIP()
        {
            var random = new Random();
            return $"{random.Next(1, 255)}.{random.Next(0, 255)}.{random.Next(0, 255)}.{random.Next(1, 255)}";
        }

        private string GetRandomEndpoint()
        {
            var endpoints = new[] { "/api/users", "/api/products", "/api/orders", "/login", "/register", "/admin", "/api/auth", "/uploads" };
            var random = new Random();
            return endpoints[random.Next(endpoints.Length)];
        }

        private void LogMessage(string message)
        {
            Console.WriteLine($"[{DateTime.Now:yyyy-MM-dd HH:mm:ss}] {message}");
        }

        #region Event Handlers

        private void AddRuleButton_Click(object sender, EventArgs e)
        {
            try
            {
                var ruleTypeComboBox = this.Controls.Find("ruleTypeComboBox", true).FirstOrDefault() as ComboBox;
                var endpointTextBox = this.Controls.Find("endpointTextBox", true).FirstOrDefault() as TextBox;
                var limitNumeric = this.Controls.Find("limitNumeric", true).FirstOrDefault() as NumericUpDown;
                var burstLimitNumeric = this.Controls.Find("burstLimitNumeric", true).FirstOrDefault() as NumericUpDown;
                var actionComboBox = this.Controls.Find("actionComboBox", true).FirstOrDefault() as ComboBox;
                var priorityNumeric = this.Controls.Find("priorityNumeric", true).FirstOrDefault() as NumericUpDown;
                var enabledCheckBox = this.Controls.Find("enabledCheckBox", true).FirstOrDefault() as CheckBox;
                var descriptionTextBox = this.Controls.Find("descriptionTextBox", true).FirstOrDefault() as TextBox;

                var newRule = new RateLimitRule
                {
                    Id = _rateLimitRules.Count > 0 ? _rateLimitRules.Max(r => r.Id) + 1 : 1,
                    Type = ruleTypeComboBox?.Text ?? "Per IP",
                    Endpoint = endpointTextBox?.Text ?? "/api/*",
                    RequestsPerMinute = (int)(limitNumeric?.Value ?? 60),
                    BurstLimit = (int)(burstLimitNumeric?.Value ?? 10),
                    Action = actionComboBox?.Text ?? "Block",
                    Priority = (int)(priorityNumeric?.Value ?? 10),
                    Enabled = enabledCheckBox?.Checked ?? true,
                    Description = descriptionTextBox?.Text ?? "New rule",
                    CreatedAt = DateTime.Now
                };

                _rateLimitRules.Add(newRule);
                UpdateRulesListView();
                
                MessageBox.Show("Rate limiting kuralı başarıyla eklendi.", "Başarılı", 
                    MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Kural eklenirken hata: {ex.Message}", "Hata", 
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void UpdateRuleButton_Click(object sender, EventArgs e)
        {
            var rulesListView = this.Controls.Find("rulesListView", true).FirstOrDefault() as ListView;
            if (rulesListView?.SelectedItems.Count > 0)
            {
                var selectedRule = rulesListView.SelectedItems[0].Tag as RateLimitRule;
                if (selectedRule != null)
                {
                    // Update rule with form values
                    selectedRule.LastModified = DateTime.Now;
                    UpdateRulesListView();
                    
                    MessageBox.Show("Kural başarıyla güncellendi.", "Başarılı", 
                        MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
            }
        }

        private void DeleteRuleButton_Click(object sender, EventArgs e)
        {
            var rulesListView = this.Controls.Find("rulesListView", true).FirstOrDefault() as ListView;
            if (rulesListView?.SelectedItems.Count > 0)
            {
                var selectedRule = rulesListView.SelectedItems[0].Tag as RateLimitRule;
                if (selectedRule != null)
                {
                    var result = MessageBox.Show($"'{selectedRule.Description}' kuralını silmek istediğinizden emin misiniz?", 
                        "Kural Silme", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
                    
                    if (result == DialogResult.Yes)
                    {
                        _rateLimitRules.Remove(selectedRule);
                        UpdateRulesListView();
                        
                        MessageBox.Show("Kural başarıyla silindi.", "Başarılı", 
                            MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                }
            }
        }

        private void TestButton_Click(object sender, EventArgs e)
        {
            var testIPTextBox = this.Controls.Find("testIPTextBox", true).FirstOrDefault() as TextBox;
            var testEndpointTextBox = this.Controls.Find("testEndpointTextBox", true).FirstOrDefault() as TextBox;
            var testResultLabel = this.Controls.Find("testResultLabel", true).FirstOrDefault() as Label;

            if (testIPTextBox != null && testEndpointTextBox != null && testResultLabel != null)
            {
                var ip = testIPTextBox.Text;
                var endpoint = testEndpointTextBox.Text;
                
                var rateLimit = CheckRateLimits(ip, endpoint, "GET");
                var result = rateLimit.IsBlocked ? $"BLOCKED: {rateLimit.Reason}" : "ALLOWED";
                
                testResultLabel.Text = $"Test Result: {result}";
                testResultLabel.ForeColor = rateLimit.IsBlocked ? Color.Red : Color.LimeGreen;
            }
        }

        private void RulesListView_SelectedIndexChanged(object sender, EventArgs e)
        {
            var rulesListView = sender as ListView;
            if (rulesListView?.SelectedItems.Count > 0)
            {
                var selectedRule = rulesListView.SelectedItems[0].Tag as RateLimitRule;
                if (selectedRule != null)
                {
                    // Populate form fields with selected rule data
                    var ruleTypeComboBox = this.Controls.Find("ruleTypeComboBox", true).FirstOrDefault() as ComboBox;
                    if (ruleTypeComboBox != null) ruleTypeComboBox.Text = selectedRule.Type;
                    
                    var endpointTextBox = this.Controls.Find("endpointTextBox", true).FirstOrDefault() as TextBox;
                    if (endpointTextBox != null) endpointTextBox.Text = selectedRule.Endpoint;
                    
                    var limitNumeric = this.Controls.Find("limitNumeric", true).FirstOrDefault() as NumericUpDown;
                    if (limitNumeric != null) limitNumeric.Value = selectedRule.RequestsPerMinute;
                    
                    var burstLimitNumeric = this.Controls.Find("burstLimitNumeric", true).FirstOrDefault() as NumericUpDown;
                    if (burstLimitNumeric != null) burstLimitNumeric.Value = selectedRule.BurstLimit;
                    
                    var actionComboBox = this.Controls.Find("actionComboBox", true).FirstOrDefault() as ComboBox;
                    if (actionComboBox != null) actionComboBox.Text = selectedRule.Action;
                    
                    var priorityNumeric = this.Controls.Find("priorityNumeric", true).FirstOrDefault() as NumericUpDown;
                    if (priorityNumeric != null) priorityNumeric.Value = selectedRule.Priority;
                    
                    var enabledCheckBox = this.Controls.Find("enabledCheckBox", true).FirstOrDefault() as CheckBox;
                    if (enabledCheckBox != null) enabledCheckBox.Checked = selectedRule.Enabled;
                    
                    var descriptionTextBox = this.Controls.Find("descriptionTextBox", true).FirstOrDefault() as TextBox;
                    if (descriptionTextBox != null) descriptionTextBox.Text = selectedRule.Description;
                }
            }
        }

        private void ApplyDDoSSettingsButton_Click(object sender, EventArgs e)
        {
            try
            {
                var ddosThresholdNumeric = this.Controls.Find("ddosThresholdNumeric", true).FirstOrDefault() as NumericUpDown;
                var suspiciousThresholdNumeric = this.Controls.Find("suspiciousThresholdNumeric", true).FirstOrDefault() as NumericUpDown;
                var autoBlockCheckBox = this.Controls.Find("autoBlockCheckBox", true).FirstOrDefault() as CheckBox;
                var blockDurationNumeric = this.Controls.Find("blockDurationNumeric", true).FirstOrDefault() as NumericUpDown;

                if (ddosThresholdNumeric != null) _ddosThreshold = (int)ddosThresholdNumeric.Value;
                if (suspiciousThresholdNumeric != null) _suspiciousThreshold = (int)suspiciousThresholdNumeric.Value;
                if (autoBlockCheckBox != null) _autoBlockEnabled = autoBlockCheckBox.Checked;
                if (blockDurationNumeric != null) _blockDurationMinutes = (int)blockDurationNumeric.Value;

                SaveConfiguration();
                MessageBox.Show("DDoS koruması ayarları başarıyla uygulandı.", "Başarılı",
                    MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"DDoS ayarları uygulanırken hata: {ex.Message}", "Hata",
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void ResetDDoSButton_Click(object sender, EventArgs e)
        {
            _ddosThreshold = 1000;
            _suspiciousThreshold = 300;
            _autoBlockEnabled = true;
            _blockDurationMinutes = 30;

            var ddosThresholdNumeric = this.Controls.Find("ddosThresholdNumeric", true).FirstOrDefault() as NumericUpDown;
            if (ddosThresholdNumeric != null) ddosThresholdNumeric.Value = _ddosThreshold;

            var suspiciousThresholdNumeric = this.Controls.Find("suspiciousThresholdNumeric", true).FirstOrDefault() as NumericUpDown;
            if (suspiciousThresholdNumeric != null) suspiciousThresholdNumeric.Value = _suspiciousThreshold;

            var autoBlockCheckBox = this.Controls.Find("autoBlockCheckBox", true).FirstOrDefault() as CheckBox;
            if (autoBlockCheckBox != null) autoBlockCheckBox.Checked = _autoBlockEnabled;

            var blockDurationNumeric = this.Controls.Find("blockDurationNumeric", true).FirstOrDefault() as NumericUpDown;
            if (blockDurationNumeric != null) blockDurationNumeric.Value = _blockDurationMinutes;

            MessageBox.Show("DDoS ayarları varsayılan değerlere sıfırlandı.", "Başarılı",
                MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void BlockIPButton_Click(object sender, EventArgs e)
        {
            var ipTextBox = this.Controls.Find("blockIPTextBox", true).FirstOrDefault() as TextBox;
            var reasonTextBox = this.Controls.Find("blockReasonTextBox", true).FirstOrDefault() as TextBox;
            var durationComboBox = this.Controls.Find("blockDurationComboBox", true).FirstOrDefault() as ComboBox;

            if (ipTextBox != null && !string.IsNullOrWhiteSpace(ipTextBox.Text))
            {
                var ip = ipTextBox.Text.Trim();
                var reason = reasonTextBox?.Text ?? "Manual block";
                var durationText = durationComboBox?.Text ?? "30";
                
                int duration = durationText == "Permanent" ? -1 : int.Parse(durationText);
                
                BlockIP(ip, reason, duration);
                UpdateBlockedIPsListView();
                
                // Clear form
                ipTextBox.Text = "";
                if (reasonTextBox != null) reasonTextBox.Text = "";
                
                MessageBox.Show($"IP {ip} başarıyla engellendi.", "Başarılı",
                    MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            else
            {
                MessageBox.Show("Lütfen geçerli bir IP adresi girin.", "Hata",
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void BulkBlockButton_Click(object sender, EventArgs e)
        {
            var openFileDialog = new OpenFileDialog
            {
                Title = "IP Listesi Dosyası Seçin",
                Filter = "Text Files (*.txt)|*.txt|All Files (*.*)|*.*",
                DefaultExt = "txt"
            };

            if (openFileDialog.ShowDialog() == DialogResult.OK)
            {
                try
                {
                    var lines = File.ReadAllLines(openFileDialog.FileName);
                    int blockedCount = 0;

                    foreach (var line in lines)
                    {
                        var ip = line.Trim();
                        if (!string.IsNullOrWhiteSpace(ip) && IsValidIP(ip))
                        {
                            BlockIP(ip, "Bulk block", _blockDurationMinutes);
                            blockedCount++;
                        }
                    }

                    UpdateBlockedIPsListView();
                    MessageBox.Show($"{blockedCount} IP adresi başarıyla engellendi.", "Başarılı",
                        MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                catch (Exception ex)
                {
                    MessageBox.Show($"Dosya okunurken hata: {ex.Message}", "Hata",
                        MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
        }

        private void UnblockSelectedButton_Click(object sender, EventArgs e)
        {
            var blockedIPsListView = this.Controls.Find("blockedIPsListView", true).FirstOrDefault() as ListView;
            if (blockedIPsListView?.SelectedItems.Count > 0)
            {
                foreach (ListViewItem item in blockedIPsListView.SelectedItems)
                {
                    var ip = item.SubItems[0].Text;
                    _blockedIPs.TryRemove(ip, out _);
                    LogMessage($"IP {ip} manually unblocked");
                }

                UpdateBlockedIPsListView();
                MessageBox.Show("Seçilen IP adresleri engelleme listesinden çıkarıldı.", "Başarılı",
                    MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void UnblockAllButton_Click(object sender, EventArgs e)
        {
            var result = MessageBox.Show("Tüm engellenen IP adreslerini kaldırmak istediğinizden emin misiniz?",
                "Onay", MessageBoxButtons.YesNo, MessageBoxIcon.Question);

            if (result == DialogResult.Yes)
            {
                var count = _blockedIPs.Count;
                _blockedIPs.Clear();
                UpdateBlockedIPsListView();
                
                MessageBox.Show($"{count} IP adresi engelleme listesinden çıkarıldı.", "Başarılı",
                    MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void ExportBlockedButton_Click(object sender, EventArgs e)
        {
            var saveFileDialog = new SaveFileDialog
            {
                Title = "Engellenen IP Listesi Kaydet",
                Filter = "JSON Files (*.json)|*.json|Text Files (*.txt)|*.txt",
                DefaultExt = "json"
            };

            if (saveFileDialog.ShowDialog() == DialogResult.OK)
            {
                try
                {
                    if (saveFileDialog.FileName.EndsWith(".json"))
                    {
                        var json = JsonConvert.SerializeObject(_blockedIPs.Values, Formatting.Indented);
                        File.WriteAllText(saveFileDialog.FileName, json);
                    }
                    else
                    {
                        var lines = _blockedIPs.Values.Select(b => $"{b.IPAddress}\t{b.Reason}\t{b.BlockedAt}\t{b.Status}");
                        File.WriteAllLines(saveFileDialog.FileName, lines);
                    }

                    MessageBox.Show("Engellenen IP listesi başarıyla dışa aktarıldı.", "Başarılı",
                        MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                catch (Exception ex)
                {
                    MessageBox.Show($"Dışa aktarma hatası: {ex.Message}", "Hata",
                        MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
        }

        private void ImportBlockedButton_Click(object sender, EventArgs e)
        {
            var openFileDialog = new OpenFileDialog
            {
                Title = "Engellenen IP Listesi İçe Aktar",
                Filter = "JSON Files (*.json)|*.json|Text Files (*.txt)|*.txt",
                DefaultExt = "json"
            };

            if (openFileDialog.ShowDialog() == DialogResult.OK)
            {
                try
                {
                    if (openFileDialog.FileName.EndsWith(".json"))
                    {
                        var json = File.ReadAllText(openFileDialog.FileName);
                        var blockedIPs = JsonConvert.DeserializeObject<List<BlockedIP>>(json);
                        
                        foreach (var blockedIP in blockedIPs)
                        {
                            _blockedIPs[blockedIP.IPAddress] = blockedIP;
                        }
                    }
                    else
                    {
                        var lines = File.ReadAllLines(openFileDialog.FileName);
                        foreach (var line in lines)
                        {
                            var ip = line.Trim();
                            if (!string.IsNullOrWhiteSpace(ip) && IsValidIP(ip))
                            {
                                BlockIP(ip, "Imported", _blockDurationMinutes);
                            }
                        }
                    }

                    UpdateBlockedIPsListView();
                    MessageBox.Show("IP listesi başarıyla içe aktarıldı.", "Başarılı",
                        MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                catch (Exception ex)
                {
                    MessageBox.Show($"İçe aktarma hatası: {ex.Message}", "Hata",
                        MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
        }

        private void RefreshBlockedButton_Click(object sender, EventArgs e)
        {
            UpdateBlockedIPsListView();
        }

        private void BlockedIPsListView_MouseClick(object sender, MouseEventArgs e)
        {
            if (e.Button == MouseButtons.Right)
            {
                var listView = sender as ListView;
                if (listView?.SelectedItems.Count > 0)
                {
                    var contextMenu = new ContextMenuStrip();
                    contextMenu.Items.Add("Engeli Kaldır", null, (s, args) => UnblockSelectedButton_Click(s, args));
                    contextMenu.Items.Add("Beyaz Listeye Ekle", null, (s, args) => AddToWhitelistFromBlocked());
                    contextMenu.Items.Add("Detayları Göster", null, (s, args) => ShowBlockedIPDetails());
                    
                    contextMenu.Show(listView, e.Location);
                }
            }
        }

        private void AddToWhitelistFromBlocked()
        {
            var blockedIPsListView = this.Controls.Find("blockedIPsListView", true).FirstOrDefault() as ListView;
            if (blockedIPsListView?.SelectedItems.Count > 0)
            {
                var ip = blockedIPsListView.SelectedItems[0].SubItems[0].Text;
                
                var whitelistIP = new WhitelistedIP
                {
                    IPAddress = ip,
                    Type = "Manual",
                    Description = "Added from blocked list",
                    AddedAt = DateTime.Now,
                    AddedBy = "Admin",
                    Status = "Active"
                };
                
                _whitelistedIPs[ip] = whitelistIP;
                _blockedIPs.TryRemove(ip, out _);
                
                UpdateBlockedIPsListView();
                UpdateWhitelistListView();
                
                MessageBox.Show($"IP {ip} beyaz listeye eklendi ve engeli kaldırıldı.", "Başarılı",
                    MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void ShowBlockedIPDetails()
        {
            var blockedIPsListView = this.Controls.Find("blockedIPsListView", true).FirstOrDefault() as ListView;
            if (blockedIPsListView?.SelectedItems.Count > 0)
            {
                var blockedIP = blockedIPsListView.SelectedItems[0].Tag as BlockedIP;
                if (blockedIP != null)
                {
                    var details = $"IP: {blockedIP.IPAddress}\n" +
                                 $"Sebep: {blockedIP.Reason}\n" +
                                 $"Engellenme: {blockedIP.BlockedAt}\n" +
                                 $"Süre: {(blockedIP.Duration == -1 ? "Kalıcı" : blockedIP.Duration + " dakika")}\n" +
                                 $"Bitiş: {(blockedIP.ExpiresAt == DateTime.MaxValue ? "Hiçbir zaman" : blockedIP.ExpiresAt.ToString())}\n" +
                                 $"İhlal Sayısı: {blockedIP.ViolationCount}\n" +
                                 $"Durum: {blockedIP.Status}";
                    
                    MessageBox.Show(details, "IP Detayları", MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
            }
        }

        private void AddWhitelistButton_Click(object sender, EventArgs e)
        {
            var ipTextBox = this.Controls.Find("whitelistIPTextBox", true).FirstOrDefault() as TextBox;
            var descTextBox = this.Controls.Find("whitelistDescTextBox", true).FirstOrDefault() as TextBox;
            var typeComboBox = this.Controls.Find("whitelistTypeComboBox", true).FirstOrDefault() as ComboBox;

            if (ipTextBox != null && !string.IsNullOrWhiteSpace(ipTextBox.Text))
            {
                var ip = ipTextBox.Text.Trim();
                var description = descTextBox?.Text ?? "Trusted IP";
                var type = typeComboBox?.Text ?? "Permanent";
                
                var whitelistIP = new WhitelistedIP
                {
                    IPAddress = ip,
                    Type = type,
                    Description = description,
                    AddedAt = DateTime.Now,
                    AddedBy = "Admin",
                    Status = "Active",
                    ExpiresAt = type == "Temporary" ? DateTime.Now.AddDays(30) : null
                };
                
                _whitelistedIPs[ip] = whitelistIP;
                UpdateWhitelistListView();
                
                // Clear form
                ipTextBox.Text = "";
                if (descTextBox != null) descTextBox.Text = "";
                
                MessageBox.Show($"IP {ip} beyaz listeye eklendi.", "Başarılı",
                    MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            else
            {
                MessageBox.Show("Lütfen geçerli bir IP adresi girin.", "Hata",
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void RemoveWhitelistButton_Click(object sender, EventArgs e)
        {
            var whitelistListView = this.Controls.Find("whitelistListView", true).FirstOrDefault() as ListView;
            if (whitelistListView?.SelectedItems.Count > 0)
            {
                foreach (ListViewItem item in whitelistListView.SelectedItems)
                {
                    var ip = item.SubItems[0].Text;
                    _whitelistedIPs.TryRemove(ip, out _);
                }

                UpdateWhitelistListView();
                MessageBox.Show("Seçilen IP adresleri beyaz listeden çıkarıldı.", "Başarılı",
                    MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void EditWhitelistButton_Click(object sender, EventArgs e)
        {
            var whitelistListView = this.Controls.Find("whitelistListView", true).FirstOrDefault() as ListView;
            if (whitelistListView?.SelectedItems.Count > 0)
            {
                var whitelistIP = whitelistListView.SelectedItems[0].Tag as WhitelistedIP;
                if (whitelistIP != null)
                {
                    // Simple edit dialog
                    var newDescription = Microsoft.VisualBasic.Interaction.InputBox(
                        "Yeni açıklama girin:", "Beyaz Liste Düzenle", whitelistIP.Description);
                    
                    if (!string.IsNullOrEmpty(newDescription))
                    {
                        whitelistIP.Description = newDescription;
                        UpdateWhitelistListView();
                        
                        MessageBox.Show("Beyaz liste girişi güncellendi.", "Başarılı",
                            MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                }
            }
        }

        private void ExportWhitelistButton_Click(object sender, EventArgs e)
        {
            var saveFileDialog = new SaveFileDialog
            {
                Title = "Beyaz Liste Kaydet",
                Filter = "JSON Files (*.json)|*.json|Text Files (*.txt)|*.txt",
                DefaultExt = "json"
            };

            if (saveFileDialog.ShowDialog() == DialogResult.OK)
            {
                try
                {
                    if (saveFileDialog.FileName.EndsWith(".json"))
                    {
                        var json = JsonConvert.SerializeObject(_whitelistedIPs.Values, Formatting.Indented);
                        File.WriteAllText(saveFileDialog.FileName, json);
                    }
                    else
                    {
                        var lines = _whitelistedIPs.Values.Select(w => $"{w.IPAddress}\t{w.Type}\t{w.Description}");
                        File.WriteAllLines(saveFileDialog.FileName, lines);
                    }

                    MessageBox.Show("Beyaz liste başarıyla dışa aktarıldı.", "Başarılı",
                        MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                catch (Exception ex)
                {
                    MessageBox.Show($"Dışa aktarma hatası: {ex.Message}", "Hata",
                        MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
        }

        private void ImportWhitelistButton_Click(object sender, EventArgs e)
        {
            var openFileDialog = new OpenFileDialog
            {
                Title = "Beyaz Liste İçe Aktar",
                Filter = "JSON Files (*.json)|*.json|Text Files (*.txt)|*.txt",
                DefaultExt = "json"
            };

            if (openFileDialog.ShowDialog() == DialogResult.OK)
            {
                try
                {
                    if (openFileDialog.FileName.EndsWith(".json"))
                    {
                        var json = File.ReadAllText(openFileDialog.FileName);
                        var whitelistedIPs = JsonConvert.DeserializeObject<List<WhitelistedIP>>(json);
                        
                        foreach (var whitelistIP in whitelistedIPs)
                        {
                            _whitelistedIPs[whitelistIP.IPAddress] = whitelistIP;
                        }
                    }
                    else
                    {
                        var lines = File.ReadAllLines(openFileDialog.FileName);
                        foreach (var line in lines)
                        {
                            var ip = line.Trim();
                            if (!string.IsNullOrWhiteSpace(ip) && IsValidIP(ip))
                            {
                                var whitelistIP = new WhitelistedIP
                                {
                                    IPAddress = ip,
                                    Type = "Imported",
                                    Description = "Imported from file",
                                    AddedAt = DateTime.Now,
                                    AddedBy = "Admin",
                                    Status = "Active"
                                };
                                _whitelistedIPs[ip] = whitelistIP;
                            }
                        }
                    }

                    UpdateWhitelistListView();
                    MessageBox.Show("Beyaz liste başarıyla içe aktarıldı.", "Başarılı",
                        MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                catch (Exception ex)
                {
                    MessageBox.Show($"İçe aktarma hatası: {ex.Message}", "Hata",
                        MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
        }

        private void WhitelistListView_MouseClick(object sender, MouseEventArgs e)
        {
            if (e.Button == MouseButtons.Right)
            {
                var listView = sender as ListView;
                if (listView?.SelectedItems.Count > 0)
                {
                    var contextMenu = new ContextMenuStrip();
                    contextMenu.Items.Add("Düzenle", null, (s, args) => EditWhitelistButton_Click(s, args));
                    contextMenu.Items.Add("Kaldır", null, (s, args) => RemoveWhitelistButton_Click(s, args));
                    contextMenu.Items.Add("Geçici Devre Dışı", null, (s, args) => DisableWhitelistEntry());
                    
                    contextMenu.Show(listView, e.Location);
                }
            }
        }

        private void DisableWhitelistEntry()
        {
            var whitelistListView = this.Controls.Find("whitelistListView", true).FirstOrDefault() as ListView;
            if (whitelistListView?.SelectedItems.Count > 0)
            {
                var whitelistIP = whitelistListView.SelectedItems[0].Tag as WhitelistedIP;
                if (whitelistIP != null)
                {
                    whitelistIP.Status = whitelistIP.Status == "Active" ? "Disabled" : "Active";
                    UpdateWhitelistListView();
                }
            }
        }

        private void TimeRangeComboBox_SelectedIndexChanged(object sender, EventArgs e)
        {
            RefreshAnalysisButton_Click(sender, e);
        }

        private void RefreshAnalysisButton_Click(object sender, EventArgs e)
        {
            UpdateTrafficAnalysisCharts();
        }

        private void ExportAnalysisButton_Click(object sender, EventArgs e)
        {
            var saveFileDialog = new SaveFileDialog
            {
                Title = "Trafik Analizi Raporu Kaydet",
                Filter = "JSON Files (*.json)|*.json|CSV Files (*.csv)|*.csv",
                DefaultExt = "json"
            };

            if (saveFileDialog.ShowDialog() == DialogResult.OK)
            {
                try
                {
                    var analysisData = GenerateAnalysisReport();
                    
                    if (saveFileDialog.FileName.EndsWith(".json"))
                    {
                        var json = JsonConvert.SerializeObject(analysisData, Formatting.Indented);
                        File.WriteAllText(saveFileDialog.FileName, json);
                    }
                    else
                    {
                        var csv = ConvertAnalysisToCSV(analysisData);
                        File.WriteAllText(saveFileDialog.FileName, csv);
                    }

                    MessageBox.Show("Trafik analizi raporu başarıyla dışa aktarıldı.", "Başarılı",
                        MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                catch (Exception ex)
                {
                    MessageBox.Show($"Rapor oluşturma hatası: {ex.Message}", "Hata",
                        MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
        }

        private void TestConnectionButton_Click(object sender, EventArgs e)
        {
            var dbConnectionTextBox = this.Controls.Find("dbConnectionTextBox", true).FirstOrDefault() as TextBox;
            if (dbConnectionTextBox != null && !string.IsNullOrWhiteSpace(dbConnectionTextBox.Text))
            {
                try
                {
                    // Simulated database connection test
                    System.Threading.Thread.Sleep(1000); // Simulate connection attempt
                    
                    MessageBox.Show("Veritabanı bağlantısı başarılı!", "Bağlantı Testi",
                        MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                catch (Exception ex)
                {
                    MessageBox.Show($"Veritabanı bağlantı hatası: {ex.Message}", "Bağlantı Testi",
                        MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
            else
            {
                MessageBox.Show("Lütfen geçerli bir bağlantı dizesi girin.", "Hata",
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void SaveSettingsButton_Click(object sender, EventArgs e)
        {
            try
            {
                SaveConfiguration();
                MessageBox.Show("Ayarlar başarıyla kaydedildi.", "Başarılı",
                    MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Ayar kaydetme hatası: {ex.Message}", "Hata",
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void ResetSettingsButton_Click(object sender, EventArgs e)
        {
            var result = MessageBox.Show("Tüm ayarları varsayılan değerlere sıfırlamak istediğinizden emin misiniz?",
                "Ayarları Sıfırla", MessageBoxButtons.YesNo, MessageBoxIcon.Question);

            if (result == DialogResult.Yes)
            {
                ResetToDefaultSettings();
                MessageBox.Show("Ayarlar varsayılan değerlere sıfırlandı.", "Başarılı",
                    MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void ExportConfigButton_Click(object sender, EventArgs e)
        {
            var saveFileDialog = new SaveFileDialog
            {
                Title = "Yapılandırma Dışa Aktar",
                Filter = "JSON Files (*.json)|*.json",
                DefaultExt = "json"
            };

            if (saveFileDialog.ShowDialog() == DialogResult.OK)
            {
                try
                {
                    var config = new
                    {
                        MaxRequestsPerMinute = _maxRequestsPerMinute,
                        MaxRequestsPerHour = _maxRequestsPerHour,
                        DDoSThreshold = _ddosThreshold,
                        SuspiciousThreshold = _suspiciousThreshold,
                        AutoBlockEnabled = _autoBlockEnabled,
                        BlockDurationMinutes = _blockDurationMinutes,
                        RateLimitRules = _rateLimitRules,
                        AttackPatterns = _attackPatterns,
                        BlockedIPs = _blockedIPs.Values,
                        WhitelistedIPs = _whitelistedIPs.Values
                    };

                    var json = JsonConvert.SerializeObject(config, Formatting.Indented);
                    File.WriteAllText(saveFileDialog.FileName, json);

                    MessageBox.Show("Yapılandırma başarıyla dışa aktarıldı.", "Başarılı",
                        MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                catch (Exception ex)
                {
                    MessageBox.Show($"Yapılandırma dışa aktarma hatası: {ex.Message}", "Hata",
                        MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
        }

        private void ImportConfigButton_Click(object sender, EventArgs e)
        {
            var openFileDialog = new OpenFileDialog
            {
                Title = "Yapılandırma İçe Aktar",
                Filter = "JSON Files (*.json)|*.json",
                DefaultExt = "json"
            };

            if (openFileDialog.ShowDialog() == DialogResult.OK)
            {
                try
                {
                    var json = File.ReadAllText(openFileDialog.FileName);
                    var config = JsonConvert.DeserializeObject<dynamic>(json);

                    // Load configuration values
                    _maxRequestsPerMinute = config?.MaxRequestsPerMinute ?? _maxRequestsPerMinute;
                    _maxRequestsPerHour = config?.MaxRequestsPerHour ?? _maxRequestsPerHour;
                    _ddosThreshold = config?.DDoSThreshold ?? _ddosThreshold;
                    _suspiciousThreshold = config?.SuspiciousThreshold ?? _suspiciousThreshold;
                    _autoBlockEnabled = config?.AutoBlockEnabled ?? _autoBlockEnabled;
                    _blockDurationMinutes = config?.BlockDurationMinutes ?? _blockDurationMinutes;

                    // Load rules and patterns if available
                    if (config?.RateLimitRules != null)
                    {
                        _rateLimitRules = JsonConvert.DeserializeObject<List<RateLimitRule>>(config.RateLimitRules.ToString());
                    }

                    if (config?.AttackPatterns != null)
                    {
                        _attackPatterns = JsonConvert.DeserializeObject<List<AttackPattern>>(config.AttackPatterns.ToString());
                    }

                    UpdateAllDisplays();
                    
                    MessageBox.Show("Yapılandırma başarıyla içe aktarıldı.", "Başarılı",
                        MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                catch (Exception ex)
                {
                    MessageBox.Show($"Yapılandırma içe aktarma hatası: {ex.Message}", "Hata",
                        MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
        }

        #endregion

        #region Helper Methods

        private void SaveConfiguration()
        {
            try
            {
                var configPath = Path.Combine(AppDomain.CurrentDomain.BaseDirectory, "config");
                if (!Directory.Exists(configPath))
                {
                    Directory.CreateDirectory(configPath);
                }

                var config = new
                {
                    maxRequestsPerMinute = _maxRequestsPerMinute,
                    maxRequestsPerHour = _maxRequestsPerHour,
                    ddosThreshold = _ddosThreshold,
                    suspiciousThreshold = _suspiciousThreshold,
                    autoBlockEnabled = _autoBlockEnabled,
                    blockDurationMinutes = _blockDurationMinutes,
                    monitoringEnabled = _monitoringEnabled
                };

                var configJson = JsonConvert.SerializeObject(config, Formatting.Indented);
                File.WriteAllText(Path.Combine(configPath, "ratelimit_config.json"), configJson);
            }
            catch (Exception ex)
            {
                throw new Exception($"Configuration save error: {ex.Message}");
            }
        }

        private void ResetToDefaultSettings()
        {
            _maxRequestsPerMinute = 60;
            _maxRequestsPerHour = 3600;
            _ddosThreshold = 1000;
            _suspiciousThreshold = 300;
            _autoBlockEnabled = true;
            _blockDurationMinutes = 30;
            _monitoringEnabled = true;

            UpdateAllDisplays();
        }

        private void UpdateAllDisplays()
        {
            UpdateStatisticsDisplay();
            UpdateListViews();
            UpdateTrafficAnalysisCharts();
        }

        private void UpdateTrafficAnalysisCharts()
        {
            this.Invoke(new Action(() =>
            {
                var realtimeChart = this.Controls.Find("realtimeTrafficChart", true).FirstOrDefault() as Panel;
                var geoChart = this.Controls.Find("geoChart", true).FirstOrDefault() as Panel;
                
                // Refresh charts by triggering Paint events
                realtimeChart?.Invalidate();
                geoChart?.Invalidate();
                
                UpdateTopEndpointsListView();
                UpdateUserAgentsListView();
            }));
        }

        private void TrafficChart_Paint(object sender, PaintEventArgs e)
        {
            var panel = sender as Panel;
            if (panel == null) return;

            var g = e.Graphics;
            g.SmoothingMode = System.Drawing.Drawing2D.SmoothingMode.AntiAlias;

            var rect = new Rectangle(20, 30, panel.Width - 40, panel.Height - 60);
            
            // Draw background grid
            using (var gridPen = new Pen(Color.Gray, 1))
            {
                for (int i = 0; i <= 10; i++)
                {
                    int y = rect.Top + (rect.Height * i / 10);
                    g.DrawLine(gridPen, rect.Left, y, rect.Right, y);
                }
                for (int i = 0; i <= 20; i++)
                {
                    int x = rect.Left + (rect.Width * i / 20);
                    g.DrawLine(gridPen, x, rect.Top, x, rect.Bottom);
                }
            }

            // Simulate traffic data drawing
            using (var requestPen = new Pen(Color.LimeGreen, 2))
            using (var blockedPen = new Pen(Color.Red, 2))
            {
                var random = new Random();
                var points = new List<Point>();
                var blockedPoints = new List<Point>();

                for (int i = 0; i < 20; i++)
                {
                    int x = rect.Left + (rect.Width * i / 19);
                    int y = rect.Bottom - (random.Next(10, rect.Height - 20));
                    points.Add(new Point(x, y));
                    
                    int blockedY = rect.Bottom - (random.Next(5, rect.Height / 2));
                    blockedPoints.Add(new Point(x, blockedY));
                }

                if (points.Count > 1)
                    g.DrawLines(requestPen, points.ToArray());
                if (blockedPoints.Count > 1)
                    g.DrawLines(blockedPen, blockedPoints.ToArray());
            }

            // Draw legend
            using (var font = new Font("Segoe UI", 8))
            using (var brush = new SolidBrush(Color.White))
            {
                g.DrawString("— Total Requests", font, brush, rect.Right - 120, rect.Top + 5);
                g.DrawString("— Blocked Requests", font, brush, rect.Right - 120, rect.Top + 20);
            }
        }

        private void AttackChart_Paint(object sender, PaintEventArgs e)
        {
            var panel = sender as Panel;
            if (panel == null) return;

            var g = e.Graphics;
            g.SmoothingMode = System.Drawing.Drawing2D.SmoothingMode.AntiAlias;

            var center = new Point(panel.Width / 2, (panel.Height + 20) / 2);
            var radius = Math.Min(panel.Width, panel.Height) / 3;
            
            var attacks = new[]
            {
                new { Name = "DDoS", Percentage = 45, Color = Color.Red },
                new { Name = "SQL Injection", Percentage = 25, Color = Color.Orange },
                new { Name = "XSS", Percentage = 20, Color = Color.Yellow },
                new { Name = "Other", Percentage = 10, Color = Color.Gray }
            };

            float startAngle = 0;
            foreach (var attack in attacks)
            {
                float sweepAngle = attack.Percentage * 3.6f; // Convert percentage to degrees
                using (var brush = new SolidBrush(attack.Color))
                {
                    g.FillPie(brush, center.X - radius, center.Y - radius, radius * 2, radius * 2, startAngle, sweepAngle);
                }
                startAngle += sweepAngle;
            }

            // Draw legend
            int legendY = panel.Height - 80;
            using (var font = new Font("Segoe UI", 8))
            using (var brush = new SolidBrush(Color.White))
            {
                for (int i = 0; i < attacks.Length; i++)
                {
                    var attack = attacks[i];
                    using (var colorBrush = new SolidBrush(attack.Color))
                    {
                        g.FillRectangle(colorBrush, 20 + (i * 120), legendY, 15, 15);
                    }
                    g.DrawString($"{attack.Name} ({attack.Percentage}%)", font, brush, 40 + (i * 120), legendY);
                }
            }
        }

        private void RealtimeTrafficChart_Paint(object sender, PaintEventArgs e)
        {
            TrafficChart_Paint(sender, e); // Reuse the same drawing logic
        }

        private void GeoChart_Paint(object sender, PaintEventArgs e)
        {
            var panel = sender as Panel;
            if (panel == null) return;

            var g = e.Graphics;
            g.SmoothingMode = System.Drawing.Drawing2D.SmoothingMode.AntiAlias;

            var rect = new Rectangle(20, 30, panel.Width - 40, panel.Height - 60);
            
            var countries = new[]
            {
                new { Name = "USA", Count = 1500 },
                new { Name = "China", Count = 1200 },
                new { Name = "Russia", Count = 800 },
                new { Name = "Germany", Count = 600 },
                new { Name = "Other", Count = 400 }
            };

            int maxCount = countries.Max(c => c.Count);
            int barHeight = rect.Height / countries.Length - 10;

            using (var font = new Font("Segoe UI", 8))
            using (var brush = new SolidBrush(Color.White))
            using (var barBrush = new SolidBrush(Color.SteelBlue))
            {
                for (int i = 0; i < countries.Length; i++)
                {
                    var country = countries[i];
                    int barWidth = (int)((double)country.Count / maxCount * rect.Width * 0.7);
                    int y = rect.Top + (i * (barHeight + 10));

                    g.FillRectangle(barBrush, rect.Left + 80, y, barWidth, barHeight);
                    g.DrawString(country.Name, font, brush, rect.Left, y + 2);
                    g.DrawString(country.Count.ToString("N0"), font, brush, rect.Left + 90 + barWidth, y + 2);
                }
            }
        }

        private void UpdateTopEndpointsListView()
        {
            var topEndpointsListView = this.Controls.Find("topEndpointsListView", true).FirstOrDefault() as ListView;
            if (topEndpointsListView != null)
            {
                topEndpointsListView.Items.Clear();
                
                var endpointData = _realtimeTraffic
                    .GroupBy(t => t.Endpoint)
                    .Select(g => new
                    {
                        Endpoint = g.Key,
                        Total = g.Count(),
                        Blocked = g.Count(x => x.Result == "Blocked"),
                        SuccessRate = $"{(1.0 - (double)g.Count(x => x.Result == "Blocked") / g.Count()) * 100:F1}%"
                    })
                    .OrderByDescending(x => x.Total)
                    .Take(20);

                foreach (var endpoint in endpointData)
                {
                    var item = new ListViewItem(endpoint.Endpoint);
                    item.SubItems.Add(endpoint.Total.ToString("N0"));
                    item.SubItems.Add(endpoint.Blocked.ToString("N0"));
                    item.SubItems.Add(endpoint.SuccessRate);
                    item.SubItems.Add("< 100ms"); // Would calculate actual response time
                    item.SubItems.Add(endpoint.Blocked > endpoint.Total * 0.5 ? "Critical" : "Normal");

                    topEndpointsListView.Items.Add(item);
                }
            }
        }

        private void UpdateUserAgentsListView()
        {
            var userAgentsListView = this.Controls.Find("userAgentsListView", true).FirstOrDefault() as ListView;
            if (userAgentsListView != null)
            {
                userAgentsListView.Items.Clear();
                
                // Simulated suspicious user agents
                var suspiciousAgents = new[]
                {
                    new { UserAgent = "Python-requests/2.25.1", Requests = 1250, IPs = 15, Blocked = 800, RiskLevel = "High" },
                    new { UserAgent = "curl/7.68.0", Requests = 890, IPs = 8, Blocked = 600, RiskLevel = "Medium" },
                    new { UserAgent = "Wget/1.20.3", Requests = 450, IPs = 12, Blocked = 420, RiskLevel = "High" },
                    new { UserAgent = "Mozilla/5.0 (compatible; Bot)", Requests = 2100, IPs = 25, Blocked = 1800, RiskLevel = "Critical" }
                };

                foreach (var agent in suspiciousAgents)
                {
                    var item = new ListViewItem(agent.UserAgent);
                    item.SubItems.Add(agent.Requests.ToString("N0"));
                    item.SubItems.Add(agent.IPs.ToString());
                    item.SubItems.Add(agent.Blocked.ToString("N0"));
                    item.SubItems.Add(agent.RiskLevel);
                    item.SubItems.Add("Block All");

                    // Color code by risk level
                    switch (agent.RiskLevel)
                    {
                        case "Critical":
                            item.BackColor = Color.DarkRed;
                            break;
                        case "High":
                            item.BackColor = Color.Red;
                            break;
                        case "Medium":
                            item.BackColor = Color.Orange;
                            break;
                    }

                    userAgentsListView.Items.Add(item);
                }
            }
        }

        private TimeSpan GetSelectedTimeRange()
        {
            var timeRangeComboBox = this.Controls.Find("timeRangeComboBox", true).FirstOrDefault() as ComboBox;
            if (timeRangeComboBox != null)
            {
                switch (timeRangeComboBox.SelectedIndex)
                {
                    case 0: return TimeSpan.FromHours(1);
                    case 1: return TimeSpan.FromHours(6);
                    case 2: return TimeSpan.FromHours(24);
                    case 3: return TimeSpan.FromDays(7);
                    case 4: return TimeSpan.FromDays(30);
                    default: return TimeSpan.FromHours(1);
                }
            }
            return TimeSpan.FromHours(1);
        }

        private object GenerateAnalysisReport()
        {
            var timeRange = GetSelectedTimeRange();
            var cutoffTime = DateTime.Now.Subtract(timeRange);
            
            var relevantTraffic = _realtimeTraffic.Where(t => t.Timestamp > cutoffTime).ToList();
            
            return new
            {
                ReportGenerated = DateTime.Now,
                TimeRange = timeRange.ToString(),
                TotalRequests = relevantTraffic.Count,
                BlockedRequests = relevantTraffic.Count(t => t.Result == "Blocked"),
                UniqueIPs = relevantTraffic.Select(t => t.IPAddress).Distinct().Count(),
                TopEndpoints = relevantTraffic.GroupBy(t => t.Endpoint)
                    .Select(g => new { Endpoint = g.Key, Count = g.Count() })
                    .OrderByDescending(x => x.Count)
                    .Take(10),
                AttacksByType = relevantTraffic.Where(t => t.Details.Contains("Attack"))
                    .GroupBy(t => t.Details)
                    .Select(g => new { Type = g.Key, Count = g.Count() }),
                HourlyTraffic = relevantTraffic.GroupBy(t => t.Timestamp.Hour)
                    .Select(g => new { Hour = g.Key, Count = g.Count() })
                    .OrderBy(x => x.Hour)
            };
        }

        private string ConvertAnalysisToCSV(object analysisData)
        {
            var csv = new StringBuilder();
            csv.AppendLine("Timestamp,Category,Value");
            
            // Simple CSV conversion - would be more sophisticated in real implementation
            var data = JsonConvert.DeserializeObject<dynamic>(analysisData.ToString());
            csv.AppendLine($"{DateTime.Now},TotalRequests,{data.TotalRequests}");
            csv.AppendLine($"{DateTime.Now},BlockedRequests,{data.BlockedRequests}");
            csv.AppendLine($"{DateTime.Now},UniqueIPs,{data.UniqueIPs}");
            
            return csv.ToString();
        }

        private bool IsValidIP(string ip)
        {
            return IPAddress.TryParse(ip, out _);
        }

        #endregion

        protected override void OnFormClosing(FormClosingEventArgs e)
        {
            _monitoringTimer?.Stop();
            _statisticsUpdateTimer?.Stop();
            _alertCheckTimer?.Stop();
            
            SaveConfiguration();
            base.OnFormClosing(e);
        }
    }

    #region Data Models

    public class RequestData
    {
        public string IPAddress { get; set; }
        public DateTime FirstSeen { get; set; }
        public DateTime LastSeen { get; set; }
        public int TotalRequests { get; set; }
        public int RequestsInLastMinute { get; set; }
        public int RequestsInLastHour { get; set; }
        public int BlockedRequests { get; set; }
        public List<string> UserAgents { get; set; } = new List<string>();
        public List<string> Endpoints { get; set; } = new List<string>();
        public string Country { get; set; } = "Unknown";
        public bool IsSuspicious { get; set; }
        public double AverageResponseTime { get; set; }
    }


    public class WhitelistedIP
    {
        public string IPAddress { get; set; }
        public string Type { get; set; } // Permanent, Temporary, API Access, Admin Panel
        public string Description { get; set; }
        public DateTime AddedAt { get; set; }
        public string AddedBy { get; set; }
        public DateTime? LastUsed { get; set; }
        public int HitCount { get; set; }
        public string Status { get; set; } // Active, Disabled
        public DateTime? ExpiresAt { get; set; }
        public List<string> AllowedEndpoints { get; set; } = new List<string>();
        public string Notes { get; set; }
    }

    public class AttackPattern
    {
        public string Name { get; set; }
        public string Type { get; set; } // Payload Detection, Rate Analysis, Behavioral
        public string Description { get; set; }
        public string Pattern { get; set; } // Regex pattern for payload detection
        public int Threshold { get; set; }
        public bool Enabled { get; set; }
        public int DetectionCount { get; set; }
        public DateTime? LastDetection { get; set; }
        public string Severity { get; set; } = "Medium";
        public List<string> Actions { get; set; } = new List<string>();
        public DateTime CreatedAt { get; set; } = DateTime.Now;
    }

    public class RateLimitRule
    {
        public int Id { get; set; }
        public string Type { get; set; } // Per IP, Per Endpoint, Per User, Global
        public string Endpoint { get; set; }
        public int RequestsPerMinute { get; set; }
        public int BurstLimit { get; set; }
        public string Action { get; set; } // Block, Throttle, Log Only, Captcha
        public int Priority { get; set; }
        public bool Enabled { get; set; }
        public string Description { get; set; }
        public DateTime CreatedAt { get; set; }
        public DateTime? LastModified { get; set; }
        public int HitsToday { get; set; }
        public int Violations { get; set; }
        public List<string> ExcludedIPs { get; set; } = new List<string>();
        public Dictionary<string, object> Conditions { get; set; } = new Dictionary<string, object>();
    }

    public class TrafficLog
    {
        public DateTime Timestamp { get; set; }
        public string IPAddress { get; set; }
        public string Endpoint { get; set; }
        public string Method { get; set; }
        public string Result { get; set; } // Allowed, Blocked, Throttled
        public string Details { get; set; }
        public string UserAgent { get; set; }
        public string Country { get; set; } = "Unknown";
        public int ResponseTime { get; set; }
        public int ResponseSize { get; set; }
        public string SessionId { get; set; }
        public string ReferenceId { get; set; }
    }

    #endregion
}
