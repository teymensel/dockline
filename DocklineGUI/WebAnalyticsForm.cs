using System;
using System.Collections.Generic;
using System.Drawing;
using System.Linq;
using System.Net;
using System.Windows.Forms;
using System.Threading.Tasks;
using System.IO;
using System.Text.Json;
using System.Net.NetworkInformation;
using System.Globalization;

namespace DocklineGUI
{
    public partial class WebAnalyticsForm : Form
    {
        private System.Windows.Forms.Timer analyticsTimer;
        private TabControl tabControl;
        private List<VisitorSession> activeSessions;
        private List<PageView> pageViews;
        private List<TrafficData> trafficHistory;
        private Dictionary<string, int> countryStats;
        private Dictionary<string, int> browserStats;
        
        // Main Analytics Tab Controls
        private ListView activeUsersListView;
        private ListView pageViewsListView;
        private ListView topPagesListView;
        private Label lblTotalVisitors;
        private Label lblActiveUsers;
        private Label lblPageViews;
        private Label lblBounceRate;
        private Label lblAvgSessionDuration;
        private Label lblTopCountry;
        private Label lblTopBrowser;
        private Label lblBandwidthUsage;
        
        // Real-time Traffic Tab
        private Panel trafficGraphPanel;
        private ListView realTimeEventsListView;
        private Label lblCurrentRPS;
        private Label lblPeakRPS;
        private ProgressBar serverLoadBar;
        
        // Geographic Analytics Tab
        private ListView countryListView;
        private Panel worldMapPanel;
        private ListView cityListView;
        
        // Browser & Device Analytics Tab
        private ListView browserListView;
        private ListView deviceListView;
        private ListView osListView;
        private Panel browserChartPanel;
        
        // Controls
        private Button btnRefreshAnalytics;
        private Button btnExportReport;
        private Button btnRealtimeToggle;
        private Button btnBlockCountry;
        private Button btnSettings;
        private ComboBox cmbTimeRange;
        private DateTimePicker dtpFromDate;
        private DateTimePicker dtpToDate;
        private CheckBox chkAutoRefresh;
        
        private bool isRealtimeEnabled = true;
        private Random random = new Random();

        public WebAnalyticsForm()
        {
            InitializeComponent();
            InitializeAnalytics();
            LoadSampleData();
            StartAnalyticsTimer();
        }

        private void InitializeComponent()
        {
            this.Size = new Size(1200, 800);
            this.Text = "Dockline Web Analytics Dashboard - v1.0";
            this.BackColor = Color.FromArgb(30, 30, 30);
            this.ForeColor = Color.White;
            this.StartPosition = FormStartPosition.CenterScreen;
            this.ShowIcon = false;
            this.MaximizeBox = true;
            this.MinimizeBox = true;

            CreateTabControl();
            CreateMainAnalyticsTab();
            CreateRealTimeTrafficTab();
            CreateGeographicTab();
            CreateBrowserDeviceTab();
            CreateControlsPanel();
        }

        private void CreateTabControl()
        {
            tabControl = new TabControl
            {
                Dock = DockStyle.Fill,
                BackColor = Color.FromArgb(45, 45, 45),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 9F, FontStyle.Regular)
            };

            var mainAnalyticsTab = new TabPage("📊 Genel Analitik")
            {
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White
            };

            var realTimeTab = new TabPage("⚡ Gerçek Zamanlı Trafik")
            {
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White
            };

            var geographicTab = new TabPage("🌍 Coğrafi Analiz")
            {
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White
            };

            var browserDeviceTab = new TabPage("💻 Tarayıcı & Cihaz")
            {
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White
            };

            tabControl.TabPages.AddRange(new TabPage[] { mainAnalyticsTab, realTimeTab, geographicTab, browserDeviceTab });
            this.Controls.Add(tabControl);
        }

        private void CreateMainAnalyticsTab()
        {
            var tab = tabControl.TabPages[0];
            
            // Statistics Panel (Top)
            var statsPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 120,
                BackColor = Color.FromArgb(40, 40, 40),
                Padding = new Padding(10)
            };

            // Create stat boxes
            int statBoxWidth = 140;
            int statBoxHeight = 80;
            string[] statLabels = { "Toplam Ziyaretçi", "Aktif Kullanıcı", "Sayfa Görüntüleme", "Çıkma Oranı", "Ort. Oturum", "En Çok Ülke", "En Çok Tarayıcı", "Bant Genişliği" };
            Label[] statValueLabels = new Label[8];
            
            for (int i = 0; i < 8; i++)
            {
                var statBox = new Panel
                {
                    Size = new Size(statBoxWidth, statBoxHeight),
                    Location = new Point(10 + (i % 4) * (statBoxWidth + 10), 10 + (i / 4) * 45),
                    BackColor = Color.FromArgb(50, 50, 50),
                    BorderStyle = BorderStyle.FixedSingle
                };

                var titleLabel = new Label
                {
                    Text = statLabels[i],
                    ForeColor = Color.LightGray,
                    Font = new Font("Segoe UI", 8F, FontStyle.Regular),
                    Location = new Point(5, 5),
                    Size = new Size(statBoxWidth - 10, 15),
                    TextAlign = ContentAlignment.MiddleCenter
                };

                statValueLabels[i] = new Label
                {
                    Text = "0",
                    ForeColor = Color.Cyan,
                    Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                    Location = new Point(5, 25),
                    Size = new Size(statBoxWidth - 10, 25),
                    TextAlign = ContentAlignment.MiddleCenter
                };

                statBox.Controls.AddRange(new Control[] { titleLabel, statValueLabels[i] });
                statsPanel.Controls.Add(statBox);
            }

            // Assign references
            lblTotalVisitors = statValueLabels[0];
            lblActiveUsers = statValueLabels[1];
            lblPageViews = statValueLabels[2];
            lblBounceRate = statValueLabels[3];
            lblAvgSessionDuration = statValueLabels[4];
            lblTopCountry = statValueLabels[5];
            lblTopBrowser = statValueLabels[6];
            lblBandwidthUsage = statValueLabels[7];

            // Main Content Panel
            var contentPanel = new Panel
            {
                Dock = DockStyle.Fill,
                Padding = new Padding(10)
            };

            // Active Users List (Left)
            var activeUsersGroup = new GroupBox
            {
                Text = "🔴 Aktif Kullanıcılar",
                ForeColor = Color.White,
                Location = new Point(10, 10),
                Size = new Size(360, 250),
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };

            activeUsersListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Dock = DockStyle.Fill,
                Font = new Font("Consolas", 8F)
            };

            activeUsersListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "IP Adresi", Width = 90 },
                new ColumnHeader { Text = "Ülke", Width = 60 },
                new ColumnHeader { Text = "Sayfa", Width = 100 },
                new ColumnHeader { Text = "Süre", Width = 50 },
                new ColumnHeader { Text = "Tarayıcı", Width = 60 }
            });

            activeUsersGroup.Controls.Add(activeUsersListView);

            // Page Views List (Center)
            var pageViewsGroup = new GroupBox
            {
                Text = "📄 En Çok Görüntülenen Sayfalar",
                ForeColor = Color.White,
                Location = new Point(380, 10),
                Size = new Size(360, 250),
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };

            topPagesListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Dock = DockStyle.Fill,
                Font = new Font("Consolas", 8F)
            };

            topPagesListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Sayfa", Width = 200 },
                new ColumnHeader { Text = "Görüntüleme", Width = 70 },
                new ColumnHeader { Text = "Ort. Süre", Width = 70 }
            });

            pageViewsGroup.Controls.Add(topPagesListView);

            // Recent Page Views (Right)
            var recentViewsGroup = new GroupBox
            {
                Text = "⏰ Son Sayfa Görüntülemeleri",
                ForeColor = Color.White,
                Location = new Point(750, 10),
                Size = new Size(400, 250),
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };

            pageViewsListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Dock = DockStyle.Fill,
                Font = new Font("Consolas", 8F)
            };

            pageViewsListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Zaman", Width = 70 },
                new ColumnHeader { Text = "IP", Width = 90 },
                new ColumnHeader { Text = "Sayfa", Width = 120 },
                new ColumnHeader { Text = "Referrer", Width = 100 }
            });

            recentViewsGroup.Controls.Add(pageViewsListView);

            contentPanel.Controls.AddRange(new Control[] { activeUsersGroup, pageViewsGroup, recentViewsGroup });
            tab.Controls.AddRange(new Control[] { statsPanel, contentPanel });
        }

        private void CreateRealTimeTrafficTab()
        {
            var tab = tabControl.TabPages[1];
            
            // Real-time stats panel
            var realtimeStatsPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 80,
                BackColor = Color.FromArgb(40, 40, 40),
                Padding = new Padding(10)
            };

            lblCurrentRPS = new Label
            {
                Text = "0 RPS",
                Font = new Font("Segoe UI", 16F, FontStyle.Bold),
                ForeColor = Color.Lime,
                Location = new Point(20, 20),
                Size = new Size(150, 40)
            };

            lblPeakRPS = new Label
            {
                Text = "Peak: 0 RPS",
                Font = new Font("Segoe UI", 12F, FontStyle.Regular),
                ForeColor = Color.Orange,
                Location = new Point(200, 30),
                Size = new Size(150, 30)
            };

            serverLoadBar = new ProgressBar
            {
                Location = new Point(400, 35),
                Size = new Size(200, 20),
                Style = ProgressBarStyle.Continuous,
                ForeColor = Color.Cyan
            };

            var loadLabel = new Label
            {
                Text = "Sunucu Yükü:",
                ForeColor = Color.White,
                Location = new Point(400, 15),
                Size = new Size(100, 20)
            };

            realtimeStatsPanel.Controls.AddRange(new Control[] { lblCurrentRPS, lblPeakRPS, serverLoadBar, loadLabel });

            // Traffic graph panel
            trafficGraphPanel = new Panel
            {
                Location = new Point(10, 10),
                Size = new Size(600, 300),
                BackColor = Color.FromArgb(20, 20, 20),
                BorderStyle = BorderStyle.FixedSingle
            };
            trafficGraphPanel.Paint += TrafficGraphPanel_Paint;

            // Real-time events list
            var eventsGroup = new GroupBox
            {
                Text = "🔴 Gerçek Zamanlı Olaylar",
                ForeColor = Color.White,
                Location = new Point(620, 10),
                Size = new Size(500, 400),
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };

            realTimeEventsListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Dock = DockStyle.Fill,
                Font = new Font("Consolas", 8F)
            };

            realTimeEventsListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Zaman", Width = 80 },
                new ColumnHeader { Text = "Olay", Width = 100 },
                new ColumnHeader { Text = "IP", Width = 100 },
                new ColumnHeader { Text = "Detay", Width = 200 }
            });

            eventsGroup.Controls.Add(realTimeEventsListView);

            var contentPanel = new Panel
            {
                Dock = DockStyle.Fill,
                Padding = new Padding(10)
            };
            contentPanel.Controls.AddRange(new Control[] { trafficGraphPanel, eventsGroup });

            tab.Controls.AddRange(new Control[] { realtimeStatsPanel, contentPanel });
        }

        private void CreateGeographicTab()
        {
            var tab = tabControl.TabPages[2];
            
            // Country stats list (Left)
            var countryGroup = new GroupBox
            {
                Text = "🌍 Ülke Bazında İstatistikler",
                ForeColor = Color.White,
                Location = new Point(10, 10),
                Size = new Size(350, 400),
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };

            countryListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Dock = DockStyle.Fill,
                Font = new Font("Consolas", 8F)
            };

            countryListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Ülke", Width = 120 },
                new ColumnHeader { Text = "Ziyaretçi", Width = 70 },
                new ColumnHeader { Text = "Yüzde", Width = 60 },
                new ColumnHeader { Text = "Sayfa/Oturum", Width = 80 }
            });

            countryGroup.Controls.Add(countryListView);

            // World map visualization (Center)
            worldMapPanel = new Panel
            {
                Location = new Point(370, 10),
                Size = new Size(400, 300),
                BackColor = Color.FromArgb(20, 20, 20),
                BorderStyle = BorderStyle.FixedSingle
            };
            worldMapPanel.Paint += WorldMapPanel_Paint;

            // City stats list (Right)
            var cityGroup = new GroupBox
            {
                Text = "🏙️ Şehir Bazında İstatistikler",
                ForeColor = Color.White,
                Location = new Point(780, 10),
                Size = new Size(350, 400),
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };

            cityListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Dock = DockStyle.Fill,
                Font = new Font("Consolas", 8F)
            };

            cityListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Şehir", Width = 120 },
                new ColumnHeader { Text = "Ülke", Width = 80 },
                new ColumnHeader { Text = "Ziyaretçi", Width = 60 },
                new ColumnHeader { Text = "Yüzde", Width = 50 }
            });

            cityGroup.Controls.Add(cityListView);

            tab.Controls.AddRange(new Control[] { countryGroup, worldMapPanel, cityGroup });
        }

        private void CreateBrowserDeviceTab()
        {
            var tab = tabControl.TabPages[3];
            
            // Browser stats (Top Left)
            var browserGroup = new GroupBox
            {
                Text = "🌐 Tarayıcı İstatistikleri",
                ForeColor = Color.White,
                Location = new Point(10, 10),
                Size = new Size(350, 200),
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };

            browserListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Dock = DockStyle.Fill,
                Font = new Font("Consolas", 8F)
            };

            browserListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Tarayıcı", Width = 100 },
                new ColumnHeader { Text = "Sürüm", Width = 80 },
                new ColumnHeader { Text = "Kullanıcı", Width = 60 },
                new ColumnHeader { Text = "Yüzde", Width = 50 }
            });

            browserGroup.Controls.Add(browserListView);

            // Device stats (Top Right)
            var deviceGroup = new GroupBox
            {
                Text = "📱 Cihaz İstatistikleri",
                ForeColor = Color.White,
                Location = new Point(370, 10),
                Size = new Size(350, 200),
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };

            deviceListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Dock = DockStyle.Fill,
                Font = new Font("Consolas", 8F)
            };

            deviceListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Cihaz Türü", Width = 100 },
                new ColumnHeader { Text = "Model", Width = 100 },
                new ColumnHeader { Text = "Kullanıcı", Width = 60 },
                new ColumnHeader { Text = "Yüzde", Width = 50 }
            });

            deviceGroup.Controls.Add(deviceListView);

            // OS stats (Bottom Left)
            var osGroup = new GroupBox
            {
                Text = "💻 İşletim Sistemi İstatistikleri",
                ForeColor = Color.White,
                Location = new Point(10, 220),
                Size = new Size(350, 200),
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };

            osListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Dock = DockStyle.Fill,
                Font = new Font("Consolas", 8F)
            };

            osListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "İşletim Sistemi", Width = 120 },
                new ColumnHeader { Text = "Sürüm", Width = 80 },
                new ColumnHeader { Text = "Kullanıcı", Width = 60 },
                new ColumnHeader { Text = "Yüzde", Width = 50 }
            });

            osGroup.Controls.Add(osListView);

            // Browser chart (Bottom Right)
            browserChartPanel = new Panel
            {
                Location = new Point(370, 220),
                Size = new Size(350, 200),
                BackColor = Color.FromArgb(20, 20, 20),
                BorderStyle = BorderStyle.FixedSingle
            };
            browserChartPanel.Paint += BrowserChartPanel_Paint;

            tab.Controls.AddRange(new Control[] { browserGroup, deviceGroup, osGroup, browserChartPanel });
        }

        private void CreateControlsPanel()
        {
            var controlsPanel = new Panel
            {
                Dock = DockStyle.Bottom,
                Height = 60,
                BackColor = Color.FromArgb(45, 45, 45),
                Padding = new Padding(10)
            };

            // Refresh button
            btnRefreshAnalytics = new Button
            {
                Text = "🔄 Yenile",
                Size = new Size(100, 35),
                Location = new Point(10, 15),
                BackColor = Color.FromArgb(0, 120, 215),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };
            btnRefreshAnalytics.FlatAppearance.BorderSize = 0;
            btnRefreshAnalytics.Click += BtnRefreshAnalytics_Click;

            // Export button
            btnExportReport = new Button
            {
                Text = "📊 Rapor Al",
                Size = new Size(100, 35),
                Location = new Point(120, 15),
                BackColor = Color.FromArgb(16, 124, 16),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };
            btnExportReport.FlatAppearance.BorderSize = 0;
            btnExportReport.Click += BtnExportReport_Click;

            // Realtime toggle
            btnRealtimeToggle = new Button
            {
                Text = "⏸️ Duraklat",
                Size = new Size(100, 35),
                Location = new Point(230, 15),
                BackColor = Color.FromArgb(196, 43, 28),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };
            btnRealtimeToggle.FlatAppearance.BorderSize = 0;
            btnRealtimeToggle.Click += BtnRealtimeToggle_Click;

            // Block country button
            btnBlockCountry = new Button
            {
                Text = "🚫 Ülke Engelle",
                Size = new Size(120, 35),
                Location = new Point(340, 15),
                BackColor = Color.FromArgb(255, 140, 0),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };
            btnBlockCountry.FlatAppearance.BorderSize = 0;
            btnBlockCountry.Click += BtnBlockCountry_Click;

            // Settings button
            btnSettings = new Button
            {
                Text = "⚙️ Ayarlar",
                Size = new Size(100, 35),
                Location = new Point(470, 15),
                BackColor = Color.FromArgb(85, 85, 85),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };
            btnSettings.FlatAppearance.BorderSize = 0;
            btnSettings.Click += BtnSettings_Click;

            // Time range selector
            var timeRangeLabel = new Label
            {
                Text = "Zaman Aralığı:",
                ForeColor = Color.White,
                Location = new Point(600, 20),
                Size = new Size(100, 20)
            };

            cmbTimeRange = new ComboBox
            {
                Location = new Point(700, 18),
                Size = new Size(120, 25),
                DropDownStyle = ComboBoxStyle.DropDownList,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White
            };
            cmbTimeRange.Items.AddRange(new string[] { "Son 1 Saat", "Son 24 Saat", "Son 7 Gün", "Son 30 Gün", "Özel Aralık" });
            cmbTimeRange.SelectedIndex = 1;
            cmbTimeRange.SelectedIndexChanged += CmbTimeRange_SelectedIndexChanged;

            // Auto refresh checkbox
            chkAutoRefresh = new CheckBox
            {
                Text = "Otomatik Yenile",
                ForeColor = Color.White,
                Location = new Point(850, 20),
                Size = new Size(120, 25),
                Checked = true
            };
            chkAutoRefresh.CheckedChanged += ChkAutoRefresh_CheckedChanged;

            controlsPanel.Controls.AddRange(new Control[] {
                btnRefreshAnalytics, btnExportReport, btnRealtimeToggle, btnBlockCountry, btnSettings,
                timeRangeLabel, cmbTimeRange, chkAutoRefresh
            });

            this.Controls.Add(controlsPanel);
        }

        private void InitializeAnalytics()
        {
            activeSessions = new List<VisitorSession>();
            pageViews = new List<PageView>();
            trafficHistory = new List<TrafficData>();
            countryStats = new Dictionary<string, int>();
            browserStats = new Dictionary<string, int>();
        }

        private void LoadSampleData()
        {
            // Sample countries
            string[] countries = { "Turkey", "Germany", "USA", "UK", "France", "Russia", "Canada", "Australia", "Japan", "Brazil" };
            string[] cities = { "Istanbul", "Berlin", "New York", "London", "Paris", "Moscow", "Toronto", "Sydney", "Tokyo", "São Paulo" };
            string[] browsers = { "Chrome", "Firefox", "Safari", "Edge", "Opera" };
            string[] devices = { "Desktop", "Mobile", "Tablet" };
            string[] pages = { "/", "/products", "/about", "/contact", "/login", "/dashboard", "/blog", "/support" };

            // Generate sample active sessions
            for (int i = 0; i < 25; i++)
            {
                var session = new VisitorSession
                {
                    IPAddress = $"192.168.{random.Next(1, 255)}.{random.Next(1, 255)}",
                    Country = countries[random.Next(countries.Length)],
                    Browser = browsers[random.Next(browsers.Length)],
                    CurrentPage = pages[random.Next(pages.Length)],
                    SessionDuration = random.Next(30, 7200), // 30 seconds to 2 hours
                    Referrer = random.Next(3) == 0 ? "direct" : "google.com",
                    Status = "Aktif"
                };
                activeSessions.Add(session);
            }

            // Generate sample page views
            for (int i = 0; i < 100; i++)
            {
                var pageView = new PageView
                {
                    Page = pages[random.Next(pages.Length)],
                    Views = random.Next(100, 2000),
                    UniqueViews = random.Next(50, 1000),
                    AvgDuration = random.Next(30, 600),
                    BounceRate = random.Next(20, 80),
                    Change = random.Next(-50, 100),
                    Trend = random.Next(2) == 0 ? "↗️" : "↘️"
                };
                pageViews.Add(pageView);
            }

            // Generate traffic history
            for (int i = 0; i < 60; i++)
            {
                trafficHistory.Add(new TrafficData
                {
                    Timestamp = DateTime.Now.AddMinutes(-i),
                    RequestsPerSecond = random.Next(5, 50),
                    BytesPerSecond = random.Next(1024, 102400),
                    ActiveConnections = random.Next(10, 200)
                });
            }

            // Update country stats
            foreach (var session in activeSessions)
            {
                if (countryStats.ContainsKey(session.Country))
                    countryStats[session.Country]++;
                else
                    countryStats[session.Country] = 1;
            }

            // Update browser stats
            foreach (var session in activeSessions)
            {
                if (browserStats.ContainsKey(session.Browser))
                    browserStats[session.Browser]++;
                else
                    browserStats[session.Browser] = 1;
            }
        }

        private void StartAnalyticsTimer()
        {
            analyticsTimer = new System.Windows.Forms.Timer
            {
                Interval = 3000 // Update every 3 seconds
            };
            analyticsTimer.Tick += AnalyticsTimer_Tick;
            analyticsTimer.Start();
        }

        private void AnalyticsTimer_Tick(object sender, EventArgs e)
        {
            if (!isRealtimeEnabled) return;

            try
            {
                UpdateAnalyticsData();
                RefreshAllDisplays();
            }
            catch (Exception ex)
            {
                // Log error silently
                System.Diagnostics.Debug.WriteLine($"Analytics update error: {ex.Message}");
            }
        }

        private void UpdateAnalyticsData()
        {
            // Simulate new traffic
            if (random.Next(10) < 7) // 70% chance of new activity
            {
                // Add new page view
                string[] pages = { "/", "/products", "/about", "/contact", "/login", "/dashboard", "/blog", "/support" };
                string[] browsers = { "Chrome", "Firefox", "Safari", "Edge", "Opera" };
                
                var newPageView = new PageView
                {
                    Page = pages[random.Next(pages.Length)],
                    Views = random.Next(100, 2000),
                    UniqueViews = random.Next(50, 1000),
                    AvgDuration = random.Next(30, 600),
                    BounceRate = random.Next(20, 80),
                    Change = random.Next(-50, 100),
                    Trend = random.Next(2) == 0 ? "↗️" : "↘️"
                };
                pageViews.Insert(0, newPageView);

                // Keep only recent page views
                if (pageViews.Count > 200)
                    pageViews.RemoveRange(200, pageViews.Count - 200);
            }

            // Update traffic history
            var newTrafficData = new TrafficData
            {
                Timestamp = DateTime.Now,
                RequestsPerSecond = random.Next(5, 80),
                BytesPerSecond = random.Next(1024, 204800),
                ActiveConnections = activeSessions.Count(s => s.Status == "Aktif")
            };
            trafficHistory.Insert(0, newTrafficData);

            // Keep only last hour of traffic data
            if (trafficHistory.Count > 60)
                trafficHistory.RemoveRange(60, trafficHistory.Count - 60);

            // Simulate session changes
            foreach (var session in activeSessions.ToList())
            {
                session.SessionDuration += random.Next(0, 30);
                
                // Mark inactive if session duration > 300 seconds (5 minutes)
                if (session.SessionDuration > 300)
                {
                    session.Status = "İnaktif";
                }
                
                // Remove very old sessions (> 30 minutes = 1800 seconds)
                if (session.SessionDuration > 1800)
                {
                    activeSessions.Remove(session);
                }
            }
        }

        private void RefreshAllDisplays()
        {
            UpdateMainAnalyticsDisplay();
            UpdateRealTimeDisplay();
            UpdateGeographicDisplay();
            UpdateBrowserDeviceDisplay();
        }

        private void UpdateMainAnalyticsDisplay()
        {
            // Update statistics
            var activeCount = activeSessions.Count(s => s.Status == "Active");
            var totalViews = pageViews.Count;
            var uniqueVisitors = activeSessions.GroupBy(s => s.IPAddress).Count();
            
            lblTotalVisitors.Text = uniqueVisitors.ToString();
            lblActiveUsers.Text = activeCount.ToString();
            lblPageViews.Text = totalViews.ToString();
            lblBounceRate.Text = $"{random.Next(25, 65)}%";
            lblAvgSessionDuration.Text = $"{random.Next(2, 8)}:30";
            lblTopCountry.Text = countryStats.OrderByDescending(c => c.Value).FirstOrDefault().Key ?? "N/A";
            lblTopBrowser.Text = browserStats.OrderByDescending(b => b.Value).FirstOrDefault().Key ?? "N/A";
            lblBandwidthUsage.Text = $"{random.Next(50, 500)} MB/s";

            // Update active users list
            activeUsersListView.Items.Clear();
            foreach (var session in activeSessions.Where(s => s.Status == "Active").Take(15))
            {
                var item = new ListViewItem(session.IPAddress);
                item.SubItems.Add(session.Country);
                item.SubItems.Add(session.CurrentPage);
                item.SubItems.Add($"{session.SessionDuration / 60:F0}m");
                item.SubItems.Add(session.Browser);
                item.ForeColor = session.Status == "Active" ? Color.Lime : Color.Gray;
                activeUsersListView.Items.Add(item);
            }

            // Update top pages list
            topPagesListView.Items.Clear();
            var pageStats = pageViews.GroupBy(pv => pv.Page)
                .Select(g => new { Page = g.Key, Count = g.Count(), AvgDuration = g.Average(pv => pv.AvgDuration) })
                .OrderByDescending(ps => ps.Count)
                .Take(10);

            foreach (var pageStat in pageStats)
            {
                var item = new ListViewItem(pageStat.Page);
                item.SubItems.Add(pageStat.Count.ToString());
                item.SubItems.Add($"{pageStat.AvgDuration:F0}s");
                topPagesListView.Items.Add(item);
            }

            // Update recent page views
            pageViewsListView.Items.Clear();
            foreach (var pageView in pageViews.Take(15))
            {
                var item = new ListViewItem(DateTime.Now.AddMinutes(-random.Next(0, 60)).ToString("HH:mm:ss"));
                item.SubItems.Add("192.168.1." + random.Next(1, 255));
                item.SubItems.Add(pageView.Page);
                item.SubItems.Add("google.com");
                pageViewsListView.Items.Add(item);
            }
        }

        private void UpdateRealTimeDisplay()
        {
            if (trafficHistory.Count > 0)
            {
                var latest = trafficHistory.First();
                var peak = trafficHistory.Max(t => t.RequestsPerSecond);
                
                lblCurrentRPS.Text = $"{latest.RequestsPerSecond} RPS";
                lblPeakRPS.Text = $"Peak: {peak} RPS";
                serverLoadBar.Value = Math.Min(100, (latest.RequestsPerSecond * 100) / Math.Max(peak, 1));
            }

            trafficGraphPanel.Invalidate(); // Trigger repaint

            // Add real-time events
            if (realTimeEventsListView.Items.Count > 50)
            {
                realTimeEventsListView.Items.RemoveAt(realTimeEventsListView.Items.Count - 1);
            }

            if (random.Next(10) < 4) // 40% chance of new event
            {
                string[] events = { "Page View", "Login", "Purchase", "Error 404", "Search", "Download" };
                var eventType = events[random.Next(events.Length)];
                var ip = $"192.168.{random.Next(1, 255)}.{random.Next(1, 255)}";
                var detail = eventType == "Error 404" ? "/missing-page" : eventType == "Purchase" ? "$29.99" : "Success";

                var item = new ListViewItem(DateTime.Now.ToString("HH:mm:ss"));
                item.SubItems.Add(eventType);
                item.SubItems.Add(ip);
                item.SubItems.Add(detail);
                
                // Color coding
                if (eventType.Contains("Error"))
                    item.ForeColor = Color.Red;
                else if (eventType == "Purchase")
                    item.ForeColor = Color.Lime;
                else
                    item.ForeColor = Color.White;

                realTimeEventsListView.Items.Insert(0, item);
            }
        }

        private void UpdateGeographicDisplay()
        {
            // Update country list
            countryListView.Items.Clear();
            var totalUsers = activeSessions.Count;
            foreach (var countryStat in countryStats.OrderByDescending(c => c.Value))
            {
                var item = new ListViewItem(countryStat.Key);
                item.SubItems.Add(countryStat.Value.ToString());
                item.SubItems.Add($"{(countryStat.Value * 100.0 / Math.Max(totalUsers, 1)):F1}%");
                item.SubItems.Add($"{random.Next(1, 5)}.{random.Next(1, 9)}");
                countryListView.Items.Add(item);
            }

            // Update city list
            cityListView.Items.Clear();
            var cityStats = activeSessions.GroupBy(s => s.Country).ToDictionary(g => g.Key, g => g.Count());
            foreach (var cityStat in cityStats.OrderByDescending(c => c.Value).Take(15))
            {
                var session = activeSessions.First(s => s.Country == cityStat.Key);
                var item = new ListViewItem(cityStat.Key);
                item.SubItems.Add(session.Country);
                item.SubItems.Add(cityStat.Value.ToString());
                item.SubItems.Add($"{(cityStat.Value * 100.0 / Math.Max(totalUsers, 1)):F1}%");
                cityListView.Items.Add(item);
            }

            worldMapPanel.Invalidate();
        }

        private void UpdateBrowserDeviceDisplay()
        {
            // Update browser list
            browserListView.Items.Clear();
            var browserVersions = activeSessions.GroupBy(s => s.Browser).ToDictionary(g => g.Key, g => g.Count());
            var totalSessions = activeSessions.Count;
            
            foreach (var browserStat in browserVersions.OrderByDescending(b => b.Value))
            {
                var item = new ListViewItem(browserStat.Key);
                item.SubItems.Add($"{random.Next(80, 120)}.0");
                item.SubItems.Add(browserStat.Value.ToString());
                item.SubItems.Add($"{(browserStat.Value * 100.0 / Math.Max(totalSessions, 1)):F1}%");
                browserListView.Items.Add(item);
            }

            // Update device list
            deviceListView.Items.Clear();
            var deviceStats = activeSessions.GroupBy(s => s.Browser).ToDictionary(g => g.Key, g => g.Count());
            string[] deviceModels = { "iPhone 13", "Samsung Galaxy", "iPad", "MacBook Pro", "Windows PC", "Android Tablet" };
            
            foreach (var deviceStat in deviceStats.OrderByDescending(d => d.Value))
            {
                var item = new ListViewItem(deviceStat.Key);
                item.SubItems.Add(deviceModels[random.Next(deviceModels.Length)]);
                item.SubItems.Add(deviceStat.Value.ToString());
                item.SubItems.Add($"{(deviceStat.Value * 100.0 / Math.Max(totalSessions, 1)):F1}%");
                deviceListView.Items.Add(item);
            }

            // Update OS list
            osListView.Items.Clear();
            string[] operatingSystems = { "Windows", "macOS", "iOS", "Android", "Linux" };
            foreach (var os in operatingSystems)
            {
                var count = random.Next(1, totalSessions / 2);
                var item = new ListViewItem(os);
                item.SubItems.Add($"{random.Next(10, 15)}.{random.Next(0, 9)}");
                item.SubItems.Add(count.ToString());
                item.SubItems.Add($"{(count * 100.0 / Math.Max(totalSessions, 1)):F1}%");
                osListView.Items.Add(item);
            }

            browserChartPanel.Invalidate();
        }

        // Event handlers
        private void BtnRefreshAnalytics_Click(object sender, EventArgs e)
        {
            LoadSampleData();
            RefreshAllDisplays();
            MessageBox.Show("Analitik veriler yenilendi!", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void BtnExportReport_Click(object sender, EventArgs e)
        {
            try
            {
                var report = GenerateAnalyticsReport();
                var fileName = $"dockline_analytics_{DateTime.Now:yyyyMMdd_HHmmss}.json";
                File.WriteAllText(fileName, report);
                MessageBox.Show($"Rapor kaydedildi: {fileName}", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Rapor kaydedilemedi: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void BtnRealtimeToggle_Click(object sender, EventArgs e)
        {
            isRealtimeEnabled = !isRealtimeEnabled;
            btnRealtimeToggle.Text = isRealtimeEnabled ? "⏸️ Duraklat" : "▶️ Başlat";
            btnRealtimeToggle.BackColor = isRealtimeEnabled ? Color.FromArgb(196, 43, 28) : Color.FromArgb(16, 124, 16);
        }

        private void BtnBlockCountry_Click(object sender, EventArgs e)
        {
            if (countryListView.SelectedItems.Count > 0)
            {
                var selectedCountry = countryListView.SelectedItems[0].Text;
                var result = MessageBox.Show($"'{selectedCountry}' ülkesinden gelen trafiği engellemek istediğinizden emin misiniz?",
                    "Ülke Engelleme", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
                
                if (result == DialogResult.Yes)
                {
                    // In a real implementation, this would add the country to firewall rules
                    MessageBox.Show($"'{selectedCountry}' ülkesi engellendi!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
            }
            else
            {
                MessageBox.Show("Lütfen engellemek istediğiniz ülkeyi seçin.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnSettings_Click(object sender, EventArgs e)
        {
            MessageBox.Show("Analytics ayarları menüsü geliştirilmekte...", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void CmbTimeRange_SelectedIndexChanged(object sender, EventArgs e)
        {
            RefreshAllDisplays();
        }

        private void ChkAutoRefresh_CheckedChanged(object sender, EventArgs e)
        {
            if (chkAutoRefresh.Checked)
            {
                analyticsTimer.Start();
            }
            else
            {
                analyticsTimer.Stop();
            }
        }

        // Paint event handlers
        private void TrafficGraphPanel_Paint(object sender, PaintEventArgs e)
        {
            if (trafficHistory.Count == 0) return;

            var g = e.Graphics;
            var rect = trafficGraphPanel.ClientRectangle;
            
            // Background
            g.FillRectangle(new SolidBrush(Color.FromArgb(20, 20, 20)), rect);
            
            // Grid lines
            using (var gridPen = new Pen(Color.FromArgb(50, 50, 50)))
            {
                for (int i = 0; i <= 10; i++)
                {
                    int y = rect.Height * i / 10;
                    g.DrawLine(gridPen, 0, y, rect.Width, y);
                }
                for (int i = 0; i <= 12; i++)
                {
                    int x = rect.Width * i / 12;
                    g.DrawLine(gridPen, x, 0, x, rect.Height);
                }
            }

            // Traffic line
            if (trafficHistory.Count > 1)
            {
                var points = new List<Point>();
                var maxRPS = Math.Max(trafficHistory.Max(t => t.RequestsPerSecond), 1);
                
                for (int i = 0; i < Math.Min(trafficHistory.Count, rect.Width / 10); i++)
                {
                    var traffic = trafficHistory[trafficHistory.Count - 1 - i];
                    int x = rect.Width - (i * 10);
                    int y = rect.Height - (int)(rect.Height * traffic.RequestsPerSecond / maxRPS);
                    points.Add(new Point(x, y));
                }

                if (points.Count > 1)
                {
                    using (var linePen = new Pen(Color.Cyan, 2))
                    {
                        g.DrawLines(linePen, points.ToArray());
                    }
                }
            }

            // Title
            using (var titleBrush = new SolidBrush(Color.White))
            using (var titleFont = new Font("Segoe UI", 12F, FontStyle.Bold))
            {
                g.DrawString("Gerçek Zamanlı Trafik (RPS)", titleFont, titleBrush, 10, 10);
            }
        }

        private void WorldMapPanel_Paint(object sender, PaintEventArgs e)
        {
            var g = e.Graphics;
            var rect = worldMapPanel.ClientRectangle;
            
            // Background
            g.FillRectangle(new SolidBrush(Color.FromArgb(20, 20, 20)), rect);
            
            // Simple world map representation with colored regions
            var regions = new Dictionary<string, Rectangle>
            {
                { "North America", new Rectangle(50, 50, 100, 60) },
                { "Europe", new Rectangle(200, 40, 80, 50) },
                { "Asia", new Rectangle(300, 60, 120, 80) },
                { "South America", new Rectangle(80, 150, 60, 100) },
                { "Africa", new Rectangle(200, 120, 80, 100) },
                { "Australia", new Rectangle(350, 180, 60, 40) }
            };

            foreach (var region in regions)
            {
                var intensity = random.Next(20, 100);
                var color = Color.FromArgb(intensity, Color.Red);
                g.FillRectangle(new SolidBrush(color), region.Value);
                g.DrawRectangle(Pens.White, region.Value);
                
                using (var font = new Font("Arial", 8))
                using (var brush = new SolidBrush(Color.White))
                {
                    g.DrawString(region.Key, font, brush, region.Value.X, region.Value.Y - 15);
                }
            }

            // Title
            using (var titleBrush = new SolidBrush(Color.White))
            using (var titleFont = new Font("Segoe UI", 12F, FontStyle.Bold))
            {
                g.DrawString("Dünya Trafik Haritası", titleFont, titleBrush, 10, 10);
            }
        }

        private void BrowserChartPanel_Paint(object sender, PaintEventArgs e)
        {
            var g = e.Graphics;
            var rect = browserChartPanel.ClientRectangle;
            
            // Background
            g.FillRectangle(new SolidBrush(Color.FromArgb(20, 20, 20)), rect);
            
            // Simple pie chart for browsers
            if (browserStats.Count > 0)
            {
                var total = browserStats.Values.Sum();
                var colors = new Color[] { Color.Red, Color.Blue, Color.Green, Color.Orange, Color.Purple };
                var startAngle = 0f;
                var centerRect = new Rectangle(rect.Width / 4, rect.Height / 4, rect.Width / 2, rect.Height / 2);

                int colorIndex = 0;
                foreach (var browserStat in browserStats.Take(5))
                {
                    var sweepAngle = (float)(browserStat.Value * 360.0 / total);
                    using (var brush = new SolidBrush(colors[colorIndex % colors.Length]))
                    {
                        g.FillPie(brush, centerRect, startAngle, sweepAngle);
                    }
                    
                    // Legend
                    var legendY = 20 + (colorIndex * 20);
                    g.FillRectangle(new SolidBrush(colors[colorIndex % colors.Length]), 10, legendY, 15, 15);
                    using (var font = new Font("Arial", 8))
                    using (var brush = new SolidBrush(Color.White))
                    {
                        g.DrawString($"{browserStat.Key} ({browserStat.Value})", font, brush, 30, legendY);
                    }
                    
                    startAngle += sweepAngle;
                    colorIndex++;
                }
            }
        }

        private string GenerateAnalyticsReport()
        {
            var report = new
            {
                GeneratedAt = DateTime.Now,
                Summary = new
                {
                    TotalVisitors = activeSessions.GroupBy(s => s.IPAddress).Count(),
                    ActiveUsers = activeSessions.Count(s => s.Status == "Active"),
                    PageViews = pageViews.Count,
                    TopCountry = countryStats.OrderByDescending(c => c.Value).FirstOrDefault().Key,
                    TopBrowser = browserStats.OrderByDescending(b => b.Value).FirstOrDefault().Key
                },
                ActiveSessions = activeSessions.Take(10),
                RecentPageViews = pageViews.Take(20),
                CountryStats = countryStats,
                BrowserStats = browserStats,
                TrafficData = trafficHistory.Take(10)
            };

            return JsonSerializer.Serialize(report, new JsonSerializerOptions { WriteIndented = true });
        }

        protected override void OnFormClosing(FormClosingEventArgs e)
        {
            analyticsTimer?.Stop();
            analyticsTimer?.Dispose();
            base.OnFormClosing(e);
        }
    }

    // Data classes for WebAnalytics moved to WebsiteAnalyticsForm.cs to avoid duplicates
    
    public class TrafficData
    {
        public DateTime Timestamp { get; set; }
        public int RequestsPerSecond { get; set; }
        public int BytesPerSecond { get; set; }
        public int ActiveConnections { get; set; }
    }
}
