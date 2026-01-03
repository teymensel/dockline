using System;
using System.Collections.Generic;
using System.ComponentModel;
using System.Data;
using System.Drawing;
using System.Linq;
using System.Text;
using System.Threading.Tasks;
using System.Windows.Forms;
using System.IO;
using System.Text.RegularExpressions;
using Newtonsoft.Json;
using System.Diagnostics;
using System.Threading;

namespace DocklineGUI
{
    public partial class LogAnalysisForm : Form
    {
        private List<LogEntry> logEntries;
        private List<LogEntry> filteredLogs;
        private System.Windows.Forms.Timer logRefreshTimer;
        private Dictionary<string, FileSystemWatcher> fileWatchers;
        private LogStatistics statistics;
        
        // UI Controls
        private TabControl tabControl;
        private ListView logListView;
        private RichTextBox logDetailsRichTextBox;
        private ComboBox cmbLogSource;
        private ComboBox cmbLogLevel;
        private ComboBox cmbTimeRange;
        private TextBox txtSearchFilter;
        private DateTimePicker dtpFromDate;
        private DateTimePicker dtpToDate;
        
        // Statistics Controls
        private Label lblTotalLogs;
        private Label lblErrorCount;
        private Label lblWarningCount;
        private Label lblInfoCount;
        private ProgressBar progressBarErrors;
        private ProgressBar progressBarWarnings;
        private ProgressBar progressBarInfo;
        
        // Chart Panel for log trends
        private Panel logTrendPanel;
        private Panel logDistributionPanel;
        
        // Buttons
        private Button btnRefreshLogs;
        private Button btnExportLogs;
        private Button btnClearLogs;
        private Button btnAdvancedSearch;
        private Button btnRealTimeToggle;
        
        // Real-time monitoring
        private bool isRealTimeMode = false;
        private Thread logMonitoringThread;
        private CancellationTokenSource cancellationTokenSource;

        public LogAnalysisForm()
        {
            InitializeComponent();
            InitializeLogging();
        }

        private void InitializeComponent()
        {
            this.Text = "Dockline Professional Log Analysis System";
            this.Size = new Size(1200, 800);
            this.StartPosition = FormStartPosition.CenterScreen;
            this.BackColor = Color.FromArgb(45, 45, 48);
            this.ForeColor = Color.White;
            this.FormBorderStyle = FormBorderStyle.Sizable;
            this.MinimumSize = new Size(1000, 600);

            CreateTabControl();
            CreateLogAnalysisTabs();
            CreateControlButtons();
        }

        private void CreateTabControl()
        {
            tabControl = new TabControl
            {
                Dock = DockStyle.Fill,
                BackColor = Color.FromArgb(37, 37, 38),
                ForeColor = Color.White
            };

            this.Controls.Add(tabControl);
        }

        private void CreateLogAnalysisTabs()
        {
            // Log Viewer Tab
            var logViewerTab = new TabPage("Log Görüntüleyici")
            {
                BackColor = Color.FromArgb(45, 45, 48),
                ForeColor = Color.White
            };
            CreateLogViewerTab(logViewerTab);

            // Log Statistics Tab
            var statisticsTab = new TabPage("İstatistikler")
            {
                BackColor = Color.FromArgb(45, 45, 48),
                ForeColor = Color.White
            };
            CreateStatisticsTab(statisticsTab);

            // Log Analysis Tab
            var analysisTab = new TabPage("Detaylı Analiz")
            {
                BackColor = Color.FromArgb(45, 45, 48),
                ForeColor = Color.White
            };
            CreateAnalysisTab(analysisTab);

            // Log Management Tab
            var managementTab = new TabPage("Log Yönetimi")
            {
                BackColor = Color.FromArgb(45, 45, 48),
                ForeColor = Color.White
            };
            CreateManagementTab(managementTab);

            tabControl.TabPages.AddRange(new TabPage[] { logViewerTab, statisticsTab, analysisTab, managementTab });
        }

        private void CreateLogViewerTab(TabPage tab)
        {
            // Filter Panel
            var filterPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 100,
                BackColor = Color.FromArgb(37, 37, 38)
            };

            // First row of filters
            var lblSource = new Label
            {
                Text = "Kaynak:",
                Location = new Point(10, 15),
                Size = new Size(60, 20),
                ForeColor = Color.LightGray
            };

            cmbLogSource = new ComboBox
            {
                Location = new Point(75, 12),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(60, 60, 65),
                ForeColor = Color.White,
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            cmbLogSource.Items.AddRange(new[] { "Tümü", "Apache", "MySQL", "PostgreSQL", "System", "Security", "Application" });
            cmbLogSource.SelectedIndex = 0;
            cmbLogSource.SelectedIndexChanged += FilterChanged;

            var lblLevel = new Label
            {
                Text = "Seviye:",
                Location = new Point(210, 15),
                Size = new Size(50, 20),
                ForeColor = Color.LightGray
            };

            cmbLogLevel = new ComboBox
            {
                Location = new Point(265, 12),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(60, 60, 65),
                ForeColor = Color.White,
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            cmbLogLevel.Items.AddRange(new[] { "Tümü", "DEBUG", "INFO", "WARNING", "ERROR", "CRITICAL" });
            cmbLogLevel.SelectedIndex = 0;
            cmbLogLevel.SelectedIndexChanged += FilterChanged;

            var lblTimeRange = new Label
            {
                Text = "Zaman:",
                Location = new Point(380, 15),
                Size = new Size(50, 20),
                ForeColor = Color.LightGray
            };

            cmbTimeRange = new ComboBox
            {
                Location = new Point(435, 12),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(60, 60, 65),
                ForeColor = Color.White,
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            cmbTimeRange.Items.AddRange(new[] { "Son 1 Saat", "Son 6 Saat", "Son 24 Saat", "Son 7 Gün", "Son 30 Gün", "Özel Aralık" });
            cmbTimeRange.SelectedIndex = 2;
            cmbTimeRange.SelectedIndexChanged += FilterChanged;

            btnRealTimeToggle = new Button
            {
                Text = "Canlı İzleme: KAPALI",
                Location = new Point(570, 10),
                Size = new Size(140, 30),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnRealTimeToggle.Click += BtnRealTimeToggle_Click;

            // Second row of filters
            var lblSearch = new Label
            {
                Text = "Arama:",
                Location = new Point(10, 55),
                Size = new Size(60, 20),
                ForeColor = Color.LightGray
            };

            txtSearchFilter = new TextBox
            {
                Location = new Point(75, 52),
                Size = new Size(200, 25),
                BackColor = Color.FromArgb(60, 60, 65),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F)
            };
            txtSearchFilter.TextChanged += FilterChanged;

            var lblFromDate = new Label
            {
                Text = "Başlangıç:",
                Location = new Point(290, 55),
                Size = new Size(70, 20),
                ForeColor = Color.LightGray
            };

            dtpFromDate = new DateTimePicker
            {
                Location = new Point(365, 52),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(60, 60, 65),
                ForeColor = Color.White,
                Format = DateTimePickerFormat.Short,
                Value = DateTime.Now.AddDays(-1)
            };
            dtpFromDate.ValueChanged += FilterChanged;

            var lblToDate = new Label
            {
                Text = "Bitiş:",
                Location = new Point(500, 55),
                Size = new Size(40, 20),
                ForeColor = Color.LightGray
            };

            dtpToDate = new DateTimePicker
            {
                Location = new Point(545, 52),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(60, 60, 65),
                ForeColor = Color.White,
                Format = DateTimePickerFormat.Short,
                Value = DateTime.Now
            };
            dtpToDate.ValueChanged += FilterChanged;

            btnAdvancedSearch = new Button
            {
                Text = "Gelişmiş Arama",
                Location = new Point(680, 50),
                Size = new Size(120, 30),
                BackColor = Color.FromArgb(70, 130, 180),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnAdvancedSearch.Click += BtnAdvancedSearch_Click;

            filterPanel.Controls.AddRange(new Control[] {
                lblSource, cmbLogSource, lblLevel, cmbLogLevel, lblTimeRange, cmbTimeRange, btnRealTimeToggle,
                lblSearch, txtSearchFilter, lblFromDate, dtpFromDate, lblToDate, dtpToDate, btnAdvancedSearch
            });

            tab.Controls.Add(filterPanel);

            // Splitter Container for logs and details
            var splitter = new SplitContainer
            {
                Dock = DockStyle.Fill,
                Orientation = Orientation.Horizontal,
                SplitterDistance = 400,
                BackColor = Color.FromArgb(45, 45, 48)
            };

            // Log ListView
            logListView = new ListView
            {
                Dock = DockStyle.Fill,
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F),
                VirtualMode = true
            };

            logListView.Columns.Add("Zaman", 150);
            logListView.Columns.Add("Seviye", 80);
            logListView.Columns.Add("Kaynak", 100);
            logListView.Columns.Add("Mesaj", 400);
            logListView.Columns.Add("IP", 120);
            logListView.Columns.Add("Kullanıcı", 100);

            logListView.SelectedIndexChanged += LogListView_SelectedIndexChanged;
            logListView.RetrieveVirtualItem += LogListView_RetrieveVirtualItem;

            splitter.Panel1.Controls.Add(logListView);

            // Log Details RichTextBox
            logDetailsRichTextBox = new RichTextBox
            {
                Dock = DockStyle.Fill,
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White,
                Font = new Font("Consolas", 10F),
                ReadOnly = true,
                WordWrap = false
            };

            splitter.Panel2.Controls.Add(logDetailsRichTextBox);
            tab.Controls.Add(splitter);
        }

        private void CreateStatisticsTab(TabPage tab)
        {
            // Statistics Summary Panel
            var summaryPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 150,
                BackColor = Color.FromArgb(37, 37, 38)
            };

            // Statistics Cards
            var totalPanel = CreateStatCard("Toplam Log", "0", Color.Cyan, 10, 10);
            lblTotalLogs = totalPanel.Controls.OfType<Label>().Last();

            var errorPanel = CreateStatCard("Hata", "0", Color.Red, 170, 10);
            lblErrorCount = errorPanel.Controls.OfType<Label>().Last();

            var warningPanel = CreateStatCard("Uyarı", "0", Color.Orange, 330, 10);
            lblWarningCount = warningPanel.Controls.OfType<Label>().Last();

            var infoPanel = CreateStatCard("Bilgi", "0", Color.LightGreen, 490, 10);
            lblInfoCount = infoPanel.Controls.OfType<Label>().Last();

            // Progress Bars
            var lblErrorProgress = new Label
            {
                Text = "Hata Oranı:",
                Location = new Point(10, 110),
                Size = new Size(100, 20),
                ForeColor = Color.LightGray
            };

            progressBarErrors = new ProgressBar
            {
                Location = new Point(115, 108),
                Size = new Size(200, 20),
                Style = ProgressBarStyle.Continuous,
                ForeColor = Color.Red
            };

            var lblWarningProgress = new Label
            {
                Text = "Uyarı Oranı:",
                Location = new Point(330, 110),
                Size = new Size(100, 20),
                ForeColor = Color.LightGray
            };

            progressBarWarnings = new ProgressBar
            {
                Location = new Point(435, 108),
                Size = new Size(200, 20),
                Style = ProgressBarStyle.Continuous,
                ForeColor = Color.Orange
            };

            summaryPanel.Controls.AddRange(new Control[] {
                totalPanel, errorPanel, warningPanel, infoPanel,
                lblErrorProgress, progressBarErrors, lblWarningProgress, progressBarWarnings
            });

            tab.Controls.Add(summaryPanel);

            // Charts Panel
            var chartsPanel = new Panel
            {
                Dock = DockStyle.Fill,
                BackColor = Color.FromArgb(45, 45, 48)
            };

            // Log Trend Chart
            logTrendPanel = new Panel
            {
                Location = new Point(10, 10),
                Size = new Size(560, 300),
                BackColor = Color.FromArgb(30, 30, 30),
                BorderStyle = BorderStyle.FixedSingle
            };
            var trendLabel = new Label
            {
                Text = "Log Trend Grafiği (Son 24 Saat)",
                Location = new Point(10, 5),
                Size = new Size(250, 20),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };
            logTrendPanel.Controls.Add(trendLabel);
            logTrendPanel.Paint += LogTrendPanel_Paint;

            // Log Distribution Chart
            logDistributionPanel = new Panel
            {
                Location = new Point(580, 10),
                Size = new Size(400, 300),
                BackColor = Color.FromArgb(30, 30, 30),
                BorderStyle = BorderStyle.FixedSingle
            };
            var distributionLabel = new Label
            {
                Text = "Log Kaynak Dağılımı",
                Location = new Point(10, 5),
                Size = new Size(200, 20),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };
            logDistributionPanel.Controls.Add(distributionLabel);
            logDistributionPanel.Paint += LogDistributionPanel_Paint;

            // Top Errors Panel
            var topErrorsPanel = new Panel
            {
                Location = new Point(10, 320),
                Size = new Size(970, 200),
                BackColor = Color.FromArgb(30, 30, 30),
                BorderStyle = BorderStyle.FixedSingle
            };

            var topErrorsLabel = new Label
            {
                Text = "En Sık Karşılaşılan Hatalar",
                Location = new Point(10, 5),
                Size = new Size(200, 20),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };

            var topErrorsListView = new ListView
            {
                Location = new Point(10, 30),
                Size = new Size(950, 160),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(25, 25, 25),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F)
            };

            topErrorsListView.Columns.Add("Hata Mesajı", 400);
            topErrorsListView.Columns.Add("Kaynak", 100);
            topErrorsListView.Columns.Add("Sayı", 80);
            topErrorsListView.Columns.Add("Son Görülme", 150);
            topErrorsListView.Columns.Add("İlk Görülme", 150);

            topErrorsPanel.Controls.AddRange(new Control[] { topErrorsLabel, topErrorsListView });

            chartsPanel.Controls.AddRange(new Control[] { logTrendPanel, logDistributionPanel, topErrorsPanel });
            tab.Controls.Add(chartsPanel);
        }

        private Panel CreateStatCard(string title, string value, Color valueColor, int x, int y)
        {
            var panel = new Panel
            {
                Location = new Point(x, y),
                Size = new Size(150, 80),
                BackColor = Color.FromArgb(60, 60, 65),
                BorderStyle = BorderStyle.FixedSingle
            };

            var titleLabel = new Label
            {
                Text = title,
                Location = new Point(10, 10),
                Size = new Size(130, 20),
                ForeColor = Color.LightGray,
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };

            var valueLabel = new Label
            {
                Text = value,
                Location = new Point(10, 35),
                Size = new Size(130, 30),
                ForeColor = valueColor,
                Font = new Font("Segoe UI", 14F, FontStyle.Bold),
                TextAlign = ContentAlignment.MiddleCenter
            };

            panel.Controls.AddRange(new Control[] { titleLabel, valueLabel });
            return panel;
        }

        private void CreateAnalysisTab(TabPage tab)
        {
            var analysisPanel = new Panel
            {
                Dock = DockStyle.Fill,
                BackColor = Color.FromArgb(45, 45, 48),
                AutoScroll = true
            };

            // Performance Analysis Panel
            var perfGroup = new GroupBox
            {
                Text = "Performans Analizi",
                Location = new Point(10, 10),
                Size = new Size(480, 250),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };

            var perfListView = new ListView
            {
                Location = new Point(10, 25),
                Size = new Size(460, 215),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F)
            };

            perfListView.Columns.Add("Metrik", 150);
            perfListView.Columns.Add("Değer", 100);
            perfListView.Columns.Add("Durum", 80);
            perfListView.Columns.Add("Trend", 100);

            perfGroup.Controls.Add(perfListView);

            // Error Pattern Analysis
            var errorGroup = new GroupBox
            {
                Text = "Hata Pattern Analizi",
                Location = new Point(500, 10),
                Size = new Size(480, 250),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };

            var errorPatternListView = new ListView
            {
                Location = new Point(10, 25),
                Size = new Size(460, 215),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F)
            };

            errorPatternListView.Columns.Add("Pattern", 200);
            errorPatternListView.Columns.Add("Sayı", 80);
            errorPatternListView.Columns.Add("Yüzde", 80);
            errorPatternListView.Columns.Add("Risk", 80);

            errorGroup.Controls.Add(errorPatternListView);

            // Security Events Analysis
            var securityGroup = new GroupBox
            {
                Text = "Güvenlik Olayları Analizi",
                Location = new Point(10, 270),
                Size = new Size(970, 200),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };

            var securityListView = new ListView
            {
                Location = new Point(10, 25),
                Size = new Size(950, 165),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F)
            };

            securityListView.Columns.Add("Güvenlik Olayı", 200);
            securityListView.Columns.Add("IP Adresi", 120);
            securityListView.Columns.Add("Sayı", 80);
            securityListView.Columns.Add("Son Görülme", 150);
            securityListView.Columns.Add("Tehdit Seviyesi", 100);
            securityListView.Columns.Add("Coğrafi Konum", 150);

            securityGroup.Controls.Add(securityListView);

            analysisPanel.Controls.AddRange(new Control[] { perfGroup, errorGroup, securityGroup });
            tab.Controls.Add(analysisPanel);

            // Load sample analysis data
            LoadAnalysisData(perfListView, errorPatternListView, securityListView);
        }

        private void CreateManagementTab(TabPage tab)
        {
            var managementPanel = new Panel
            {
                Dock = DockStyle.Fill,
                BackColor = Color.FromArgb(45, 45, 48),
                AutoScroll = true
            };

            // Log Files Management
            var filesGroup = new GroupBox
            {
                Text = "Log Dosyaları Yönetimi",
                Location = new Point(10, 10),
                Size = new Size(480, 300),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };

            var filesListView = new ListView
            {
                Location = new Point(10, 25),
                Size = new Size(460, 230),
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F)
            };

            filesListView.Columns.Add("Dosya Adı", 200);
            filesListView.Columns.Add("Boyut", 80);
            filesListView.Columns.Add("Son Değişiklik", 150);

            var btnArchive = new Button
            {
                Text = "Arşivle",
                Location = new Point(10, 265),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(70, 130, 180),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };

            var btnDelete = new Button
            {
                Text = "Sil",
                Location = new Point(100, 265),
                Size = new Size(60, 25),
                BackColor = Color.FromArgb(205, 50, 50),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };

            var btnRotate = new Button
            {
                Text = "Rotate",
                Location = new Point(170, 265),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(60, 179, 113),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };

            filesGroup.Controls.AddRange(new Control[] { filesListView, btnArchive, btnDelete, btnRotate });

            // Log Rotation Settings
            var rotationGroup = new GroupBox
            {
                Text = "Log Rotation Ayarları",
                Location = new Point(500, 10),
                Size = new Size(480, 300),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };

            var chkEnableRotation = new CheckBox
            {
                Text = "Otomatik Log Rotation'ı Etkinleştir",
                Location = new Point(15, 30),
                Size = new Size(250, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var lblMaxSize = new Label
            {
                Text = "Maksimum Dosya Boyutu (MB):",
                Location = new Point(15, 65),
                Size = new Size(200, 20),
                ForeColor = Color.LightGray
            };

            var nudMaxSize = new NumericUpDown
            {
                Location = new Point(220, 62),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(60, 60, 65),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 1000,
                Value = 100
            };

            var lblMaxFiles = new Label
            {
                Text = "Maksimum Dosya Sayısı:",
                Location = new Point(15, 100),
                Size = new Size(200, 20),
                ForeColor = Color.LightGray
            };

            var nudMaxFiles = new NumericUpDown
            {
                Location = new Point(220, 97),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(60, 60, 65),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 100,
                Value = 10
            };

            var lblRetentionDays = new Label
            {
                Text = "Log Saklama Süresi (Gün):",
                Location = new Point(15, 135),
                Size = new Size(200, 20),
                ForeColor = Color.LightGray
            };

            var nudRetentionDays = new NumericUpDown
            {
                Location = new Point(220, 132),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(60, 60, 65),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 365,
                Value = 30
            };

            var btnApplySettings = new Button
            {
                Text = "Ayarları Uygula",
                Location = new Point(15, 170),
                Size = new Size(120, 30),
                BackColor = Color.FromArgb(60, 179, 113),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };

            rotationGroup.Controls.AddRange(new Control[] {
                chkEnableRotation, lblMaxSize, nudMaxSize, lblMaxFiles, nudMaxFiles,
                lblRetentionDays, nudRetentionDays, btnApplySettings
            });

            // Log Export Settings
            var exportGroup = new GroupBox
            {
                Text = "Log Export ve Backup",
                Location = new Point(10, 320),
                Size = new Size(970, 150),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };

            var chkAutoExport = new CheckBox
            {
                Text = "Otomatik Export'u Etkinleştir",
                Location = new Point(15, 30),
                Size = new Size(200, 20),
                ForeColor = Color.White
            };

            var lblExportFormat = new Label
            {
                Text = "Export Formatı:",
                Location = new Point(250, 30),
                Size = new Size(100, 20),
                ForeColor = Color.LightGray
            };

            var cmbExportFormat = new ComboBox
            {
                Location = new Point(355, 27),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(60, 60, 65),
                ForeColor = Color.White,
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            cmbExportFormat.Items.AddRange(new[] { "JSON", "CSV", "XML", "TXT" });
            cmbExportFormat.SelectedIndex = 0;

            var lblExportPath = new Label
            {
                Text = "Export Klasörü:",
                Location = new Point(15, 65),
                Size = new Size(100, 20),
                ForeColor = Color.LightGray
            };

            var txtExportPath = new TextBox
            {
                Text = @"C:\Dockline\Logs\Export",
                Location = new Point(120, 62),
                Size = new Size(300, 25),
                BackColor = Color.FromArgb(60, 60, 65),
                ForeColor = Color.White
            };

            var btnBrowse = new Button
            {
                Text = "...",
                Location = new Point(430, 60),
                Size = new Size(30, 25),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };

            var btnExportNow = new Button
            {
                Text = "Şimdi Export Et",
                Location = new Point(15, 100),
                Size = new Size(120, 30),
                BackColor = Color.FromArgb(70, 130, 180),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };

            var btnScheduleExport = new Button
            {
                Text = "Export Zamanla",
                Location = new Point(145, 100),
                Size = new Size(120, 30),
                BackColor = Color.FromArgb(255, 165, 0),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };

            exportGroup.Controls.AddRange(new Control[] {
                chkAutoExport, lblExportFormat, cmbExportFormat, lblExportPath, txtExportPath,
                btnBrowse, btnExportNow, btnScheduleExport
            });

            managementPanel.Controls.AddRange(new Control[] { filesGroup, rotationGroup, exportGroup });
            tab.Controls.Add(managementPanel);

            // Load log files data
            LoadLogFilesData(filesListView);
        }

        private void CreateControlButtons()
        {
            var buttonPanel = new Panel
            {
                Dock = DockStyle.Bottom,
                Height = 50,
                BackColor = Color.FromArgb(37, 37, 38)
            };

            btnRefreshLogs = new Button
            {
                Text = "Yenile",
                Location = new Point(10, 10),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(60, 179, 113),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnRefreshLogs.Click += BtnRefreshLogs_Click;

            btnExportLogs = new Button
            {
                Text = "Export",
                Location = new Point(100, 10),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(70, 130, 180),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnExportLogs.Click += BtnExportLogs_Click;

            btnClearLogs = new Button
            {
                Text = "Temizle",
                Location = new Point(190, 10),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(205, 50, 50),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnClearLogs.Click += BtnClearLogs_Click;

            var btnClose = new Button
            {
                Text = "Kapat",
                Location = new Point(this.Width - 110, 10),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(180, 50, 50),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Anchor = AnchorStyles.Top | AnchorStyles.Right
            };
            btnClose.Click += (s, e) => this.Close();

            buttonPanel.Controls.AddRange(new Control[] { btnRefreshLogs, btnExportLogs, btnClearLogs, btnClose });
            this.Controls.Add(buttonPanel);
        }

        private void InitializeLogging()
        {
            logEntries = new List<LogEntry>();
            filteredLogs = new List<LogEntry>();
            fileWatchers = new Dictionary<string, FileSystemWatcher>();
            statistics = new LogStatistics();
            cancellationTokenSource = new CancellationTokenSource();

            LoadSampleLogData();
            SetupFileWatchers();

            logRefreshTimer = new System.Windows.Forms.Timer { Interval = 5000 };
            logRefreshTimer.Tick += LogRefreshTimer_Tick;
            logRefreshTimer.Start();
        }

        private void LoadSampleLogData()
        {
            var random = new Random();
            var sources = new[] { "Apache", "MySQL", "PostgreSQL", "System", "Security", "Application" };
            var levels = new[] { "INFO", "WARNING", "ERROR", "DEBUG", "CRITICAL" };
            var messages = new[]
            {
                "Database connection established",
                "Failed to authenticate user",
                "Memory usage exceeding threshold",
                "SQL injection attempt detected",
                "Service started successfully",
                "Configuration file updated",
                "Network timeout occurred",
                "Backup completed successfully",
                "Invalid request format",
                "Cache cleared",
                "SSL certificate expired",
                "Rate limit exceeded",
                "User session expired",
                "Disk space running low",
                "Performance degradation detected"
            };
            var ips = new[] { "192.168.1.100", "10.0.0.25", "203.0.113.5", "198.51.100.10", "127.0.0.1" };
            var users = new[] { "admin", "user1", "guest", "system", "service" };

            // Generate sample log entries for the last 7 days
            for (int i = 0; i < 1000; i++)
            {
                var entry = new LogEntry
                {
                    Timestamp = DateTime.Now.AddMinutes(-random.Next(0, 10080)), // Last 7 days
                    Level = levels[random.Next(levels.Length)],
                    Source = sources[random.Next(sources.Length)],
                    Message = messages[random.Next(messages.Length)],
                    IPAddress = ips[random.Next(ips.Length)],
                    User = users[random.Next(users.Length)],
                    ThreadId = random.Next(1000, 9999).ToString(),
                    Details = GenerateLogDetails(random)
                };

                // Adjust level distribution to be more realistic
                if (random.Next(100) < 60) entry.Level = "INFO";
                else if (random.Next(100) < 80) entry.Level = "DEBUG";
                else if (random.Next(100) < 95) entry.Level = "WARNING";
                else if (random.Next(100) < 99) entry.Level = "ERROR";
                else entry.Level = "CRITICAL";

                logEntries.Add(entry);
            }

            logEntries = logEntries.OrderByDescending(l => l.Timestamp).ToList();
            ApplyFilters();
        }

        private string GenerateLogDetails(Random random)
        {
            var details = new StringBuilder();
            details.AppendLine($"Timestamp: {DateTime.Now:yyyy-MM-dd HH:mm:ss.fff}");
            details.AppendLine($"Process ID: {random.Next(1000, 9999)}");
            details.AppendLine($"Thread ID: {random.Next(100, 999)}");
            details.AppendLine($"Module: {new[] { "Core", "Auth", "Database", "Network", "Security" }[random.Next(5)]}");
            details.AppendLine($"Memory Usage: {random.Next(50, 200)} MB");
            details.AppendLine($"CPU Usage: {random.Next(10, 80)}%");
            
            if (random.Next(100) < 30)
            {
                details.AppendLine("Stack Trace:");
                details.AppendLine($"   at System.Exception.Method() line {random.Next(100, 500)}");
                details.AppendLine($"   at Application.Core.Process() line {random.Next(50, 200)}");
            }

            return details.ToString();
        }

        private void SetupFileWatchers()
        {
            var logPaths = new[]
            {
                @"apache\logs",
                @"mysql\data",
                @"postgresql\logs",
                @"logs"
            };

            foreach (var path in logPaths)
            {
                var fullPath = Path.Combine(Directory.GetCurrentDirectory(), "..", path);
                if (Directory.Exists(fullPath))
                {
                    var watcher = new FileSystemWatcher(fullPath, "*.log")
                    {
                        NotifyFilter = NotifyFilters.LastWrite | NotifyFilters.Size,
                        EnableRaisingEvents = true
                    };
                    watcher.Changed += FileWatcher_Changed;
                    fileWatchers[path] = watcher;
                }
            }
        }

        private void FileWatcher_Changed(object sender, FileSystemEventArgs e)
        {
            if (isRealTimeMode)
            {
                BeginInvoke(new Action(() => {
                    // Read new log entries from file
                    LoadRecentLogEntries(e.FullPath);
                }));
            }
        }

        private void LoadRecentLogEntries(string filePath)
        {
            try
            {
                // Simulate reading recent log entries
                var lines = File.ReadAllLines(filePath).TakeLast(10);
                foreach (var line in lines)
                {
                    var entry = ParseLogLine(line, Path.GetFileName(filePath));
                    if (entry != null)
                    {
                        logEntries.Insert(0, entry);
                    }
                }

                // Keep only last 10000 entries
                if (logEntries.Count > 10000)
                    logEntries.RemoveRange(10000, logEntries.Count - 10000);

                ApplyFilters();
            }
            catch { }
        }

        private LogEntry? ParseLogLine(string line, string source)
        {
            try
            {
                // Simple log parsing - in real implementation, you'd have sophisticated parsers
                var match = Regex.Match(line, @"(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\s+(\w+)\s+(.+)");
                if (match.Success)
                {
                    return new LogEntry
                    {
                        Timestamp = DateTime.Parse(match.Groups[1].Value),
                        Level = match.Groups[2].Value,
                        Source = source.Replace(".log", ""),
                        Message = match.Groups[3].Value,
                        IPAddress = ExtractIP(line),
                        User = ExtractUser(line)
                    };
                }
            }
            catch { }

            return null;
        }

        private string ExtractIP(string line)
        {
            var match = Regex.Match(line, @"\b(\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3})\b");
            return match.Success ? match.Groups[1].Value : "";
        }

        private string ExtractUser(string line)
        {
            var match = Regex.Match(line, @"user:(\w+)");
            return match.Success ? match.Groups[1].Value : "";
        }

        private void LogRefreshTimer_Tick(object sender, EventArgs e)
        {
            UpdateStatistics();
            logTrendPanel.Invalidate();
            logDistributionPanel.Invalidate();
        }

        private void UpdateStatistics()
        {
            var total = logEntries.Count;
            var errors = logEntries.Count(l => l.Level == "ERROR" || l.Level == "CRITICAL");
            var warnings = logEntries.Count(l => l.Level == "WARNING");
            var info = logEntries.Count(l => l.Level == "INFO" || l.Level == "DEBUG");

            lblTotalLogs.Text = total.ToString("N0");
            lblErrorCount.Text = errors.ToString("N0");
            lblWarningCount.Text = warnings.ToString("N0");
            lblInfoCount.Text = info.ToString("N0");

            if (total > 0)
            {
                progressBarErrors.Value = Math.Min(100, (errors * 100) / total);
                progressBarWarnings.Value = Math.Min(100, (warnings * 100) / total);
                progressBarInfo.Value = Math.Min(100, (info * 100) / total);
            }
        }

        private void ApplyFilters()
        {
            filteredLogs = logEntries.Where(log =>
            {
                // Source filter
                if (cmbLogSource.SelectedIndex > 0 && log.Source != cmbLogSource.Text)
                    return false;

                // Level filter
                if (cmbLogLevel.SelectedIndex > 0 && log.Level != cmbLogLevel.Text)
                    return false;

                // Time range filter
                var timeFilter = GetTimeRangeFilter();
                if (log.Timestamp < timeFilter.Item1 || log.Timestamp > timeFilter.Item2)
                    return false;

                // Search filter
                if (!string.IsNullOrEmpty(txtSearchFilter.Text))
                {
                    var searchText = txtSearchFilter.Text.ToLower();
                    if (!log.Message.ToLower().Contains(searchText) && 
                        !log.IPAddress.ToLower().Contains(searchText) &&
                        !log.User.ToLower().Contains(searchText))
                        return false;
                }

                return true;
            }).ToList();

            logListView.VirtualListSize = filteredLogs.Count;
            logListView.Invalidate();
        }

        private (DateTime, DateTime) GetTimeRangeFilter()
        {
            var now = DateTime.Now;
            switch (cmbTimeRange.SelectedIndex)
            {
                case 0: return (now.AddHours(-1), now); // Son 1 Saat
                case 1: return (now.AddHours(-6), now); // Son 6 Saat
                case 2: return (now.AddHours(-24), now); // Son 24 Saat
                case 3: return (now.AddDays(-7), now); // Son 7 Gün
                case 4: return (now.AddDays(-30), now); // Son 30 Gün
                case 5: return (dtpFromDate.Value, dtpToDate.Value); // Özel Aralık
                default: return (now.AddHours(-24), now);
            }
        }

        private void LoadAnalysisData(ListView perfListView, ListView errorPatternListView, ListView securityListView)
        {
            // Performance Analysis
            var perfItems = new[]
            {
                new { Metric = "Ortalama İstek Süresi", Value = "125ms", Status = "NORMAL", Trend = "↓ 5%" },
                new { Metric = "Hata Oranı", Value = "2.1%", Status = "UYARI", Trend = "↑ 0.3%" },
                new { Metric = "CPU Kullanımı", Value = "68%", Status = "NORMAL", Trend = "→ 0%" },
                new { Metric = "Bellek Kullanımı", Value = "78%", Status = "UYARI", Trend = "↑ 12%" },
                new { Metric = "Disk I/O", Value = "45 MB/s", Status = "NORMAL", Trend = "↓ 8%" }
            };

            foreach (var item in perfItems)
            {
                var listItem = new ListViewItem(item.Metric);
                listItem.SubItems.Add(item.Value);
                listItem.SubItems.Add(item.Status);
                listItem.SubItems.Add(item.Trend);

                listItem.ForeColor = item.Status == "UYARI" ? Color.Orange : 
                                   item.Status == "KRİTİK" ? Color.Red : Color.White;

                perfListView.Items.Add(listItem);
            }

            // Error Patterns
            var errorPatterns = new[]
            {
                new { Pattern = "Connection timeout", Count = 45, Percent = 28.5, Risk = "ORTA" },
                new { Pattern = "Authentication failed", Count = 32, Percent = 20.3, Risk = "YÜKSEK" },
                new { Pattern = "SQL syntax error", Count = 28, Percent = 17.7, Risk = "ORTA" },
                new { Pattern = "Memory allocation", Count = 18, Percent = 11.4, Risk = "DÜŞÜK" },
                new { Pattern = "File not found", Count = 15, Percent = 9.5, Risk = "DÜŞÜK" }
            };

            foreach (var pattern in errorPatterns)
            {
                var listItem = new ListViewItem(pattern.Pattern);
                listItem.SubItems.Add(pattern.Count.ToString());
                listItem.SubItems.Add($"{pattern.Percent:F1}%");
                listItem.SubItems.Add(pattern.Risk);

                listItem.ForeColor = pattern.Risk == "YÜKSEK" ? Color.Red :
                                   pattern.Risk == "ORTA" ? Color.Orange : Color.White;

                errorPatternListView.Items.Add(listItem);
            }

            // Security Events
            var securityEvents = new[]
            {
                new { Event = "Brute Force Attack", IP = "203.0.113.5", Count = 156, LastSeen = "5 dk önce", Threat = "KRİTİK", Location = "Bilinmiyor" },
                new { Event = "SQL Injection", IP = "198.51.100.10", Count = 23, LastSeen = "15 dk önce", Threat = "YÜKSEK", Location = "Rusya" },
                new { Event = "Rate Limit Exceeded", IP = "192.168.1.100", Count = 89, LastSeen = "2 dk önce", Threat = "ORTA", Location = "Yerel" },
                new { Event = "Suspicious User-Agent", IP = "185.220.101.5", Count = 12, LastSeen = "45 dk önce", Threat = "DÜŞÜK", Location = "Almanya" }
            };

            foreach (var evt in securityEvents)
            {
                var listItem = new ListViewItem(evt.Event);
                listItem.SubItems.Add(evt.IP);
                listItem.SubItems.Add(evt.Count.ToString());
                listItem.SubItems.Add(evt.LastSeen);
                listItem.SubItems.Add(evt.Threat);
                listItem.SubItems.Add(evt.Location);

                listItem.ForeColor = evt.Threat == "KRİTİK" ? Color.Red :
                                   evt.Threat == "YÜKSEK" ? Color.Orange :
                                   evt.Threat == "ORTA" ? Color.Yellow : Color.White;

                securityListView.Items.Add(listItem);
            }
        }

        private void LoadLogFilesData(ListView filesListView)
        {
            var logFiles = new[]
            {
                new { Name = "apache_access.log", Size = "45.2 MB", Modified = DateTime.Now.AddHours(-2) },
                new { Name = "apache_error.log", Size = "12.8 MB", Modified = DateTime.Now.AddMinutes(-30) },
                new { Name = "mysql_error.log", Size = "8.5 MB", Modified = DateTime.Now.AddHours(-1) },
                new { Name = "postgresql.log", Size = "23.1 MB", Modified = DateTime.Now.AddMinutes(-15) },
                new { Name = "system.log", Size = "67.3 MB", Modified = DateTime.Now.AddMinutes(-5) },
                new { Name = "security.log", Size = "15.7 MB", Modified = DateTime.Now.AddMinutes(-10) }
            };

            foreach (var file in logFiles)
            {
                var listItem = new ListViewItem(file.Name);
                listItem.SubItems.Add(file.Size);
                listItem.SubItems.Add(file.Modified.ToString("dd.MM.yyyy HH:mm"));

                filesListView.Items.Add(listItem);
            }
        }

        // Event Handlers
        private void FilterChanged(object sender, EventArgs e)
        {
            ApplyFilters();
        }

        private void LogListView_RetrieveVirtualItem(object sender, RetrieveVirtualItemEventArgs e)
        {
            if (e.ItemIndex >= 0 && e.ItemIndex < filteredLogs.Count)
            {
                var log = filteredLogs[e.ItemIndex];
                var item = new ListViewItem(log.Timestamp.ToString("dd.MM.yyyy HH:mm:ss"));
                item.SubItems.Add(log.Level);
                item.SubItems.Add(log.Source);
                item.SubItems.Add(log.Message.Length > 100 ? log.Message.Substring(0, 97) + "..." : log.Message);
                item.SubItems.Add(log.IPAddress);
                item.SubItems.Add(log.User);

                // Color coding by level
                switch (log.Level)
                {
                    case "CRITICAL": item.ForeColor = Color.Red; break;
                    case "ERROR": item.ForeColor = Color.Orange; break;
                    case "WARNING": item.ForeColor = Color.Yellow; break;
                    case "DEBUG": item.ForeColor = Color.Gray; break;
                    default: item.ForeColor = Color.White; break;
                }

                e.Item = item;
            }
        }

        private void LogListView_SelectedIndexChanged(object sender, EventArgs e)
        {
            if (logListView.SelectedIndices.Count > 0)
            {
                var index = logListView.SelectedIndices[0];
                if (index >= 0 && index < filteredLogs.Count)
                {
                    var log = filteredLogs[index];
                    logDetailsRichTextBox.Text = $"=== LOG DETAYLARI ===\n\n" +
                        $"Zaman: {log.Timestamp:yyyy-MM-dd HH:mm:ss.fff}\n" +
                        $"Seviye: {log.Level}\n" +
                        $"Kaynak: {log.Source}\n" +
                        $"IP Adresi: {log.IPAddress}\n" +
                        $"Kullanıcı: {log.User}\n" +
                        $"Thread ID: {log.ThreadId}\n\n" +
                        $"Mesaj:\n{log.Message}\n\n" +
                        $"Detaylar:\n{log.Details}";
                }
            }
        }

        private void BtnRealTimeToggle_Click(object sender, EventArgs e)
        {
            isRealTimeMode = !isRealTimeMode;
            btnRealTimeToggle.Text = isRealTimeMode ? "Canlı İzleme: AÇIK" : "Canlı İzleme: KAPALI";
            btnRealTimeToggle.BackColor = isRealTimeMode ? Color.FromArgb(60, 179, 113) : Color.FromArgb(128, 128, 128);

            if (isRealTimeMode)
            {
                logRefreshTimer.Interval = 1000; // Faster refresh
            }
            else
            {
                logRefreshTimer.Interval = 5000; // Normal refresh
            }
        }

        private void BtnAdvancedSearch_Click(object sender, EventArgs e)
        {
            var dialog = new AdvancedSearchDialog();
            if (dialog.ShowDialog() == DialogResult.OK)
            {
                // Apply advanced search filters
                ApplyAdvancedFilters(dialog.SearchCriteria);
            }
        }

        private void ApplyAdvancedFilters(AdvancedSearchCriteria criteria)
        {
            // Implementation for advanced search
            MessageBox.Show("Gelişmiş arama kriterleri uygulandı!", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void BtnRefreshLogs_Click(object sender, EventArgs e)
        {
            LoadSampleLogData();
            MessageBox.Show("Loglar yenilendi!", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void BtnExportLogs_Click(object sender, EventArgs e)
        {
            try
            {
                var exportData = new
                {
                    ExportTime = DateTime.Now,
                    TotalLogs = filteredLogs.Count,
                    Filters = new
                    {
                        Source = cmbLogSource.Text,
                        Level = cmbLogLevel.Text,
                        TimeRange = cmbTimeRange.Text,
                        SearchText = txtSearchFilter.Text
                    },
                    Logs = filteredLogs.Take(1000) // Export max 1000 logs
                };

                string json = JsonConvert.SerializeObject(exportData, Formatting.Indented);
                string filename = $"log_export_{DateTime.Now:yyyyMMdd_HHmmss}.json";
                
                File.WriteAllText(filename, json);
                MessageBox.Show($"Loglar başarıyla dışa aktarıldı: {filename}", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Export hatası: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void BtnClearLogs_Click(object sender, EventArgs e)
        {
            var result = MessageBox.Show("Tüm logları temizlemek istediğinizden emin misiniz?", 
                "Logları Temizle", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
            
            if (result == DialogResult.Yes)
            {
                logEntries.Clear();
                filteredLogs.Clear();
                logListView.VirtualListSize = 0;
                logDetailsRichTextBox.Clear();
                MessageBox.Show("Tüm loglar temizlendi.", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void LogTrendPanel_Paint(object sender, PaintEventArgs e)
        {
            // Simple trend chart drawing
            var g = e.Graphics;
            var pen = new Pen(Color.Cyan, 2);
            var brush = new SolidBrush(Color.White);
            
            g.Clear(Color.FromArgb(30, 30, 30));
            
            // Draw sample trend line
            var points = new PointF[24];
            var random = new Random();
            for (int i = 0; i < 24; i++)
            {
                points[i] = new PointF(
                    30 + i * (logTrendPanel.Width - 60) / 23,
                    logTrendPanel.Height - 50 - random.Next(0, logTrendPanel.Height - 100)
                );
            }
            
            if (points.Length > 1)
                g.DrawLines(pen, points);
            
            // Draw axis labels
            g.DrawString("24h", new Font("Segoe UI", 8), brush, 10, logTrendPanel.Height - 30);
            g.DrawString("Now", new Font("Segoe UI", 8), brush, logTrendPanel.Width - 35, logTrendPanel.Height - 30);
            
            pen.Dispose();
            brush.Dispose();
        }

        private void LogDistributionPanel_Paint(object sender, PaintEventArgs e)
        {
            // Simple pie chart for log source distribution
            var g = e.Graphics;
            var brushes = new SolidBrush[]
            {
                new SolidBrush(Color.Red),
                new SolidBrush(Color.Orange),
                new SolidBrush(Color.Yellow),
                new SolidBrush(Color.Green),
                new SolidBrush(Color.Blue),
                new SolidBrush(Color.Purple)
            };
            
            g.Clear(Color.FromArgb(30, 30, 30));
            
            var rect = new Rectangle(50, 30, 200, 200);
            var startAngle = 0f;
            var angles = new float[] { 60, 80, 45, 90, 50, 35 }; // Sample distribution
            
            for (int i = 0; i < angles.Length; i++)
            {
                g.FillPie(brushes[i], rect, startAngle, angles[i]);
                startAngle += angles[i];
            }
            
            // Draw legend
            var sources = new[] { "Apache", "MySQL", "PostgreSQL", "System", "Security", "Application" };
            for (int i = 0; i < sources.Length; i++)
            {
                g.FillRectangle(brushes[i], 270, 50 + i * 25, 15, 15);
                g.DrawString(sources[i], new Font("Segoe UI", 9), new SolidBrush(Color.White), 290, 48 + i * 25);
            }
            
            foreach (var brush in brushes)
                brush.Dispose();
        }

        protected override void OnFormClosing(FormClosingEventArgs e)
        {
            logRefreshTimer?.Stop();
            logRefreshTimer?.Dispose();
            cancellationTokenSource?.Cancel();
            
            foreach (var watcher in fileWatchers.Values)
            {
                watcher?.Dispose();
            }
            
            base.OnFormClosing(e);
        }
    }

    // Data Models
    public class LogEntry
    {
        public DateTime Timestamp { get; set; }
        public string Level { get; set; } = "";
        public string Source { get; set; } = "";
        public string Message { get; set; } = "";
        public string IPAddress { get; set; } = "";
        public string User { get; set; } = "";
        public string ThreadId { get; set; } = "";
        public string Details { get; set; } = "";
    }

    public class LogStatistics
    {
        public int TotalLogs { get; set; }
        public int ErrorCount { get; set; }
        public int WarningCount { get; set; }
        public int InfoCount { get; set; }
        public Dictionary<string, int> SourceDistribution { get; set; } = new Dictionary<string, int>();
        public Dictionary<DateTime, int> HourlyTrend { get; set; } = new Dictionary<DateTime, int>();
    }

    public class AdvancedSearchCriteria
    {
        public string RegexPattern { get; set; } = "";
        public List<string> IncludeKeywords { get; set; } = new List<string>();
        public List<string> ExcludeKeywords { get; set; } = new List<string>();
        public bool CaseSensitive { get; set; } = false;
        public string IPRange { get; set; } = "";
        public List<string> Users { get; set; } = new List<string>();
    }

    // Advanced Search Dialog
    public class AdvancedSearchDialog : Form
    {
        public AdvancedSearchCriteria SearchCriteria { get; private set; } = new AdvancedSearchCriteria();

        public AdvancedSearchDialog()
        {
            InitializeDialog();
        }

        private void InitializeDialog()
        {
            this.Text = "Gelişmiş Log Arama";
            this.Size = new Size(500, 400);
            this.StartPosition = FormStartPosition.CenterParent;
            this.BackColor = Color.FromArgb(45, 45, 48);
            this.ForeColor = Color.White;
            this.FormBorderStyle = FormBorderStyle.FixedDialog;
            this.MaximizeBox = false;
            this.MinimizeBox = false;

            // Implementation would go here
            var lblInfo = new Label
            {
                Text = "Gelişmiş arama özellikleri henüz geliştirme aşamasında.",
                Location = new Point(20, 20),
                Size = new Size(400, 40),
                ForeColor = Color.LightGray
            };

            var btnOK = new Button
            {
                Text = "Tamam",
                Location = new Point(300, 320),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(60, 179, 113),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                DialogResult = DialogResult.OK
            };

            var btnCancel = new Button
            {
                Text = "İptal",
                Location = new Point(390, 320),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                DialogResult = DialogResult.Cancel
            };

            this.Controls.AddRange(new Control[] { lblInfo, btnOK, btnCancel });
        }
    }
}