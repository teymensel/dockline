using System;
using System.Collections.Concurrent;
using System.Collections.Generic;
using System.ComponentModel;
using System.Data;
using System.Drawing;
using System.IO;
using System.Linq;
using System.Net;
using System.Net.Http;
using System.Security.Cryptography;
using System.Text;
using System.Threading;
using System.Threading.Tasks;
using System.Windows.Forms;
using Newtonsoft.Json;
using System.IO.Compression;
using System.Diagnostics;
using System.Text.RegularExpressions;

namespace DocklineGUI
{
    public partial class CloudBackupIntegration : Form
    {
        private System.Windows.Forms.Timer _backupSchedulerTimer;
        private System.Windows.Forms.Timer _syncMonitorTimer;
        private System.Windows.Forms.Timer _statusUpdateTimer;
        private ConcurrentQueue<BackupJob> _backupQueue;
        private ConcurrentDictionary<string, CloudProvider> _cloudProviders;
        private ConcurrentDictionary<string, BackupTask> _activeTasks;
        private List<BackupSchedule> _scheduledBackups;
        private List<BackupHistory> _backupHistory;
        private BackupConfiguration _config;
        private readonly object _lockObject = new object();
        
        // Backup settings
        private bool _encryptionEnabled = true;
        private bool _compressionEnabled = true;
        private int _maxRetries = 3;
        private long _maxBackupSizeMB = 1024; // 1GB default
        private int _retentionDays = 30;
        private bool _incrementalBackupEnabled = true;
        private int _bandwidthLimitKbps = 0; // 0 = unlimited
        
        // Stats
        private long _totalBackupSize;
        private int _successfulBackups;
        private int _failedBackups;
        private DateTime _lastBackupTime;

        public CloudBackupIntegration()
        {
            InitializeComponent();
            InitializeBackupSystem();
            StartMonitoring();
        }

        private void InitializeComponent()
        {
            this.SuspendLayout();
            
            // Form Properties
            this.ClientSize = new Size(1400, 900);
            this.Text = "Dockline - Cloud Backup Integration";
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
                Text = "Cloud Backup Integration System",
                Font = new Font("Segoe UI", 16F, FontStyle.Bold),
                ForeColor = Color.FromArgb(0, 122, 204),
                AutoSize = true,
                Location = new Point(20, 15)
            };

            var statusLabel = new Label
            {
                Name = "mainStatusLabel",
                Text = "Backup Status: READY",
                Font = new Font("Segoe UI", 10F),
                ForeColor = Color.LimeGreen,
                AutoSize = true,
                Location = new Point(20, 45)
            };

            var lastBackupLabel = new Label
            {
                Name = "lastBackupLabel",
                Text = "Last Backup: Never",
                Font = new Font("Segoe UI", 9F),
                ForeColor = Color.Silver,
                AutoSize = true,
                Location = new Point(400, 45)
            };

            headerPanel.Controls.AddRange(new Control[] { titleLabel, statusLabel, lastBackupLabel });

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

            // Cloud Providers Tab
            var providersTab = new TabPage("Cloud Providers");
            CreateCloudProvidersTab(providersTab);

            // Backup Tasks Tab
            var tasksTab = new TabPage("Backup Tasks");
            CreateBackupTasksTab(tasksTab);

            // Scheduling Tab
            var schedulingTab = new TabPage("Scheduling");
            CreateSchedulingTab(schedulingTab);

            // History & Logs Tab
            var historyTab = new TabPage("History & Logs");
            CreateHistoryTab(historyTab);

            // Restore Tab
            var restoreTab = new TabPage("Restore");
            CreateRestoreTab(restoreTab);

            // Settings Tab
            var settingsTab = new TabPage("Settings");
            CreateSettingsTab(settingsTab);

            mainTabControl.TabPages.AddRange(new TabPage[] { 
                dashboardTab, providersTab, tasksTab, schedulingTab, historyTab, restoreTab, settingsTab 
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
                Text = "Backup Statistics Overview",
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(15, 15),
                AutoSize = true
            };

            // Stats Labels
            var totalBackupsLabel = new Label
            {
                Name = "totalBackupsLabel",
                Text = "Total Backups: 0",
                Location = new Point(15, 45),
                Size = new Size(200, 20),
                ForeColor = Color.White
            };

            var successfulBackupsLabel = new Label
            {
                Name = "successfulBackupsLabel", 
                Text = "Successful: 0",
                Location = new Point(225, 45),
                Size = new Size(150, 20),
                ForeColor = Color.LimeGreen
            };

            var failedBackupsLabel = new Label
            {
                Name = "failedBackupsLabel",
                Text = "Failed: 0", 
                Location = new Point(385, 45),
                Size = new Size(150, 20),
                ForeColor = Color.Red
            };

            var totalSizeLabel = new Label
            {
                Name = "totalSizeLabel",
                Text = "Total Size: 0 MB",
                Location = new Point(545, 45),
                Size = new Size(200, 20),
                ForeColor = Color.LightBlue
            };

            var activeProvidersLabel = new Label
            {
                Name = "activeProvidersLabel",
                Text = "Active Providers: 0",
                Location = new Point(15, 75),
                Size = new Size(200, 20),
                ForeColor = Color.Orange
            };

            var nextScheduledLabel = new Label
            {
                Name = "nextScheduledLabel",
                Text = "Next Scheduled: Never",
                Location = new Point(225, 75),
                Size = new Size(300, 20),
                ForeColor = Color.Yellow
            };

            statsPanel.Controls.AddRange(new Control[] { 
                statsTitle, totalBackupsLabel, successfulBackupsLabel, failedBackupsLabel, 
                totalSizeLabel, activeProvidersLabel, nextScheduledLabel 
            });

            // Quick Actions Panel
            var quickActionsPanel = new GroupBox
            {
                Text = "Quick Actions",
                Location = new Point(10, 140),
                Size = new Size(680, 100),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var backupNowButton = new Button
            {
                Text = "Backup Now",
                Location = new Point(15, 30),
                Size = new Size(100, 35),
                BackColor = Color.FromArgb(34, 139, 34),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };
            backupNowButton.Click += BackupNowButton_Click;

            var syncAllButton = new Button
            {
                Text = "Sync All",
                Location = new Point(125, 30),
                Size = new Size(100, 35),
                BackColor = Color.FromArgb(0, 122, 204),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };
            syncAllButton.Click += SyncAllButton_Click;

            var testConnectionsButton = new Button
            {
                Text = "Test Connections",
                Location = new Point(235, 30),
                Size = new Size(120, 35),
                BackColor = Color.FromArgb(255, 165, 0),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            testConnectionsButton.Click += TestConnectionsButton_Click;

            var cleanupButton = new Button
            {
                Text = "Cleanup Old",
                Location = new Point(365, 30),
                Size = new Size(100, 35),
                BackColor = Color.FromArgb(220, 20, 60),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            cleanupButton.Click += CleanupButton_Click;

            var pauseResumeButton = new Button
            {
                Name = "pauseResumeButton",
                Text = "Pause All",
                Location = new Point(475, 30),
                Size = new Size(100, 35),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            pauseResumeButton.Click += PauseResumeButton_Click;

            quickActionsPanel.Controls.AddRange(new Control[] {
                backupNowButton, syncAllButton, testConnectionsButton, cleanupButton, pauseResumeButton
            });

            // Progress Chart Panel (replacing Chart control for .NET 8 compatibility)
            var progressChart = new Panel
            {
                Name = "backupProgressChart",
                Location = new Point(700, 140),
                Size = new Size(670, 300),
                BackColor = Color.FromArgb(60, 60, 60),
                BorderStyle = BorderStyle.FixedSingle
            };
            progressChart.Paint += ProgressChart_Paint;

            var chartTitle = new Label
            {
                Text = "Backup Progress & Success Rate",
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(10, 10),
                Size = new Size(300, 20),
                BackColor = Color.Transparent
            };
            progressChart.Controls.Add(chartTitle);

            // Active Tasks ListView
            var activeTasksLabel = new Label
            {
                Text = "Active Backup Tasks",
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(10, 250),
                AutoSize = true
            };

            var activeTasksListView = new ListView
            {
                Name = "activeTasksListView",
                Location = new Point(10, 275),
                Size = new Size(680, 400),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };

            activeTasksListView.Columns.AddRange(new ColumnHeader[]
            {
                new ColumnHeader { Text = "Task ID", Width = 80 },
                new ColumnHeader { Text = "Type", Width = 100 },
                new ColumnHeader { Text = "Source", Width = 150 },
                new ColumnHeader { Text = "Destination", Width = 120 },
                new ColumnHeader { Text = "Progress", Width = 80 },
                new ColumnHeader { Text = "Status", Width = 100 },
                new ColumnHeader { Text = "Started", Width = 120 },
                new ColumnHeader { Text = "ETA", Width = 80 }
            });

            // Recent Activity ListView  
            var recentActivityLabel = new Label
            {
                Text = "Recent Backup Activity",
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(700, 450),
                AutoSize = true
            };

            var recentActivityListView = new ListView
            {
                Name = "recentActivityListView",
                Location = new Point(700, 475),
                Size = new Size(670, 200),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };

            recentActivityListView.Columns.AddRange(new ColumnHeader[]
            {
                new ColumnHeader { Text = "Time", Width = 120 },
                new ColumnHeader { Text = "Action", Width = 100 },
                new ColumnHeader { Text = "Provider", Width = 100 },
                new ColumnHeader { Text = "Size", Width = 80 },
                new ColumnHeader { Text = "Duration", Width = 80 },
                new ColumnHeader { Text = "Status", Width = 80 },
                new ColumnHeader { Text = "Details", Width = 200 }
            });

            mainPanel.Controls.AddRange(new Control[] { 
                statsPanel, quickActionsPanel, progressChart, activeTasksLabel, activeTasksListView,
                recentActivityLabel, recentActivityListView
            });

            tab.Controls.Add(mainPanel);
        }

        private void CreateCloudProvidersTab(TabPage tab)
        {
            tab.BackColor = Color.FromArgb(45, 45, 48);
            tab.Padding = new Padding(10);

            var mainPanel = new Panel
            {
                Dock = DockStyle.Fill,
                AutoScroll = true
            };

            // Add Provider Panel
            var addProviderPanel = new GroupBox
            {
                Text = "Add Cloud Provider",
                Location = new Point(10, 10),
                Size = new Size(1360, 150),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var providerTypeLabel = new Label
            {
                Text = "Provider Type:",
                Location = new Point(15, 30),
                Size = new Size(100, 20),
                ForeColor = Color.White
            };

            var providerTypeComboBox = new ComboBox
            {
                Name = "providerTypeComboBox",
                Location = new Point(120, 28),
                Size = new Size(150, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            providerTypeComboBox.Items.AddRange(new string[] { 
                "AWS S3", "Google Cloud Storage", "Azure Blob Storage", 
                "Dropbox", "OneDrive", "FTP/SFTP", "Local Network" 
            });
            providerTypeComboBox.SelectedIndex = 0;
            providerTypeComboBox.SelectedIndexChanged += ProviderTypeComboBox_SelectedIndexChanged;

            var providerNameLabel = new Label
            {
                Text = "Provider Name:",
                Location = new Point(290, 30),
                Size = new Size(100, 20),
                ForeColor = Color.White
            };

            var providerNameTextBox = new TextBox
            {
                Name = "providerNameTextBox",
                Location = new Point(395, 28),
                Size = new Size(150, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "My AWS S3"
            };

            // Connection settings will change based on provider type
            var connectionSettingsPanel = new Panel
            {
                Name = "connectionSettingsPanel",
                Location = new Point(15, 65),
                Size = new Size(1300, 50),
                BackColor = Color.FromArgb(60, 60, 60)
            };

            CreateAWSS3Settings(connectionSettingsPanel); // Default to AWS S3

            var addProviderButton = new Button
            {
                Text = "Add Provider",
                Location = new Point(15, 120),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(34, 139, 34),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            addProviderButton.Click += AddProviderButton_Click;

            var testProviderButton = new Button
            {
                Text = "Test Connection",
                Location = new Point(125, 120),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(0, 122, 204),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            testProviderButton.Click += TestProviderButton_Click;

            addProviderPanel.Controls.AddRange(new Control[] {
                providerTypeLabel, providerTypeComboBox, providerNameLabel, providerNameTextBox,
                connectionSettingsPanel, addProviderButton, testProviderButton
            });

            // Providers ListView
            var providersLabel = new Label
            {
                Text = "Configured Cloud Providers",
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(10, 170),
                AutoSize = true
            };

            var providersListView = new ListView
            {
                Name = "providersListView",
                Location = new Point(10, 195),
                Size = new Size(1360, 400),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };

            providersListView.Columns.AddRange(new ColumnHeader[]
            {
                new ColumnHeader { Text = "Name", Width = 150 },
                new ColumnHeader { Text = "Type", Width = 120 },
                new ColumnHeader { Text = "Status", Width = 80 },
                new ColumnHeader { Text = "Used Space", Width = 100 },
                new ColumnHeader { Text = "Free Space", Width = 100 },
                new ColumnHeader { Text = "Last Backup", Width = 120 },
                new ColumnHeader { Text = "Last Sync", Width = 120 },
                new ColumnHeader { Text = "Connection", Width = 100 },
                new ColumnHeader { Text = "Speed", Width = 80 },
                new ColumnHeader { Text = "Region", Width = 100 },
                new ColumnHeader { Text = "Actions", Width = 200 },
                new ColumnHeader { Text = "Created", Width = 120 }
            });
            providersListView.MouseClick += ProvidersListView_MouseClick;

            // Provider Actions Panel
            var providerActionsPanel = new Panel
            {
                Location = new Point(10, 605),
                Size = new Size(1360, 40),
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var enableProviderButton = new Button
            {
                Text = "Enable Selected",
                Location = new Point(15, 8),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(34, 139, 34),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            enableProviderButton.Click += EnableProviderButton_Click;

            var disableProviderButton = new Button
            {
                Text = "Disable Selected",
                Location = new Point(145, 8),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(255, 165, 0),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            disableProviderButton.Click += DisableProviderButton_Click;

            var removeProviderButton = new Button
            {
                Text = "Remove Selected",
                Location = new Point(275, 8),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(220, 20, 60),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            removeProviderButton.Click += RemoveProviderButton_Click;

            var refreshProvidersButton = new Button
            {
                Text = "Refresh Status",
                Location = new Point(405, 8),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            refreshProvidersButton.Click += RefreshProvidersButton_Click;

            providerActionsPanel.Controls.AddRange(new Control[] {
                enableProviderButton, disableProviderButton, removeProviderButton, refreshProvidersButton
            });

            mainPanel.Controls.AddRange(new Control[] { 
                addProviderPanel, providersLabel, providersListView, providerActionsPanel 
            });

            tab.Controls.Add(mainPanel);
        }

        private void CreateAWSS3Settings(Panel panel)
        {
            panel.Controls.Clear();

            var accessKeyLabel = new Label
            {
                Text = "Access Key ID:",
                Location = new Point(5, 5),
                Size = new Size(90, 20),
                ForeColor = Color.White
            };

            var accessKeyTextBox = new TextBox
            {
                Name = "accessKeyTextBox",
                Location = new Point(100, 3),
                Size = new Size(150, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "AKIA..."
            };

            var secretKeyLabel = new Label
            {
                Text = "Secret Key:",
                Location = new Point(270, 5),
                Size = new Size(70, 20),
                ForeColor = Color.White
            };

            var secretKeyTextBox = new TextBox
            {
                Name = "secretKeyTextBox",
                Location = new Point(345, 3),
                Size = new Size(150, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                UseSystemPasswordChar = true,
                PlaceholderText = "Secret..."
            };

            var bucketLabel = new Label
            {
                Text = "Bucket Name:",
                Location = new Point(515, 5),
                Size = new Size(80, 20),
                ForeColor = Color.White
            };

            var bucketTextBox = new TextBox
            {
                Name = "bucketTextBox",
                Location = new Point(600, 3),
                Size = new Size(120, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "my-backup-bucket"
            };

            var regionLabel = new Label
            {
                Text = "Region:",
                Location = new Point(740, 5),
                Size = new Size(50, 20),
                ForeColor = Color.White
            };

            var regionComboBox = new ComboBox
            {
                Name = "regionComboBox",
                Location = new Point(795, 3),
                Size = new Size(120, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            regionComboBox.Items.AddRange(new string[] { 
                "us-east-1", "us-west-1", "us-west-2", "eu-west-1", "eu-central-1", 
                "ap-southeast-1", "ap-northeast-1", "ap-south-1"
            });
            regionComboBox.SelectedIndex = 0;

            panel.Controls.AddRange(new Control[] {
                accessKeyLabel, accessKeyTextBox, secretKeyLabel, secretKeyTextBox,
                bucketLabel, bucketTextBox, regionLabel, regionComboBox
            });
        }

        private void CreateBackupTasksTab(TabPage tab)
        {
            tab.BackColor = Color.FromArgb(45, 45, 48);
            tab.Padding = new Padding(10);

            var mainPanel = new Panel
            {
                Dock = DockStyle.Fill,
                AutoScroll = true
            };

            // Create Task Panel
            var createTaskPanel = new GroupBox
            {
                Text = "Create Backup Task",
                Location = new Point(10, 10),
                Size = new Size(1360, 200),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var taskNameLabel = new Label
            {
                Text = "Task Name:",
                Location = new Point(15, 30),
                Size = new Size(80, 20),
                ForeColor = Color.White
            };

            var taskNameTextBox = new TextBox
            {
                Name = "taskNameTextBox",
                Location = new Point(100, 28),
                Size = new Size(200, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "Daily Website Backup"
            };

            var sourcePathLabel = new Label
            {
                Text = "Source Path:",
                Location = new Point(15, 65),
                Size = new Size(80, 20),
                ForeColor = Color.White
            };

            var sourcePathTextBox = new TextBox
            {
                Name = "sourcePathTextBox",
                Location = new Point(100, 63),
                Size = new Size(300, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "C:\\inetpub\\wwwroot"
            };

            var browseFolderButton = new Button
            {
                Text = "Browse",
                Location = new Point(410, 63),
                Size = new Size(60, 21),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            browseFolderButton.Click += BrowseFolderButton_Click;

            var destinationProviderLabel = new Label
            {
                Text = "Cloud Provider:",
                Location = new Point(15, 100),
                Size = new Size(100, 20),
                ForeColor = Color.White
            };

            var destinationProviderComboBox = new ComboBox
            {
                Name = "destinationProviderComboBox",
                Location = new Point(120, 98),
                Size = new Size(200, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };

            var backupTypeLabel = new Label
            {
                Text = "Backup Type:",
                Location = new Point(340, 100),
                Size = new Size(80, 20),
                ForeColor = Color.White
            };

            var backupTypeComboBox = new ComboBox
            {
                Name = "backupTypeComboBox",
                Location = new Point(425, 98),
                Size = new Size(120, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            backupTypeComboBox.Items.AddRange(new string[] { "Full Backup", "Incremental", "Differential", "Sync Only" });
            backupTypeComboBox.SelectedIndex = 1;

            var compressionCheckBox = new CheckBox
            {
                Name = "compressionCheckBox",
                Text = "Enable Compression",
                Location = new Point(15, 135),
                Size = new Size(150, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var encryptionCheckBox = new CheckBox
            {
                Name = "encryptionCheckBox",
                Text = "Enable Encryption",
                Location = new Point(175, 135),
                Size = new Size(150, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var excludePatternsLabel = new Label
            {
                Text = "Exclude Patterns:",
                Location = new Point(340, 135),
                Size = new Size(100, 20),
                ForeColor = Color.White
            };

            var excludePatternsTextBox = new TextBox
            {
                Name = "excludePatternsTextBox",
                Location = new Point(445, 133),
                Size = new Size(200, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "*.tmp;*.log;cache/*"
            };

            var createTaskButton = new Button
            {
                Text = "Create Task",
                Location = new Point(15, 165),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(34, 139, 34),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            createTaskButton.Click += CreateTaskButton_Click;

            var validateTaskButton = new Button
            {
                Text = "Validate Paths",
                Location = new Point(125, 165),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(0, 122, 204),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            validateTaskButton.Click += ValidateTaskButton_Click;

            createTaskPanel.Controls.AddRange(new Control[] {
                taskNameLabel, taskNameTextBox, sourcePathLabel, sourcePathTextBox, browseFolderButton,
                destinationProviderLabel, destinationProviderComboBox, backupTypeLabel, backupTypeComboBox,
                compressionCheckBox, encryptionCheckBox, excludePatternsLabel, excludePatternsTextBox,
                createTaskButton, validateTaskButton
            });

            // Tasks ListView
            var tasksLabel = new Label
            {
                Text = "Configured Backup Tasks",
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(10, 220),
                AutoSize = true
            };

            var tasksListView = new ListView
            {
                Name = "tasksListView",
                Location = new Point(10, 245),
                Size = new Size(1360, 400),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };

            tasksListView.Columns.AddRange(new ColumnHeader[]
            {
                new ColumnHeader { Text = "Name", Width = 150 },
                new ColumnHeader { Text = "Source", Width = 200 },
                new ColumnHeader { Text = "Provider", Width = 120 },
                new ColumnHeader { Text = "Type", Width = 100 },
                new ColumnHeader { Text = "Size", Width = 80 },
                new ColumnHeader { Text = "Files", Width = 70 },
                new ColumnHeader { Text = "Last Run", Width = 120 },
                new ColumnHeader { Text = "Next Run", Width = 120 },
                new ColumnHeader { Text = "Status", Width = 100 },
                new ColumnHeader { Text = "Success Rate", Width = 100 },
                new ColumnHeader { Text = "Actions", Width = 150 },
                new ColumnHeader { Text = "Created", Width = 120 }
            });
            tasksListView.MouseClick += TasksListView_MouseClick;

            // Task Actions Panel
            var taskActionsPanel = new Panel
            {
                Location = new Point(10, 655),
                Size = new Size(1360, 40),
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var runTaskButton = new Button
            {
                Text = "Run Selected",
                Location = new Point(15, 8),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(34, 139, 34),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            runTaskButton.Click += RunTaskButton_Click;

            var pauseTaskButton = new Button
            {
                Text = "Pause Selected",
                Location = new Point(125, 8),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(255, 165, 0),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            pauseTaskButton.Click += PauseTaskButton_Click;

            var editTaskButton = new Button
            {
                Text = "Edit Selected",
                Location = new Point(235, 8),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(0, 122, 204),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            editTaskButton.Click += EditTaskButton_Click;

            var deleteTaskButton = new Button
            {
                Text = "Delete Selected",
                Location = new Point(345, 8),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(220, 20, 60),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            deleteTaskButton.Click += DeleteTaskButton_Click;

            taskActionsPanel.Controls.AddRange(new Control[] {
                runTaskButton, pauseTaskButton, editTaskButton, deleteTaskButton
            });

            mainPanel.Controls.AddRange(new Control[] { 
                createTaskPanel, tasksLabel, tasksListView, taskActionsPanel 
            });

            tab.Controls.Add(mainPanel);
        }

        private void CreateSchedulingTab(TabPage tab)
        {
            tab.BackColor = Color.FromArgb(45, 45, 48);
            tab.Padding = new Padding(10);

            var mainPanel = new Panel
            {
                Dock = DockStyle.Fill,
                AutoScroll = true
            };

            // Create Schedule Panel
            var createSchedulePanel = new GroupBox
            {
                Text = "Create Backup Schedule",
                Location = new Point(10, 10),
                Size = new Size(1360, 180),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var scheduleNameLabel = new Label
            {
                Text = "Schedule Name:",
                Location = new Point(15, 30),
                Size = new Size(100, 20),
                ForeColor = Color.White
            };

            var scheduleNameTextBox = new TextBox
            {
                Name = "scheduleNameTextBox",
                Location = new Point(120, 28),
                Size = new Size(200, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "Daily 2 AM Backup"
            };

            var taskSelectionLabel = new Label
            {
                Text = "Select Task:",
                Location = new Point(340, 30),
                Size = new Size(80, 20),
                ForeColor = Color.White
            };

            var taskSelectionComboBox = new ComboBox
            {
                Name = "taskSelectionComboBox",
                Location = new Point(425, 28),
                Size = new Size(200, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };

            var scheduleTypeLabel = new Label
            {
                Text = "Schedule Type:",
                Location = new Point(15, 65),
                Size = new Size(100, 20),
                ForeColor = Color.White
            };

            var scheduleTypeComboBox = new ComboBox
            {
                Name = "scheduleTypeComboBox",
                Location = new Point(120, 63),
                Size = new Size(120, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            scheduleTypeComboBox.Items.AddRange(new string[] { "One Time", "Daily", "Weekly", "Monthly", "Custom" });
            scheduleTypeComboBox.SelectedIndex = 1;
            scheduleTypeComboBox.SelectedIndexChanged += ScheduleTypeComboBox_SelectedIndexChanged;

            var scheduleDetailsPanel = new Panel
            {
                Name = "scheduleDetailsPanel",
                Location = new Point(260, 63),
                Size = new Size(400, 50),
                BackColor = Color.FromArgb(60, 60, 60)
            };

            CreateDailyScheduleControls(scheduleDetailsPanel);

            var enabledCheckBox = new CheckBox
            {
                Name = "scheduleEnabledCheckBox",
                Text = "Schedule Enabled",
                Location = new Point(15, 100),
                Size = new Size(150, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var retryOnFailureCheckBox = new CheckBox
            {
                Name = "retryOnFailureCheckBox",
                Text = "Retry on Failure",
                Location = new Point(175, 100),
                Size = new Size(150, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var maxRetriesLabel = new Label
            {
                Text = "Max Retries:",
                Location = new Point(340, 100),
                Size = new Size(80, 20),
                ForeColor = Color.White
            };

            var maxRetriesNumeric = new NumericUpDown
            {
                Name = "maxRetriesNumeric",
                Location = new Point(425, 98),
                Size = new Size(60, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 10,
                Value = 3
            };

            var createScheduleButton = new Button
            {
                Text = "Create Schedule",
                Location = new Point(15, 140),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(34, 139, 34),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            createScheduleButton.Click += CreateScheduleButton_Click;

            var testScheduleButton = new Button
            {
                Text = "Test Schedule",
                Location = new Point(145, 140),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(0, 122, 204),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            testScheduleButton.Click += TestScheduleButton_Click;

            createSchedulePanel.Controls.AddRange(new Control[] {
                scheduleNameLabel, scheduleNameTextBox, taskSelectionLabel, taskSelectionComboBox,
                scheduleTypeLabel, scheduleTypeComboBox, scheduleDetailsPanel,
                enabledCheckBox, retryOnFailureCheckBox, maxRetriesLabel, maxRetriesNumeric,
                createScheduleButton, testScheduleButton
            });

            // Schedules ListView
            var schedulesLabel = new Label
            {
                Text = "Active Backup Schedules",
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(10, 200),
                AutoSize = true
            };

            var schedulesListView = new ListView
            {
                Name = "schedulesListView",
                Location = new Point(10, 225),
                Size = new Size(1360, 400),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };

            schedulesListView.Columns.AddRange(new ColumnHeader[]
            {
                new ColumnHeader { Text = "Name", Width = 150 },
                new ColumnHeader { Text = "Task", Width = 150 },
                new ColumnHeader { Text = "Type", Width = 100 },
                new ColumnHeader { Text = "Schedule", Width = 150 },
                new ColumnHeader { Text = "Next Run", Width = 120 },
                new ColumnHeader { Text = "Last Run", Width = 120 },
                new ColumnHeader { Text = "Run Count", Width = 80 },
                new ColumnHeader { Text = "Success Rate", Width = 100 },
                new ColumnHeader { Text = "Status", Width = 100 },
                new ColumnHeader { Text = "Actions", Width = 150 },
                new ColumnHeader { Text = "Created", Width = 120 }
            });
            schedulesListView.MouseClick += SchedulesListView_MouseClick;

            // Schedule Actions Panel
            var scheduleActionsPanel = new Panel
            {
                Location = new Point(10, 635),
                Size = new Size(1360, 40),
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var enableScheduleButton = new Button
            {
                Text = "Enable Selected",
                Location = new Point(15, 8),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(34, 139, 34),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            enableScheduleButton.Click += EnableScheduleButton_Click;

            var disableScheduleButton = new Button
            {
                Text = "Disable Selected",
                Location = new Point(145, 8),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(255, 165, 0),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            disableScheduleButton.Click += DisableScheduleButton_Click;

            var deleteScheduleButton = new Button
            {
                Text = "Delete Selected",
                Location = new Point(275, 8),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(220, 20, 60),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            deleteScheduleButton.Click += DeleteScheduleButton_Click;

            scheduleActionsPanel.Controls.AddRange(new Control[] {
                enableScheduleButton, disableScheduleButton, deleteScheduleButton
            });

            mainPanel.Controls.AddRange(new Control[] { 
                createSchedulePanel, schedulesLabel, schedulesListView, scheduleActionsPanel 
            });

            tab.Controls.Add(mainPanel);
        }

        private void CreateDailyScheduleControls(Panel panel)
        {
            panel.Controls.Clear();

            var timeLabel = new Label
            {
                Text = "Time:",
                Location = new Point(5, 5),
                Size = new Size(40, 20),
                ForeColor = Color.White
            };

            var timePicker = new DateTimePicker
            {
                Name = "scheduleTimePicker",
                Location = new Point(50, 3),
                Size = new Size(100, 21),
                Format = DateTimePickerFormat.Time,
                ShowUpDown = true,
                Value = new DateTime(DateTime.Now.Year, DateTime.Now.Month, DateTime.Now.Day, 2, 0, 0)
            };

            panel.Controls.AddRange(new Control[] { timeLabel, timePicker });
        }

        private void CreateHistoryTab(TabPage tab)
        {
            tab.BackColor = Color.FromArgb(45, 45, 48);
            tab.Padding = new Padding(10);

            var mainPanel = new Panel
            {
                Dock = DockStyle.Fill,
                AutoScroll = true
            };

            // Filter Panel
            var filterPanel = new GroupBox
            {
                Text = "Filter Backup History",
                Location = new Point(10, 10),
                Size = new Size(1360, 80),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var dateRangeLabel = new Label
            {
                Text = "Date Range:",
                Location = new Point(15, 30),
                Size = new Size(80, 20),
                ForeColor = Color.White
            };

            var fromDatePicker = new DateTimePicker
            {
                Name = "fromDatePicker",
                Location = new Point(100, 28),
                Size = new Size(120, 21),
                Format = DateTimePickerFormat.Short,
                Value = DateTime.Now.AddDays(-30)
            };

            var toLabel = new Label
            {
                Text = "to",
                Location = new Point(230, 30),
                Size = new Size(20, 20),
                ForeColor = Color.White
            };

            var toDatePicker = new DateTimePicker
            {
                Name = "toDatePicker",
                Location = new Point(255, 28),
                Size = new Size(120, 21),
                Format = DateTimePickerFormat.Short,
                Value = DateTime.Now
            };

            var statusFilterLabel = new Label
            {
                Text = "Status:",
                Location = new Point(390, 30),
                Size = new Size(50, 20),
                ForeColor = Color.White
            };

            var statusFilterComboBox = new ComboBox
            {
                Name = "statusFilterComboBox",
                Location = new Point(445, 28),
                Size = new Size(100, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            statusFilterComboBox.Items.AddRange(new string[] { "All", "Success", "Failed", "Partial", "Cancelled" });
            statusFilterComboBox.SelectedIndex = 0;

            var providerFilterLabel = new Label
            {
                Text = "Provider:",
                Location = new Point(560, 30),
                Size = new Size(60, 20),
                ForeColor = Color.White
            };

            var providerFilterComboBox = new ComboBox
            {
                Name = "providerFilterComboBox",
                Location = new Point(625, 28),
                Size = new Size(120, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            providerFilterComboBox.Items.Add("All");

            var applyFilterButton = new Button
            {
                Text = "Apply Filter",
                Location = new Point(760, 26),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(0, 122, 204),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            applyFilterButton.Click += ApplyFilterButton_Click;

            var clearFilterButton = new Button
            {
                Text = "Clear",
                Location = new Point(850, 26),
                Size = new Size(60, 25),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            clearFilterButton.Click += ClearFilterButton_Click;

            filterPanel.Controls.AddRange(new Control[] {
                dateRangeLabel, fromDatePicker, toLabel, toDatePicker, 
                statusFilterLabel, statusFilterComboBox, providerFilterLabel, providerFilterComboBox,
                applyFilterButton, clearFilterButton
            });

            // History ListView
            var historyLabel = new Label
            {
                Text = "Backup History",
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(10, 100),
                AutoSize = true
            };

            var historyListView = new ListView
            {
                Name = "historyListView",
                Location = new Point(10, 125),
                Size = new Size(1360, 450),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };

            historyListView.Columns.AddRange(new ColumnHeader[]
            {
                new ColumnHeader { Text = "Date/Time", Width = 120 },
                new ColumnHeader { Text = "Task", Width = 120 },
                new ColumnHeader { Text = "Provider", Width = 100 },
                new ColumnHeader { Text = "Type", Width = 80 },
                new ColumnHeader { Text = "Size", Width = 80 },
                new ColumnHeader { Text = "Files", Width = 70 },
                new ColumnHeader { Text = "Duration", Width = 80 },
                new ColumnHeader { Text = "Speed", Width = 80 },
                new ColumnHeader { Text = "Status", Width = 80 },
                new ColumnHeader { Text = "Progress", Width = 80 },
                new ColumnHeader { Text = "Error Details", Width = 200 },
                new ColumnHeader { Text = "Actions", Width = 100 },
                new ColumnHeader { Text = "ID", Width = 80 }
            });
            historyListView.MouseClick += HistoryListView_MouseClick;

            // History Actions Panel
            var historyActionsPanel = new Panel
            {
                Location = new Point(10, 585),
                Size = new Size(1360, 40),
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var viewDetailsButton = new Button
            {
                Text = "View Details",
                Location = new Point(15, 8),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(0, 122, 204),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            viewDetailsButton.Click += ViewDetailsButton_Click;

            var retryBackupButton = new Button
            {
                Text = "Retry Backup",
                Location = new Point(125, 8),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(34, 139, 34),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            retryBackupButton.Click += RetryBackupButton_Click;

            var exportHistoryButton = new Button
            {
                Text = "Export History",
                Location = new Point(235, 8),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            exportHistoryButton.Click += ExportHistoryButton_Click;

            var deleteHistoryButton = new Button
            {
                Text = "Delete Entry",
                Location = new Point(345, 8),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(220, 20, 60),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            deleteHistoryButton.Click += DeleteHistoryButton_Click;

            historyActionsPanel.Controls.AddRange(new Control[] {
                viewDetailsButton, retryBackupButton, exportHistoryButton, deleteHistoryButton
            });

            mainPanel.Controls.AddRange(new Control[] { 
                filterPanel, historyLabel, historyListView, historyActionsPanel 
            });

            tab.Controls.Add(mainPanel);
        }

        private void CreateRestoreTab(TabPage tab)
        {
            tab.BackColor = Color.FromArgb(45, 45, 48);
            tab.Padding = new Padding(10);

            var mainPanel = new Panel
            {
                Dock = DockStyle.Fill,
                AutoScroll = true
            };

            // Restore Selection Panel
            var restorePanel = new GroupBox
            {
                Text = "Restore from Backup",
                Location = new Point(10, 10),
                Size = new Size(1360, 180),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var providerSelectLabel = new Label
            {
                Text = "Cloud Provider:",
                Location = new Point(15, 30),
                Size = new Size(100, 20),
                ForeColor = Color.White
            };

            var providerSelectComboBox = new ComboBox
            {
                Name = "restoreProviderComboBox",
                Location = new Point(120, 28),
                Size = new Size(200, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            providerSelectComboBox.SelectedIndexChanged += RestoreProviderComboBox_SelectedIndexChanged;

            var backupSelectLabel = new Label
            {
                Text = "Select Backup:",
                Location = new Point(15, 65),
                Size = new Size(100, 20),
                ForeColor = Color.White
            };

            var backupSelectComboBox = new ComboBox
            {
                Name = "backupSelectComboBox",
                Location = new Point(120, 63),
                Size = new Size(300, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };

            var browseBackupsButton = new Button
            {
                Text = "Browse",
                Location = new Point(430, 63),
                Size = new Size(80, 21),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            browseBackupsButton.Click += BrowseBackupsButton_Click;

            var restorePathLabel = new Label
            {
                Text = "Restore to Path:",
                Location = new Point(15, 100),
                Size = new Size(100, 20),
                ForeColor = Color.White
            };

            var restorePathTextBox = new TextBox
            {
                Name = "restorePathTextBox",
                Location = new Point(120, 98),
                Size = new Size(300, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "C:\\Restore\\"
            };

            var browseRestorePathButton = new Button
            {
                Text = "Browse",
                Location = new Point(430, 98),
                Size = new Size(80, 21),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            browseRestorePathButton.Click += BrowseRestorePathButton_Click;

            var overwriteCheckBox = new CheckBox
            {
                Name = "overwriteCheckBox",
                Text = "Overwrite existing files",
                Location = new Point(15, 135),
                Size = new Size(180, 20),
                ForeColor = Color.White,
                Checked = false
            };

            var verifyCheckBox = new CheckBox
            {
                Name = "verifyCheckBox",
                Text = "Verify after restore",
                Location = new Point(205, 135),
                Size = new Size(150, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var partialRestoreCheckBox = new CheckBox
            {
                Name = "partialRestoreCheckBox",
                Text = "Partial restore (select files)",
                Location = new Point(365, 135),
                Size = new Size(180, 20),
                ForeColor = Color.White,
                Checked = false
            };

            var startRestoreButton = new Button
            {
                Text = "Start Restore",
                Location = new Point(600, 63),
                Size = new Size(120, 35),
                BackColor = Color.FromArgb(34, 139, 34),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };
            startRestoreButton.Click += StartRestoreButton_Click;

            var previewRestoreButton = new Button
            {
                Text = "Preview Files",
                Location = new Point(730, 63),
                Size = new Size(100, 35),
                BackColor = Color.FromArgb(0, 122, 204),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            previewRestoreButton.Click += PreviewRestoreButton_Click;

            restorePanel.Controls.AddRange(new Control[] {
                providerSelectLabel, providerSelectComboBox, backupSelectLabel, backupSelectComboBox, browseBackupsButton,
                restorePathLabel, restorePathTextBox, browseRestorePathButton,
                overwriteCheckBox, verifyCheckBox, partialRestoreCheckBox,
                startRestoreButton, previewRestoreButton
            });

            // Available Backups ListView
            var availableBackupsLabel = new Label
            {
                Text = "Available Backups",
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(10, 200),
                AutoSize = true
            };

            var availableBackupsListView = new ListView
            {
                Name = "availableBackupsListView",
                Location = new Point(10, 225),
                Size = new Size(680, 350),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };

            availableBackupsListView.Columns.AddRange(new ColumnHeader[]
            {
                new ColumnHeader { Text = "Backup Name", Width = 150 },
                new ColumnHeader { Text = "Date", Width = 120 },
                new ColumnHeader { Text = "Size", Width = 80 },
                new ColumnHeader { Text = "Files", Width = 70 },
                new ColumnHeader { Text = "Type", Width = 80 },
                new ColumnHeader { Text = "Provider", Width = 100 },
                new ColumnHeader { Text = "Status", Width = 80 }
            });
            availableBackupsListView.SelectedIndexChanged += AvailableBackupsListView_SelectedIndexChanged;

            // Restore Progress Panel
            var restoreProgressPanel = new GroupBox
            {
                Text = "Restore Progress",
                Location = new Point(700, 200),
                Size = new Size(670, 375),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var currentFileLabel = new Label
            {
                Name = "currentFileLabel",
                Text = "Current File: None",
                Location = new Point(15, 30),
                Size = new Size(640, 20),
                ForeColor = Color.White
            };

            var overallProgressLabel = new Label
            {
                Text = "Overall Progress:",
                Location = new Point(15, 65),
                Size = new Size(100, 20),
                ForeColor = Color.White
            };

            var overallProgressBar = new ProgressBar
            {
                Name = "overallProgressBar",
                Location = new Point(120, 63),
                Size = new Size(400, 20),
                Style = ProgressBarStyle.Continuous
            };

            var overallProgressPercentLabel = new Label
            {
                Name = "overallProgressPercentLabel",
                Text = "0%",
                Location = new Point(530, 65),
                Size = new Size(40, 20),
                ForeColor = Color.White
            };

            var fileProgressLabel = new Label
            {
                Text = "File Progress:",
                Location = new Point(15, 100),
                Size = new Size(100, 20),
                ForeColor = Color.White
            };

            var fileProgressBar = new ProgressBar
            {
                Name = "fileProgressBar",
                Location = new Point(120, 98),
                Size = new Size(400, 20),
                Style = ProgressBarStyle.Continuous
            };

            var fileProgressPercentLabel = new Label
            {
                Name = "fileProgressPercentLabel",
                Text = "0%",
                Location = new Point(530, 100),
                Size = new Size(40, 20),
                ForeColor = Color.White
            };

            var speedLabel = new Label
            {
                Name = "restoreSpeedLabel",
                Text = "Speed: 0 MB/s",
                Location = new Point(15, 135),
                Size = new Size(150, 20),
                ForeColor = Color.LightBlue
            };

            var etaLabel = new Label
            {
                Name = "restoreETALabel",
                Text = "ETA: Unknown",
                Location = new Point(175, 135),
                Size = new Size(150, 20),
                ForeColor = Color.Orange
            };

            var restoreLogTextBox = new TextBox
            {
                Name = "restoreLogTextBox",
                Location = new Point(15, 170),
                Size = new Size(640, 150),
                Multiline = true,
                ScrollBars = ScrollBars.Vertical,
                ReadOnly = true,
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White,
                Font = new Font("Consolas", 8F)
            };

            var cancelRestoreButton = new Button
            {
                Name = "cancelRestoreButton",
                Text = "Cancel Restore",
                Location = new Point(15, 330),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(220, 20, 60),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Enabled = false
            };
            cancelRestoreButton.Click += CancelRestoreButton_Click;

            var pauseRestoreButton = new Button
            {
                Name = "pauseRestoreButton",
                Text = "Pause Restore",
                Location = new Point(125, 330),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(255, 165, 0),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Enabled = false
            };
            pauseRestoreButton.Click += PauseRestoreButton_Click;

            restoreProgressPanel.Controls.AddRange(new Control[] {
                currentFileLabel, overallProgressLabel, overallProgressBar, overallProgressPercentLabel,
                fileProgressLabel, fileProgressBar, fileProgressPercentLabel,
                speedLabel, etaLabel, restoreLogTextBox, cancelRestoreButton, pauseRestoreButton
            });

            mainPanel.Controls.AddRange(new Control[] { 
                restorePanel, availableBackupsLabel, availableBackupsListView, restoreProgressPanel 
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

            // General Settings Panel
            var generalPanel = new GroupBox
            {
                Text = "General Settings",
                Location = new Point(10, 10),
                Size = new Size(650, 250),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var encryptionEnabledCheckBox = new CheckBox
            {
                Name = "encryptionEnabledCheckBox",
                Text = "Enable Encryption by Default",
                Location = new Point(15, 30),
                Size = new Size(200, 20),
                ForeColor = Color.White,
                Checked = _encryptionEnabled
            };

            var compressionEnabledCheckBox = new CheckBox
            {
                Name = "compressionEnabledCheckBox",
                Text = "Enable Compression by Default",
                Location = new Point(15, 60),
                Size = new Size(200, 20),
                ForeColor = Color.White,
                Checked = _compressionEnabled
            };

            var incrementalBackupCheckBox = new CheckBox
            {
                Name = "incrementalBackupCheckBox",
                Text = "Enable Incremental Backups",
                Location = new Point(15, 90),
                Size = new Size(200, 20),
                ForeColor = Color.White,
                Checked = _incrementalBackupEnabled
            };

            var maxBackupSizeLabel = new Label
            {
                Text = "Max Backup Size (MB):",
                Location = new Point(15, 125),
                Size = new Size(140, 20),
                ForeColor = Color.White
            };

            var maxBackupSizeNumeric = new NumericUpDown
            {
                Name = "maxBackupSizeNumeric",
                Location = new Point(160, 123),
                Size = new Size(100, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 100,
                Maximum = 100000,
                Value = _maxBackupSizeMB
            };

            var retentionDaysLabel = new Label
            {
                Text = "Retention Period (Days):",
                Location = new Point(15, 160),
                Size = new Size(140, 20),
                ForeColor = Color.White
            };

            var retentionDaysNumeric = new NumericUpDown
            {
                Name = "retentionDaysNumeric",
                Location = new Point(160, 158),
                Size = new Size(100, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 3650,
                Value = _retentionDays
            };

            var maxRetriesLabel = new Label
            {
                Text = "Max Retry Attempts:",
                Location = new Point(15, 195),
                Size = new Size(130, 20),
                ForeColor = Color.White
            };

            var maxRetriesSettingsNumeric = new NumericUpDown
            {
                Name = "maxRetriesSettingsNumeric",
                Location = new Point(150, 193),
                Size = new Size(60, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 10,
                Value = _maxRetries
            };

            generalPanel.Controls.AddRange(new Control[] {
                encryptionEnabledCheckBox, compressionEnabledCheckBox, incrementalBackupCheckBox,
                maxBackupSizeLabel, maxBackupSizeNumeric, retentionDaysLabel, retentionDaysNumeric,
                maxRetriesLabel, maxRetriesSettingsNumeric
            });

            // Performance Settings Panel
            var performancePanel = new GroupBox
            {
                Text = "Performance Settings",
                Location = new Point(670, 10),
                Size = new Size(700, 250),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var bandwidthLimitLabel = new Label
            {
                Text = "Bandwidth Limit (KB/s):",
                Location = new Point(15, 30),
                Size = new Size(140, 20),
                ForeColor = Color.White
            };

            var bandwidthLimitNumeric = new NumericUpDown
            {
                Name = "bandwidthLimitNumeric",
                Location = new Point(160, 28),
                Size = new Size(100, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 0,
                Maximum = 100000,
                Value = _bandwidthLimitKbps
            };

            var bandwidthHelpLabel = new Label
            {
                Text = "(0 = Unlimited)",
                Location = new Point(270, 30),
                Size = new Size(100, 20),
                ForeColor = Color.Silver,
                Font = new Font("Segoe UI", 8F)
            };

            var parallelUploadsLabel = new Label
            {
                Text = "Parallel Upload Threads:",
                Location = new Point(15, 65),
                Size = new Size(140, 20),
                ForeColor = Color.White
            };

            var parallelUploadsNumeric = new NumericUpDown
            {
                Name = "parallelUploadsNumeric",
                Location = new Point(160, 63),
                Size = new Size(60, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 10,
                Value = 3
            };

            var chunkSizeLabel = new Label
            {
                Text = "Upload Chunk Size (MB):",
                Location = new Point(15, 100),
                Size = new Size(140, 20),
                ForeColor = Color.White
            };

            var chunkSizeNumeric = new NumericUpDown
            {
                Name = "chunkSizeNumeric",
                Location = new Point(160, 98),
                Size = new Size(80, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 100,
                Value = 10
            };

            var timeoutLabel = new Label
            {
                Text = "Connection Timeout (sec):",
                Location = new Point(15, 135),
                Size = new Size(140, 20),
                ForeColor = Color.White
            };

            var timeoutNumeric = new NumericUpDown
            {
                Name = "timeoutNumeric",
                Location = new Point(160, 133),
                Size = new Size(80, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Minimum = 30,
                Maximum = 600,
                Value = 120
            };

            performancePanel.Controls.AddRange(new Control[] {
                bandwidthLimitLabel, bandwidthLimitNumeric, bandwidthHelpLabel,
                parallelUploadsLabel, parallelUploadsNumeric, chunkSizeLabel, chunkSizeNumeric,
                timeoutLabel, timeoutNumeric
            });

            // Notification Settings Panel
            var notificationPanel = new GroupBox
            {
                Text = "Notification Settings",
                Location = new Point(10, 270),
                Size = new Size(650, 180),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var emailNotificationsCheckBox = new CheckBox
            {
                Name = "emailNotificationsCheckBox",
                Text = "Email Notifications",
                Location = new Point(15, 30),
                Size = new Size(150, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var emailAddressLabel = new Label
            {
                Text = "Email Address:",
                Location = new Point(15, 65),
                Size = new Size(90, 20),
                ForeColor = Color.White
            };

            var emailAddressTextBox = new TextBox
            {
                Name = "emailAddressTextBox",
                Location = new Point(110, 63),
                Size = new Size(200, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "admin@domain.com"
            };

            var notifyOnSuccessCheckBox = new CheckBox
            {
                Name = "notifyOnSuccessCheckBox",
                Text = "Notify on Success",
                Location = new Point(15, 100),
                Size = new Size(150, 20),
                ForeColor = Color.White,
                Checked = false
            };

            var notifyOnFailureCheckBox = new CheckBox
            {
                Name = "notifyOnFailureCheckBox",
                Text = "Notify on Failure",
                Location = new Point(175, 100),
                Size = new Size(150, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var webhookUrlLabel = new Label
            {
                Text = "Webhook URL:",
                Location = new Point(15, 135),
                Size = new Size(90, 20),
                ForeColor = Color.White
            };

            var webhookUrlTextBox = new TextBox
            {
                Name = "webhookUrlTextBox",
                Location = new Point(110, 133),
                Size = new Size(300, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                PlaceholderText = "https://hooks.slack.com/..."
            };

            notificationPanel.Controls.AddRange(new Control[] {
                emailNotificationsCheckBox, emailAddressLabel, emailAddressTextBox,
                notifyOnSuccessCheckBox, notifyOnFailureCheckBox, webhookUrlLabel, webhookUrlTextBox
            });

            // Security Settings Panel
            var securityPanel = new GroupBox
            {
                Text = "Security Settings",
                Location = new Point(670, 270),
                Size = new Size(700, 180),
                ForeColor = Color.White,
                BackColor = Color.FromArgb(60, 60, 60)
            };

            var encryptionKeyLabel = new Label
            {
                Text = "Encryption Key:",
                Location = new Point(15, 30),
                Size = new Size(100, 20),
                ForeColor = Color.White
            };

            var encryptionKeyTextBox = new TextBox
            {
                Name = "encryptionKeyTextBox",
                Location = new Point(120, 28),
                Size = new Size(200, 21),
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                UseSystemPasswordChar = true,
                PlaceholderText = "Enter encryption key"
            };

            var generateKeyButton = new Button
            {
                Text = "Generate",
                Location = new Point(330, 28),
                Size = new Size(80, 21),
                BackColor = Color.FromArgb(0, 122, 204),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            generateKeyButton.Click += GenerateKeyButton_Click;

            var encryptionMethodLabel = new Label
            {
                Text = "Encryption Method:",
                Location = new Point(15, 65),
                Size = new Size(120, 20),
                ForeColor = Color.White
            };

            var encryptionMethodComboBox = new ComboBox
            {
                Name = "encryptionMethodComboBox",
                Location = new Point(140, 63),
                Size = new Size(120, 21),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            encryptionMethodComboBox.Items.AddRange(new string[] { "AES-256", "AES-192", "AES-128" });
            encryptionMethodComboBox.SelectedIndex = 0;

            var verifyIntegrityCheckBox = new CheckBox
            {
                Name = "verifyIntegrityCheckBox",
                Text = "Verify File Integrity",
                Location = new Point(15, 100),
                Size = new Size(150, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var logSecurityEventsCheckBox = new CheckBox
            {
                Name = "logSecurityEventsCheckBox",
                Text = "Log Security Events",
                Location = new Point(175, 100),
                Size = new Size(150, 20),
                ForeColor = Color.White,
                Checked = true
            };

            securityPanel.Controls.AddRange(new Control[] {
                encryptionKeyLabel, encryptionKeyTextBox, generateKeyButton,
                encryptionMethodLabel, encryptionMethodComboBox,
                verifyIntegrityCheckBox, logSecurityEventsCheckBox
            });

            // Settings Actions Panel
            var settingsActionsPanel = new Panel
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
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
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

            var exportSettingsButton = new Button
            {
                Text = "Export Settings",
                Location = new Point(275, 15),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            exportSettingsButton.Click += ExportSettingsButton_Click;

            var importSettingsButton = new Button
            {
                Text = "Import Settings",
                Location = new Point(405, 15),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(75, 0, 130),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            importSettingsButton.Click += ImportSettingsButton_Click;

            settingsActionsPanel.Controls.AddRange(new Control[] {
                saveSettingsButton, resetSettingsButton, exportSettingsButton, importSettingsButton
            });

            mainPanel.Controls.AddRange(new Control[] { 
                generalPanel, performancePanel, notificationPanel, securityPanel, settingsActionsPanel 
            });

            tab.Controls.Add(mainPanel);
        }

        private void InitializeBackupSystem()
        {
            _backupQueue = new ConcurrentQueue<BackupJob>();
            _cloudProviders = new ConcurrentDictionary<string, CloudProvider>();
            _activeTasks = new ConcurrentDictionary<string, BackupTask>();
            _scheduledBackups = new List<BackupSchedule>();
            _backupHistory = new List<BackupHistory>();
            
            LoadConfiguration();
            InitializeDefaultProviders();
            LoadBackupHistory();
        }

        private void LoadConfiguration()
        {
            try
            {
                string configPath = Path.Combine(AppDomain.CurrentDomain.BaseDirectory, "config", "backup_config.json");
                if (File.Exists(configPath))
                {
                    string configJson = File.ReadAllText(configPath);
                    _config = JsonConvert.DeserializeObject<BackupConfiguration>(configJson);
                    
                    _encryptionEnabled = _config?.EncryptionEnabled ?? true;
                    _compressionEnabled = _config?.CompressionEnabled ?? true;
                    _maxRetries = _config?.MaxRetries ?? 3;
                    _maxBackupSizeMB = _config?.MaxBackupSizeMB ?? 1024;
                    _retentionDays = _config?.RetentionDays ?? 30;
                    _incrementalBackupEnabled = _config?.IncrementalBackupEnabled ?? true;
                    _bandwidthLimitKbps = _config?.BandwidthLimitKbps ?? 0;
                }
                else
                {
                    _config = new BackupConfiguration();
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Configuration yüklenirken hata: {ex.Message}", "Uyarı", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                _config = new BackupConfiguration();
            }
        }

        private void InitializeDefaultProviders()
        {
            // This would typically load from saved configuration
            // For demo purposes, we'll create some sample providers
        }

        private void LoadBackupHistory()
        {
            try
            {
                string historyPath = Path.Combine(AppDomain.CurrentDomain.BaseDirectory, "data", "backup_history.json");
                if (File.Exists(historyPath))
                {
                    string historyJson = File.ReadAllText(historyPath);
                    _backupHistory = JsonConvert.DeserializeObject<List<BackupHistory>>(historyJson) ?? new List<BackupHistory>();
                }
            }
            catch (Exception ex)
            {
                LogMessage($"Backup history yüklenirken hata: {ex.Message}");
                _backupHistory = new List<BackupHistory>();
            }
        }

        private void StartMonitoring()
        {
            _backupSchedulerTimer = new System.Windows.Forms.Timer();
            _backupSchedulerTimer.Interval = 60000; // Check every minute
            _backupSchedulerTimer.Tick += BackupSchedulerTimer_Tick;
            _backupSchedulerTimer.Start();

            _syncMonitorTimer = new System.Windows.Forms.Timer();
            _syncMonitorTimer.Interval = 5000; // Update every 5 seconds
            _syncMonitorTimer.Tick += SyncMonitorTimer_Tick;
            _syncMonitorTimer.Start();

            _statusUpdateTimer = new System.Windows.Forms.Timer();
            _statusUpdateTimer.Interval = 2000; // Update status every 2 seconds
            _statusUpdateTimer.Tick += StatusUpdateTimer_Tick;
            _statusUpdateTimer.Start();
        }

        private void BackupSchedulerTimer_Tick(object sender, EventArgs e)
        {
            try
            {
                CheckScheduledBackups();
                ProcessBackupQueue();
            }
            catch (Exception ex)
            {
                LogMessage($"Scheduler error: {ex.Message}");
            }
        }

        private void SyncMonitorTimer_Tick(object sender, EventArgs e)
        {
            try
            {
                UpdateActiveTasksDisplay();
                UpdateRecentActivityDisplay();
            }
            catch (Exception ex)
            {
                LogMessage($"Sync monitor error: {ex.Message}");
            }
        }

        private void StatusUpdateTimer_Tick(object sender, EventArgs e)
        {
            try
            {
                UpdateStatisticsDisplay();
                UpdateMainStatus();
            }
            catch (Exception ex)
            {
                LogMessage($"Status update error: {ex.Message}");
            }
        }

        #region Event Handlers (akan bölümde devam edecek)

        private void BackupNowButton_Click(object sender, EventArgs e)
        {
            // Immediate backup functionality
            MessageBox.Show("Hemen yedekleme başlatılıyor...", "Bilgi", 
                MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void SyncAllButton_Click(object sender, EventArgs e)
        {
            // Sync all providers
            MessageBox.Show("Tüm sağlayıcılar senkronize ediliyor...", "Bilgi", 
                MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void TestConnectionsButton_Click(object sender, EventArgs e)
        {
            // Test all provider connections
            Task.Run(() => TestAllProviderConnections());
        }

        private async void TestAllProviderConnections()
        {
            foreach (var provider in _cloudProviders.Values)
            {
                try
                {
                    var result = await TestProviderConnection(provider);
                    LogMessage($"Provider {provider.Name}: {(result ? "SUCCESS" : "FAILED")}");
                }
                catch (Exception ex)
                {
                    LogMessage($"Provider {provider.Name} test error: {ex.Message}");
                }
            }
        }

        private async Task<bool> TestProviderConnection(CloudProvider provider)
        {
            // Simulate connection test
            await Task.Delay(1000);
            return new Random().NextDouble() > 0.1; // 90% success rate
        }

        private void CleanupButton_Click(object sender, EventArgs e)
        {
            // Cleanup old backups
            var result = MessageBox.Show("Eski yedekler temizlensin mi?", "Onay", 
                MessageBoxButtons.YesNo, MessageBoxIcon.Question);
            
            if (result == DialogResult.Yes)
            {
                Task.Run(() => PerformCleanup());
            }
        }

        private void PerformCleanup()
        {
            try
            {
                var cutoffDate = DateTime.Now.AddDays(-_retentionDays);
                var oldBackups = _backupHistory.Where(h => h.StartTime < cutoffDate).ToList();
                
                foreach (var backup in oldBackups)
                {
                    // Delete old backup files and remove from history
                    _backupHistory.Remove(backup);
                }
                
                LogMessage($"Cleanup completed: {oldBackups.Count} old backups removed");
            }
            catch (Exception ex)
            {
                LogMessage($"Cleanup error: {ex.Message}");
            }
        }

        private void PauseResumeButton_Click(object sender, EventArgs e)
        {
            var button = sender as Button;
            if (button.Text == "Pause All")
            {
                PauseAllOperations();
                button.Text = "Resume All";
                button.BackColor = Color.FromArgb(34, 139, 34);
            }
            else
            {
                ResumeAllOperations();
                button.Text = "Pause All";
                button.BackColor = Color.FromArgb(128, 128, 128);
            }
        }

        private void PauseAllOperations()
        {
            foreach (var task in _activeTasks.Values)
            {
                task.Status = "Paused";
            }
            LogMessage("All operations paused");
        }

        private void ResumeAllOperations()
        {
            foreach (var task in _activeTasks.Values)
            {
                if (task.Status == "Paused")
                {
                    task.Status = "Running";
                }
            }
            LogMessage("All operations resumed");
        }

        #endregion

        #region Helper Methods

        private void CheckScheduledBackups()
        {
            var now = DateTime.Now;
            var dueSchedules = _scheduledBackups.Where(s => 
                s.Enabled && 
                s.NextRun <= now && 
                s.Status != "Running"
            ).ToList();

            foreach (var schedule in dueSchedules)
            {
                try
                {
                    StartScheduledBackup(schedule);
                    schedule.NextRun = CalculateNextRun(schedule);
                    schedule.LastRun = now;
                    schedule.RunCount++;
                }
                catch (Exception ex)
                {
                    LogMessage($"Scheduled backup error for {schedule.Name}: {ex.Message}");
                }
            }
        }

        private void StartScheduledBackup(BackupSchedule schedule)
        {
            var backupJob = new BackupJob
            {
                Id = Guid.NewGuid().ToString(),
                ScheduleId = schedule.Id,
                TaskName = schedule.TaskName,
                Priority = "Normal",
                CreatedAt = DateTime.Now,
                Status = "Queued"
            };

            _backupQueue.Enqueue(backupJob);
            LogMessage($"Scheduled backup queued: {schedule.Name}");
        }

        private DateTime CalculateNextRun(BackupSchedule schedule)
        {
            switch (schedule.ScheduleType)
            {
                case "Daily":
                    return DateTime.Now.Date.AddDays(1).Add(schedule.Time.TimeOfDay);
                case "Weekly":
                    return DateTime.Now.AddDays(7);
                case "Monthly":
                    return DateTime.Now.AddMonths(1);
                default:
                    return DateTime.Now.AddDays(1);
            }
        }

        private void ProcessBackupQueue()
        {
            if (_backupQueue.TryDequeue(out BackupJob job))
            {
                Task.Run(() => ExecuteBackupJob(job));
            }
        }

        private async Task ExecuteBackupJob(BackupJob job)
        {
            var backupTask = new BackupTask
            {
                Id = job.Id,
                Name = job.TaskName,
                Status = "Running",
                StartTime = DateTime.Now,
                Progress = 0
            };

            _activeTasks[job.Id] = backupTask;

            try
            {
                // Simulate backup execution
                for (int i = 0; i <= 100; i += 10)
                {
                    backupTask.Progress = i;
                    await Task.Delay(500);
                    
                    if (backupTask.Status == "Cancelled")
                        break;
                }

                if (backupTask.Status != "Cancelled")
                {
                    backupTask.Status = "Completed";
                    backupTask.EndTime = DateTime.Now;
                    _successfulBackups++;
                    
                    RecordBackupHistory(backupTask, "Success");
                    LogMessage($"Backup completed successfully: {job.TaskName}");
                }
            }
            catch (Exception ex)
            {
                backupTask.Status = "Failed";
                backupTask.EndTime = DateTime.Now;
                backupTask.ErrorMessage = ex.Message;
                _failedBackups++;
                
                RecordBackupHistory(backupTask, "Failed");
                LogMessage($"Backup failed: {job.TaskName} - {ex.Message}");
            }
            finally
            {
                // Remove from active tasks after a delay
                Task.Delay(5000).ContinueWith(_ => _activeTasks.TryRemove(job.Id, out BackupTask removedTask));
            }
        }

        private void RecordBackupHistory(BackupTask task, string status)
        {
            var historyEntry = new BackupHistory
            {
                Id = task.Id,
                TaskName = task.Name,
                StartTime = task.StartTime,
                EndTime = task.EndTime ?? DateTime.Now,
                Duration = task.EndTime.HasValue ? task.EndTime.Value - task.StartTime : TimeSpan.Zero,
                Status = status,
                ErrorMessage = task.ErrorMessage,
                FilesProcessed = new Random().Next(100, 1000), // Simulated
                TotalSize = new Random().Next(10, 1000) * 1024 * 1024 // Simulated
            };

            _backupHistory.Insert(0, historyEntry);
            
            // Keep only last 1000 entries
            if (_backupHistory.Count > 1000)
            {
                _backupHistory.RemoveAt(_backupHistory.Count - 1);
            }
        }

        private void UpdateStatisticsDisplay()
        {
            this.Invoke(new Action(() =>
            {
                var totalBackupsLabel = this.Controls.Find("totalBackupsLabel", true).FirstOrDefault() as Label;
                if (totalBackupsLabel != null)
                    totalBackupsLabel.Text = $"Total Backups: {_backupHistory.Count:N0}";

                var successfulBackupsLabel = this.Controls.Find("successfulBackupsLabel", true).FirstOrDefault() as Label;
                if (successfulBackupsLabel != null)
                    successfulBackupsLabel.Text = $"Successful: {_successfulBackups:N0}";

                var failedBackupsLabel = this.Controls.Find("failedBackupsLabel", true).FirstOrDefault() as Label;
                if (failedBackupsLabel != null)
                    failedBackupsLabel.Text = $"Failed: {_failedBackups:N0}";

                var totalSizeLabel = this.Controls.Find("totalSizeLabel", true).FirstOrDefault() as Label;
                if (totalSizeLabel != null)
                    totalSizeLabel.Text = $"Total Size: {_totalBackupSize / (1024 * 1024):N0} MB";

                var activeProvidersLabel = this.Controls.Find("activeProvidersLabel", true).FirstOrDefault() as Label;
                if (activeProvidersLabel != null)
                    activeProvidersLabel.Text = $"Active Providers: {_cloudProviders.Count(p => p.Value.Status == "Active"):N0}";

                var nextScheduledLabel = this.Controls.Find("nextScheduledLabel", true).FirstOrDefault() as Label;
                if (nextScheduledLabel != null)
                {
                    var nextSchedule = _scheduledBackups.Where(s => s.Enabled).OrderBy(s => s.NextRun).FirstOrDefault();
                    nextScheduledLabel.Text = nextSchedule != null ? 
                        $"Next Scheduled: {nextSchedule.NextRun:yyyy-MM-dd HH:mm}" : "Next Scheduled: Never";
                }
            }));
        }

        private void UpdateMainStatus()
        {
            this.Invoke(new Action(() =>
            {
                var mainStatusLabel = this.Controls.Find("mainStatusLabel", true).FirstOrDefault() as Label;
                var lastBackupLabel = this.Controls.Find("lastBackupLabel", true).FirstOrDefault() as Label;

                if (mainStatusLabel != null)
                {
                    if (_activeTasks.Any())
                    {
                        mainStatusLabel.Text = "Backup Status: ACTIVE";
                        mainStatusLabel.ForeColor = Color.Orange;
                    }
                    else
                    {
                        mainStatusLabel.Text = "Backup Status: READY";
                        mainStatusLabel.ForeColor = Color.LimeGreen;
                    }
                }

                if (lastBackupLabel != null)
                {
                    var lastBackup = _backupHistory.OrderByDescending(h => h.EndTime).FirstOrDefault();
                    lastBackupLabel.Text = lastBackup != null ? 
                        $"Last Backup: {lastBackup.EndTime:yyyy-MM-dd HH:mm}" : "Last Backup: Never";
                }
            }));
        }

        private void UpdateActiveTasksDisplay()
        {
            this.Invoke(new Action(() =>
            {
                var activeTasksListView = this.Controls.Find("activeTasksListView", true).FirstOrDefault() as ListView;
                if (activeTasksListView != null)
                {
                    activeTasksListView.Items.Clear();

                    foreach (var task in _activeTasks.Values)
                    {
                        var item = new ListViewItem(task.Id.Substring(0, 8));
                        item.SubItems.Add(task.BackupType ?? "Full");
                        item.SubItems.Add(task.SourcePath ?? "Unknown");
                        item.SubItems.Add(task.DestinationProvider ?? "Unknown");
                        item.SubItems.Add($"{task.Progress}%");
                        item.SubItems.Add(task.Status);
                        item.SubItems.Add(task.StartTime.ToString("HH:mm:ss"));
                        
                        // Calculate ETA
                        var elapsed = DateTime.Now - task.StartTime;
                        if (task.Progress > 0 && task.Progress < 100)
                        {
                            var eta = TimeSpan.FromMilliseconds(elapsed.TotalMilliseconds * (100 - task.Progress) / task.Progress);
                            item.SubItems.Add($"{eta.TotalMinutes:F0}m");
                        }
                        else
                        {
                            item.SubItems.Add("-");
                        }

                        activeTasksListView.Items.Add(item);
                    }
                }
            }));
        }

        private void UpdateRecentActivityDisplay()
        {
            this.Invoke(new Action(() =>
            {
                var recentActivityListView = this.Controls.Find("recentActivityListView", true).FirstOrDefault() as ListView;
                if (recentActivityListView != null)
                {
                    recentActivityListView.Items.Clear();

                    var recentActivity = _backupHistory
                        .Where(h => h.EndTime > DateTime.Now.AddHours(-24))
                        .OrderByDescending(h => h.EndTime)
                        .Take(20);

                    foreach (var activity in recentActivity)
                    {
                        var item = new ListViewItem(activity.EndTime.ToString("HH:mm:ss"));
                        item.SubItems.Add("Backup");
                        item.SubItems.Add(activity.Provider ?? "Unknown");
                        item.SubItems.Add($"{activity.TotalSize / (1024 * 1024):F1} MB");
                        item.SubItems.Add($"{activity.Duration.TotalMinutes:F1}m");
                        item.SubItems.Add(activity.Status);
                        item.SubItems.Add(activity.TaskName);

                        // Color code by status
                        switch (activity.Status)
                        {
                            case "Success":
                                item.ForeColor = Color.LimeGreen;
                                break;
                            case "Failed":
                                item.ForeColor = Color.Red;
                                break;
                            case "Partial":
                                item.ForeColor = Color.Orange;
                                break;
                        }

                        recentActivityListView.Items.Add(item);
                    }
                }
            }));
        }

        private void LogMessage(string message)
        {
            Console.WriteLine($"[{DateTime.Now:yyyy-MM-dd HH:mm:ss}] {message}");
            
            // Also log to file if needed
            try
            {
                var logPath = Path.Combine(AppDomain.CurrentDomain.BaseDirectory, "logs", "backup.log");
                Directory.CreateDirectory(Path.GetDirectoryName(logPath));
                File.AppendAllText(logPath, $"[{DateTime.Now:yyyy-MM-dd HH:mm:ss}] {message}{Environment.NewLine}");
            }
            catch (Exception ex)
            {
                Console.WriteLine($"Logging error: {ex.Message}");
            }
        }

        protected override void OnFormClosing(FormClosingEventArgs e)
        {
            _backupSchedulerTimer?.Stop();
            _syncMonitorTimer?.Stop();
            _statusUpdateTimer?.Stop();
            
            SaveConfiguration();
            SaveBackupHistory();
            
            base.OnFormClosing(e);
        }

        private void SaveConfiguration()
        {
            try
            {
                var configPath = Path.Combine(AppDomain.CurrentDomain.BaseDirectory, "config");
                if (!Directory.Exists(configPath))
                {
                    Directory.CreateDirectory(configPath);
                }

                _config.EncryptionEnabled = _encryptionEnabled;
                _config.CompressionEnabled = _compressionEnabled;
                _config.MaxRetries = _maxRetries;
                _config.MaxBackupSizeMB = _maxBackupSizeMB;
                _config.RetentionDays = _retentionDays;
                _config.IncrementalBackupEnabled = _incrementalBackupEnabled;
                _config.BandwidthLimitKbps = _bandwidthLimitKbps;

                var configJson = JsonConvert.SerializeObject(_config, Formatting.Indented);
                File.WriteAllText(Path.Combine(configPath, "backup_config.json"), configJson);
            }
            catch (Exception ex)
            {
                LogMessage($"Configuration save error: {ex.Message}");
            }
        }

        private void SaveBackupHistory()
        {
            try
            {
                var dataPath = Path.Combine(AppDomain.CurrentDomain.BaseDirectory, "data");
                if (!Directory.Exists(dataPath))
                {
                    Directory.CreateDirectory(dataPath);
                }

                var historyJson = JsonConvert.SerializeObject(_backupHistory, Formatting.Indented);
                File.WriteAllText(Path.Combine(dataPath, "backup_history.json"), historyJson);
            }
            catch (Exception ex)
            {
                LogMessage($"History save error: {ex.Message}");
            }
        }

        #endregion

        // Placeholder event handlers - will be implemented in continuation
        private void ProviderTypeComboBox_SelectedIndexChanged(object sender, EventArgs e) { }
        private void AddProviderButton_Click(object sender, EventArgs e) { }
        private void TestProviderButton_Click(object sender, EventArgs e) { }
        private void ProvidersListView_MouseClick(object sender, MouseEventArgs e) { }
        private void EnableProviderButton_Click(object sender, EventArgs e) { }
        private void DisableProviderButton_Click(object sender, EventArgs e) { }
        private void RemoveProviderButton_Click(object sender, EventArgs e) { }
        private void RefreshProvidersButton_Click(object sender, EventArgs e) { }
        private void BrowseFolderButton_Click(object sender, EventArgs e) { }
        private void CreateTaskButton_Click(object sender, EventArgs e) { }
        private void ValidateTaskButton_Click(object sender, EventArgs e) { }
        private void TasksListView_MouseClick(object sender, MouseEventArgs e) { }
        private void RunTaskButton_Click(object sender, EventArgs e) { }
        private void PauseTaskButton_Click(object sender, EventArgs e) { }
        private void EditTaskButton_Click(object sender, EventArgs e) { }
        private void DeleteTaskButton_Click(object sender, EventArgs e) { }
        private void ScheduleTypeComboBox_SelectedIndexChanged(object sender, EventArgs e) { }
        private void CreateScheduleButton_Click(object sender, EventArgs e) { }
        private void TestScheduleButton_Click(object sender, EventArgs e) { }
        private void SchedulesListView_MouseClick(object sender, MouseEventArgs e) { }
        private void EnableScheduleButton_Click(object sender, EventArgs e) { }
        private void DisableScheduleButton_Click(object sender, EventArgs e) { }
        private void DeleteScheduleButton_Click(object sender, EventArgs e) { }
        private void ApplyFilterButton_Click(object sender, EventArgs e) { }
        private void ClearFilterButton_Click(object sender, EventArgs e) { }
        private void HistoryListView_MouseClick(object sender, MouseEventArgs e) { }
        private void ViewDetailsButton_Click(object sender, EventArgs e) { }
        private void RetryBackupButton_Click(object sender, EventArgs e) { }
        private void ExportHistoryButton_Click(object sender, EventArgs e) { }
        private void DeleteHistoryButton_Click(object sender, EventArgs e) { }
        private void RestoreProviderComboBox_SelectedIndexChanged(object sender, EventArgs e) { }
        private void BrowseBackupsButton_Click(object sender, EventArgs e) { }
        private void BrowseRestorePathButton_Click(object sender, EventArgs e) { }
        private void StartRestoreButton_Click(object sender, EventArgs e) { }
        private void PreviewRestoreButton_Click(object sender, EventArgs e) { }
        private void AvailableBackupsListView_SelectedIndexChanged(object sender, EventArgs e) { }
        private void CancelRestoreButton_Click(object sender, EventArgs e) { }
        private void PauseRestoreButton_Click(object sender, EventArgs e) { }
        private void GenerateKeyButton_Click(object sender, EventArgs e) { }
        private void SaveSettingsButton_Click(object sender, EventArgs e) { }
        private void ResetSettingsButton_Click(object sender, EventArgs e) { }
        private void ExportSettingsButton_Click(object sender, EventArgs e) { }
        private void ImportSettingsButton_Click(object sender, EventArgs e) { }

        private void ProgressChart_Paint(object sender, PaintEventArgs e)
        {
            var panel = sender as Panel;
            if (panel == null) return;

            var g = e.Graphics;
            g.SmoothingMode = System.Drawing.Drawing2D.SmoothingMode.AntiAlias;

            // Chart area
            var chartRect = new Rectangle(50, 40, panel.Width - 80, panel.Height - 80);
            
            // Draw grid lines
            using (var gridPen = new Pen(Color.Gray, 1))
            {
                // Horizontal grid lines
                for (int i = 0; i <= 10; i++)
                {
                    int y = chartRect.Top + (chartRect.Height * i / 10);
                    g.DrawLine(gridPen, chartRect.Left, y, chartRect.Right, y);
                }
                
                // Vertical grid lines
                for (int i = 0; i <= 12; i++)
                {
                    int x = chartRect.Left + (chartRect.Width * i / 12);
                    g.DrawLine(gridPen, x, chartRect.Top, x, chartRect.Bottom);
                }
            }

            // Draw sample data bars (backup sizes)
            using (var barBrush = new SolidBrush(Color.SteelBlue))
            {
                var random = new Random(DateTime.Now.Day);
                for (int i = 0; i < 12; i++)
                {
                    var height = random.Next(20, chartRect.Height - 20);
                    var x = chartRect.Left + (chartRect.Width * i / 12) + 5;
                    var width = chartRect.Width / 12 - 10;
                    
                    g.FillRectangle(barBrush, x, chartRect.Bottom - height, width, height);
                }
            }

            // Draw success rate line
            using (var linePen = new Pen(Color.LimeGreen, 3))
            {
                var points = new List<Point>();
                var random = new Random(42);
                for (int i = 0; i <= 12; i++)
                {
                    var x = chartRect.Left + (chartRect.Width * i / 12);
                    var successRate = 0.8 + (random.NextDouble() * 0.2); // 80-100% success rate
                    var y = chartRect.Bottom - (int)(chartRect.Height * successRate);
                    points.Add(new Point(x, y));
                }
                
                if (points.Count > 1)
                {
                    g.DrawLines(linePen, points.ToArray());
                }
            }

            // Draw axis labels
            using (var labelBrush = new SolidBrush(Color.White))
            using (var labelFont = new Font("Segoe UI", 8F))
            {
                // Y-axis labels (left side - backup size)
                for (int i = 0; i <= 10; i++)
                {
                    var y = chartRect.Top + (chartRect.Height * i / 10);
                    var value = (10 - i) * 100; // 0-1000 MB
                    g.DrawString($"{value}MB", labelFont, labelBrush, 5, y - 8);
                }
                
                // X-axis labels (months)
                string[] months = { "Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec" };
                for (int i = 0; i < 12; i++)
                {
                    var x = chartRect.Left + (chartRect.Width * i / 12);
                    g.DrawString(months[i], labelFont, labelBrush, x - 10, chartRect.Bottom + 10);
                }
            }

            // Draw legends
            using (var legendBrush = new SolidBrush(Color.White))
            using (var legendFont = new Font("Segoe UI", 8F))
            {
                // Backup Size legend
                g.FillRectangle(new SolidBrush(Color.SteelBlue), panel.Width - 150, 50, 15, 10);
                g.DrawString("Backup Size (MB)", legendFont, legendBrush, panel.Width - 130, 48);
                
                // Success Rate legend
                g.DrawLine(new Pen(Color.LimeGreen, 3), panel.Width - 150, 70, panel.Width - 135, 70);
                g.DrawString("Success Rate (%)", legendFont, legendBrush, panel.Width - 130, 65);
            }
        }
    }

    #region Data Models

    public class BackupJob
    {
        public string Id { get; set; }
        public string ScheduleId { get; set; }
        public string TaskName { get; set; }
        public string Priority { get; set; }
        public DateTime CreatedAt { get; set; }
        public string Status { get; set; }
        public Dictionary<string, object> Parameters { get; set; } = new Dictionary<string, object>();
    }

    public class CloudProvider
    {
        public string Id { get; set; }
        public string Name { get; set; }
        public string Type { get; set; } // AWS S3, Google Cloud, Azure Blob, etc.
        public string Status { get; set; } // Active, Inactive, Error
        public Dictionary<string, string> ConnectionSettings { get; set; } = new Dictionary<string, string>();
        public long UsedSpace { get; set; }
        public long FreeSpace { get; set; }
        public DateTime LastBackup { get; set; }
        public DateTime LastSync { get; set; }
        public string ConnectionStatus { get; set; }
        public double AverageSpeed { get; set; } // MB/s
        public string Region { get; set; }
        public DateTime CreatedAt { get; set; }
    }

    public class BackupTask
    {
        public string Id { get; set; }
        public string Name { get; set; }
        public string SourcePath { get; set; }
        public string DestinationProvider { get; set; }
        public string BackupType { get; set; } // Full, Incremental, Differential
        public bool CompressionEnabled { get; set; }
        public bool EncryptionEnabled { get; set; }
        public List<string> ExcludePatterns { get; set; } = new List<string>();
        public string Status { get; set; }
        public DateTime StartTime { get; set; }
        public DateTime? EndTime { get; set; }
        public int Progress { get; set; }
        public string ErrorMessage { get; set; }
        public long TotalSize { get; set; }
        public int FilesCount { get; set; }
        public double SuccessRate { get; set; }
        public DateTime CreatedAt { get; set; }
    }

    public class BackupSchedule
    {
        public string Id { get; set; }
        public string Name { get; set; }
        public string TaskName { get; set; }
        public string ScheduleType { get; set; } // One Time, Daily, Weekly, Monthly, Custom
        public DateTime Time { get; set; }
        public DateTime NextRun { get; set; }
        public DateTime? LastRun { get; set; }
        public int RunCount { get; set; }
        public double SuccessRate { get; set; }
        public string Status { get; set; }
        public bool Enabled { get; set; }
        public bool RetryOnFailure { get; set; }
        public int MaxRetries { get; set; }
        public DateTime CreatedAt { get; set; }
    }

    public class BackupHistory
    {
        public string Id { get; set; }
        public string TaskName { get; set; }
        public string Provider { get; set; }
        public string BackupType { get; set; }
        public DateTime StartTime { get; set; }
        public DateTime EndTime { get; set; }
        public TimeSpan Duration { get; set; }
        public string Status { get; set; } // Success, Failed, Partial, Cancelled
        public long TotalSize { get; set; }
        public int FilesProcessed { get; set; }
        public double AverageSpeed { get; set; } // MB/s
        public int Progress { get; set; }
        public string ErrorMessage { get; set; }
        public string BackupPath { get; set; }
    }

    public class BackupConfiguration
    {
        public bool EncryptionEnabled { get; set; } = true;
        public bool CompressionEnabled { get; set; } = true;
        public int MaxRetries { get; set; } = 3;
        public long MaxBackupSizeMB { get; set; } = 1024;
        public int RetentionDays { get; set; } = 30;
        public bool IncrementalBackupEnabled { get; set; } = true;
        public int BandwidthLimitKbps { get; set; } = 0;
        public int ParallelUploadThreads { get; set; } = 3;
        public int UploadChunkSizeMB { get; set; } = 10;
        public int ConnectionTimeoutSeconds { get; set; } = 120;
        public string EncryptionMethod { get; set; } = "AES-256";
        public bool EmailNotifications { get; set; } = true;
        public string EmailAddress { get; set; }
        public bool NotifyOnSuccess { get; set; } = false;
        public bool NotifyOnFailure { get; set; } = true;
        public string WebhookUrl { get; set; }
        public bool VerifyIntegrity { get; set; } = true;
        public bool LogSecurityEvents { get; set; } = true;
    }

    #endregion
}