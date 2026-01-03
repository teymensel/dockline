using System;
using System.Collections.Generic;
using System.Drawing;
using System.Linq;
using System.Windows.Forms;
using System.Threading.Tasks;
using System.Net;
using System.IO;
using System.Text.Json;
using System.Threading;
using Newtonsoft.Json;
using System.Globalization;

namespace DocklineGUI
{
    public partial class WebsiteAnalyticsForm : Form
    {
        private System.Windows.Forms.Timer refreshTimer;
        private List<VisitorSession> activeSessions;
        private List<PageView> pageViews;
        private List<CountryVisit> countryStats;
        private Random random;

        // Real-time Analytics Components
        private ListView liveVisitorsListView;
        private ListView pageViewsListView;
        private ListView countriesListView;
        private Chart realtimeChart;
        private Label lblTotalVisitors;
        private Label lblPageViews;
        private Label lblBounceRate;
        private Label lblAvgSessionTime;

        // IP Blocking Components
        private ListView blockedIPsListView;
        private Button btnBlockIP;
        private Button btnUnblockIP;
        private TextBox txtBlockIP;

        // Performance Metrics
        private ProgressBar memoryUsageBar;
        private ProgressBar cpuUsageBar;
        private ProgressBar bandwidthBar;
        private Label lblMemoryUsage;
        private Label lblCPUUsage;
        private Label lblBandwidth;

        public WebsiteAnalyticsForm()
        {
            InitializeComponent();
            InitializeData();
            StartRealtimeUpdates();
        }

        private void InitializeComponent()
        {
            this.Size = new Size(1400, 900);
            this.Text = "🌐 Website Analytics & Real-Time Monitoring Dashboard";
            this.BackColor = Color.FromArgb(25, 25, 25);
            this.ForeColor = Color.White;
            this.StartPosition = FormStartPosition.CenterScreen;
            this.ShowIcon = false;
            
            CreateAnalyticsInterface();
        }

        private void CreateAnalyticsInterface()
        {
            // Header Panel
            var headerPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 80,
                BackColor = Color.FromArgb(35, 35, 35),
                Padding = new Padding(20, 10, 20, 10)
            };

            var titleLabel = new Label
            {
                Text = "📊 Anlık Web Analytics & Ziyaretçi Takibi",
                Font = new Font("Segoe UI", 18F, FontStyle.Bold),
                ForeColor = Color.Cyan,
                Location = new Point(20, 15),
                Size = new Size(450, 30)
            };

            var statusLabel = new Label
            {
                Text = $"🔴 CANLI • Son Güncelleme: {DateTime.Now:HH:mm:ss}",
                Font = new Font("Segoe UI", 12F, FontStyle.Regular),
                ForeColor = Color.Lime,
                Location = new Point(20, 45),
                Size = new Size(300, 20)
            };

            var refreshButton = CreateButton("🔄 Yenile", 1200, 25, 80, 30, Color.FromArgb(0, 120, 215));
            refreshButton.Click += (s, e) => RefreshAnalytics();

            headerPanel.Controls.AddRange(new Control[] { titleLabel, statusLabel, refreshButton });

            // Main Stats Panel
            var statsPanel = new Panel
            {
                Location = new Point(20, 100),
                Size = new Size(1350, 100),
                BackColor = Color.FromArgb(30, 30, 30),
                BorderStyle = BorderStyle.FixedSingle
            };

            CreateStatsBoxes(statsPanel);

            // Main Content - Split Container
            var mainSplitter = new SplitContainer
            {
                Dock = DockStyle.Fill,
                SplitterDistance = 700,
                BackColor = Color.FromArgb(40, 40, 40),
                Location = new Point(0, 220),
                Size = new Size(1400, 660)
            };

            // Left Panel - Live Visitors & Page Views
            var leftPanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(10) };
            CreateLiveVisitorsPanel(leftPanel);

            // Right Panel - Countries & IP Blocking
            var rightPanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(10) };
            CreateCountriesAndBlockingPanel(rightPanel);

            mainSplitter.Panel1.Controls.Add(leftPanel);
            mainSplitter.Panel2.Controls.Add(rightPanel);

            // Performance Monitoring Panel
            var perfPanel = new Panel
            {
                Dock = DockStyle.Bottom,
                Height = 120,
                BackColor = Color.FromArgb(35, 35, 35),
                Padding = new Padding(10)
            };

            CreatePerformancePanel(perfPanel);

            this.Controls.AddRange(new Control[] { headerPanel, statsPanel, mainSplitter, perfPanel });
        }

        private void CreateStatsBoxes(Panel parent)
        {
            var statBoxes = new (string title, string value, Color color)[]
            {
                ("👥 Anlık Ziyaretçiler", "247", Color.Lime),
                ("📄 Sayfa Görüntüleme", "1,842", Color.Cyan),
                ("⚡ Bounce Rate", "%32.4", Color.Yellow),
                ("⏱️ Ort. Oturum Süresi", "03:42", Color.Orange),
                ("🌍 Ülke Sayısı", "48", Color.LightBlue),
                ("🚫 Engellenen IP", "156", Color.Red)
            };

            for (int i = 0; i < statBoxes.Length; i++)
            {
                var statBox = new Panel
                {
                    Size = new Size(210, 80),
                    Location = new Point(10 + (i * 220), 10),
                    BackColor = Color.FromArgb(45, 45, 45),
                    BorderStyle = BorderStyle.FixedSingle
                };

                var valueLabel = new Label
                {
                    Text = statBoxes[i].value,
                    Font = new Font("Segoe UI", 20F, FontStyle.Bold),
                    ForeColor = statBoxes[i].color,
                    Location = new Point(10, 15),
                    Size = new Size(190, 35),
                    TextAlign = ContentAlignment.MiddleCenter
                };

                var titleLabel = new Label
                {
                    Text = statBoxes[i].title,
                    Font = new Font("Segoe UI", 9F),
                    ForeColor = Color.White,
                    Location = new Point(10, 50),
                    Size = new Size(190, 20),
                    TextAlign = ContentAlignment.MiddleCenter
                };

                statBox.Controls.AddRange(new Control[] { valueLabel, titleLabel });
                parent.Controls.Add(statBox);

                // Store references for updates
                switch (i)
                {
                    case 0: lblTotalVisitors = valueLabel; break;
                    case 1: lblPageViews = valueLabel; break;
                    case 2: lblBounceRate = valueLabel; break;
                    case 3: lblAvgSessionTime = valueLabel; break;
                }
            }
        }

        private void CreateLiveVisitorsPanel(Panel parent)
        {
            // Live Visitors Group
            var visitorsGroup = new GroupBox
            {
                Text = "👥 Anlık Ziyaretçiler",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                Location = new Point(10, 10),
                Size = new Size(660, 300)
            };

            liveVisitorsListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(15, 30),
                Size = new Size(630, 240),
                Font = new Font("Consolas", 8F)
            };

            liveVisitorsListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "IP Adresi", Width = 100 },
                new ColumnHeader { Text = "Ülke", Width = 80 },
                new ColumnHeader { Text = "Sayfa", Width = 150 },
                new ColumnHeader { Text = "Referrer", Width = 120 },
                new ColumnHeader { Text = "Browser", Width = 80 },
                new ColumnHeader { Text = "Süre", Width = 60 },
                new ColumnHeader { Text = "Durum", Width = 60 }
            });

            var visitorsButtonPanel = new Panel
            {
                Location = new Point(15, 275),
                Size = new Size(630, 20)
            };

            var btnBlockSelected = CreateButton("🚫 IP Engelle", 0, 0, 100, 20, Color.FromArgb(196, 43, 28));
            var btnViewDetails = CreateButton("🔍 Detay", 110, 0, 80, 20, Color.FromArgb(0, 120, 215));
            var btnExportVisitors = CreateButton("📊 Export", 200, 0, 80, 20, Color.FromArgb(16, 124, 16));

            btnBlockSelected.Click += BtnBlockSelected_Click;
            btnViewDetails.Click += BtnViewDetails_Click;

            visitorsButtonPanel.Controls.AddRange(new Control[] { btnBlockSelected, btnViewDetails, btnExportVisitors });
            visitorsGroup.Controls.AddRange(new Control[] { liveVisitorsListView, visitorsButtonPanel });

            // Page Views Group
            var pageViewsGroup = new GroupBox
            {
                Text = "📄 Popüler Sayfalar",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                Location = new Point(10, 320),
                Size = new Size(660, 250)
            };

            pageViewsListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(15, 30),
                Size = new Size(630, 185),
                Font = new Font("Consolas", 8F)
            };

            pageViewsListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Sayfa", Width = 200 },
                new ColumnHeader { Text = "Görüntülenme", Width = 80 },
                new ColumnHeader { Text = "Benzersiz", Width = 80 },
                new ColumnHeader { Text = "Ort. Süre", Width = 80 },
                new ColumnHeader { Text = "Bounce %", Width = 70 },
                new ColumnHeader { Text = "Değişim", Width = 60 },
                new ColumnHeader { Text = "Trend", Width = 70 }
            });

            var pageButtonPanel = new Panel
            {
                Location = new Point(15, 220),
                Size = new Size(630, 25)
            };

            var btnPageDetails = CreateButton("📊 Sayfa Analizi", 0, 0, 120, 20, Color.FromArgb(138, 43, 226));
            var btnHeatmap = CreateButton("🔥 Heatmap", 130, 0, 80, 20, Color.FromArgb(255, 140, 0));

            pageButtonPanel.Controls.AddRange(new Control[] { btnPageDetails, btnHeatmap });
            pageViewsGroup.Controls.AddRange(new Control[] { pageViewsListView, pageButtonPanel });

            parent.Controls.AddRange(new Control[] { visitorsGroup, pageViewsGroup });
        }

        private void CreateCountriesAndBlockingPanel(Panel parent)
        {
            // Countries Group
            var countriesGroup = new GroupBox
            {
                Text = "🌍 Ülke İstatistikleri",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                Location = new Point(10, 10),
                Size = new Size(600, 280)
            };

            countriesListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(15, 30),
                Size = new Size(570, 215),
                Font = new Font("Consolas", 8F)
            };

            countriesListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "🏳️ Ülke", Width = 120 },
                new ColumnHeader { Text = "Ziyaretçi", Width = 70 },
                new ColumnHeader { Text = "Sayfa", Width = 70 },
                new ColumnHeader { Text = "Ort. Süre", Width = 80 },
                new ColumnHeader { Text = "Bounce %", Width = 70 },
                new ColumnHeader { Text = "Yeni %", Width = 60 },
                new ColumnHeader { Text = "Trend", Width = 100 }
            });

            var countryButtonPanel = new Panel
            {
                Location = new Point(15, 250),
                Size = new Size(570, 25)
            };

            var btnBlockCountry = CreateButton("🚫 Ülke Engelle", 0, 0, 100, 20, Color.FromArgb(196, 43, 28));
            var btnGeoMap = CreateButton("🗺️ Harita", 110, 0, 80, 20, Color.FromArgb(0, 120, 215));

            countryButtonPanel.Controls.AddRange(new Control[] { btnBlockCountry, btnGeoMap });
            countriesGroup.Controls.AddRange(new Control[] { countriesListView, countryButtonPanel });

            // IP Blocking Group
            var blockingGroup = new GroupBox
            {
                Text = "🚫 IP Engelleme Yönetimi",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                Location = new Point(10, 300),
                Size = new Size(600, 270)
            };

            // IP Input Panel
            var ipInputPanel = new Panel
            {
                Location = new Point(15, 30),
                Size = new Size(570, 35),
                BackColor = Color.FromArgb(45, 45, 45)
            };

            var lblBlockIP = new Label
            {
                Text = "IP Adresi:",
                ForeColor = Color.White,
                Location = new Point(10, 8),
                Size = new Size(70, 20)
            };

            txtBlockIP = new TextBox
            {
                PlaceholderText = "192.168.1.100 veya 192.168.1.0/24",
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(85, 6),
                Size = new Size(200, 23)
            };

            btnBlockIP = CreateButton("🚫 Engelle", 295, 5, 80, 25, Color.FromArgb(196, 43, 28));
            btnUnblockIP = CreateButton("✅ Kaldır", 385, 5, 80, 25, Color.FromArgb(16, 124, 16));

            btnBlockIP.Click += BtnBlockIP_Click;
            btnUnblockIP.Click += BtnUnblockIP_Click;

            ipInputPanel.Controls.AddRange(new Control[] { lblBlockIP, txtBlockIP, btnBlockIP, btnUnblockIP });

            // Blocked IPs List
            blockedIPsListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(15, 75),
                Size = new Size(570, 160),
                Font = new Font("Consolas", 8F)
            };

            blockedIPsListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "IP Adresi/CIDR", Width = 120 },
                new ColumnHeader { Text = "Sebep", Width = 100 },
                new ColumnHeader { Text = "Engellenme Tarihi", Width = 120 },
                new ColumnHeader { Text = "Süre", Width = 80 },
                new ColumnHeader { Text = "Hit Sayısı", Width = 70 },
                new ColumnHeader { Text = "Son Deneme", Width = 100 }
            });

            var blockButtonPanel = new Panel
            {
                Location = new Point(15, 240),
                Size = new Size(570, 25)
            };

            var btnImportBlacklist = CreateButton("📥 Blacklist Import", 0, 0, 120, 20, Color.FromArgb(255, 140, 0));
            var btnExportBlacklist = CreateButton("📤 Export", 130, 0, 80, 20, Color.FromArgb(0, 120, 215));
            var btnClearExpired = CreateButton("🗑️ Süresi Biten", 220, 0, 100, 20, Color.FromArgb(138, 43, 226));

            blockButtonPanel.Controls.AddRange(new Control[] { btnImportBlacklist, btnExportBlacklist, btnClearExpired });

            blockingGroup.Controls.AddRange(new Control[] { ipInputPanel, blockedIPsListView, blockButtonPanel });

            parent.Controls.AddRange(new Control[] { countriesGroup, blockingGroup });
        }

        private void CreatePerformancePanel(Panel parent)
        {
            var perfLabel = new Label
            {
                Text = "📊 Sunucu Performansı",
                Font = new Font("Segoe UI", 14F, FontStyle.Bold),
                ForeColor = Color.Cyan,
                Location = new Point(20, 10),
                Size = new Size(200, 25)
            };

            // Memory Usage
            var memLabel = new Label
            {
                Text = "💾 Bellek:",
                ForeColor = Color.White,
                Location = new Point(20, 45),
                Size = new Size(80, 20)
            };

            memoryUsageBar = new ProgressBar
            {
                Location = new Point(100, 45),
                Size = new Size(200, 20),
                Style = ProgressBarStyle.Continuous,
                ForeColor = Color.Green
            };

            lblMemoryUsage = new Label
            {
                Text = "4.2 GB / 16 GB (26%)",
                ForeColor = Color.White,
                Location = new Point(310, 45),
                Size = new Size(150, 20)
            };

            // CPU Usage
            var cpuLabel = new Label
            {
                Text = "🖥️ CPU:",
                ForeColor = Color.White,
                Location = new Point(480, 45),
                Size = new Size(80, 20)
            };

            cpuUsageBar = new ProgressBar
            {
                Location = new Point(560, 45),
                Size = new Size(200, 20),
                Style = ProgressBarStyle.Continuous
            };

            lblCPUUsage = new Label
            {
                Text = "Intel i7 - 34%",
                ForeColor = Color.White,
                Location = new Point(770, 45),
                Size = new Size(150, 20)
            };

            // Bandwidth Usage
            var bwLabel = new Label
            {
                Text = "🌐 Bant:",
                ForeColor = Color.White,
                Location = new Point(940, 45),
                Size = new Size(80, 20)
            };

            bandwidthBar = new ProgressBar
            {
                Location = new Point(1020, 45),
                Size = new Size(200, 20),
                Style = ProgressBarStyle.Continuous
            };

            lblBandwidth = new Label
            {
                Text = "156 Mbps / 1 Gbps",
                ForeColor = Color.White,
                Location = new Point(1230, 45),
                Size = new Size(120, 20)
            };

            // System Info
            var sysInfoLabel = new Label
            {
                Text = $"🖥️ Sistem: Windows Server 2022 | ⏱️ Uptime: 15d 8h 42m | 🔄 Son Yeniden Başlatma: {DateTime.Now.AddDays(-15):dd.MM.yyyy}",
                ForeColor = Color.LightGray,
                Location = new Point(20, 75),
                Size = new Size(1200, 20)
            };

            parent.Controls.AddRange(new Control[] {
                perfLabel, memLabel, memoryUsageBar, lblMemoryUsage,
                cpuLabel, cpuUsageBar, lblCPUUsage,
                bwLabel, bandwidthBar, lblBandwidth, sysInfoLabel
            });
        }

        private Button CreateButton(string text, int x, int y, int width, int height, Color backColor)
        {
            return new Button
            {
                Text = text,
                Location = new Point(x, y),
                Size = new Size(width, height),
                BackColor = backColor,
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8F, FontStyle.Bold),
                UseVisualStyleBackColor = false,
                Cursor = Cursors.Hand
            };
        }

        private void InitializeData()
        {
            random = new Random();
            activeSessions = new List<VisitorSession>();
            pageViews = new List<PageView>();
            countryStats = new List<CountryVisit>();

            // Sample data
            LoadSampleData();
        }

        private void LoadSampleData()
        {
            // Sample active sessions
            var sampleIPs = new string[] {
                "192.168.1.101", "203.45.67.89", "172.16.0.55", "10.0.0.123",
                "185.199.108.153", "151.101.193.140", "104.16.132.229"
            };

            var countries = new string[] { "🇹🇷 Türkiye", "🇺🇸 ABD", "🇩🇪 Almanya", "🇬🇧 İngiltere", "🇫🇷 Fransa", "🇮🇹 İtalya", "🇪🇸 İspanya" };
            var browsers = new string[] { "Chrome", "Firefox", "Safari", "Edge", "Opera" };
            var pages = new string[] { "/", "/about", "/contact", "/products", "/services", "/blog", "/login" };

            activeSessions.Clear();
            for (int i = 0; i < 15; i++)
            {
                activeSessions.Add(new VisitorSession
                {
                    IPAddress = sampleIPs[random.Next(sampleIPs.Length)],
                    Country = countries[random.Next(countries.Length)],
                    CurrentPage = pages[random.Next(pages.Length)],
                    Browser = browsers[random.Next(browsers.Length)],
                    SessionDuration = random.Next(30, 1800),
                    Referrer = random.Next(3) == 0 ? "Direct" : "google.com",
                    Status = random.Next(4) == 0 ? "Yeni" : "Aktif"
                });
            }

            // Sample page views
            pageViews.Clear();
            for (int i = 0; i < pages.Length; i++)
            {
                pageViews.Add(new PageView
                {
                    Page = pages[i],
                    Views = random.Next(100, 2000),
                    UniqueViews = random.Next(50, 1000),
                    AvgDuration = random.Next(30, 600),
                    BounceRate = random.Next(20, 80),
                    Change = random.Next(-50, 100),
                    Trend = random.Next(2) == 0 ? "↗️" : "↘️"
                });
            }

            // Sample country stats
            countryStats.Clear();
            for (int i = 0; i < countries.Length; i++)
            {
                countryStats.Add(new CountryVisit
                {
                    Country = countries[i],
                    Visitors = random.Next(50, 500),
                    PageViews = random.Next(100, 1000),
                    AvgDuration = random.Next(60, 600),
                    BounceRate = random.Next(20, 80),
                    NewVisitorsPercent = random.Next(30, 90),
                    Trend = new string('█', random.Next(3, 8))
                });
            }

            UpdateDisplays();
        }

        private void UpdateDisplays()
        {
            // Update live visitors
            liveVisitorsListView.Items.Clear();
            foreach (var session in activeSessions.Take(10))
            {
                var item = new ListViewItem(session.IPAddress);
                item.SubItems.Add(session.Country);
                item.SubItems.Add(session.CurrentPage);
                item.SubItems.Add(session.Referrer);
                item.SubItems.Add(session.Browser);
                item.SubItems.Add(TimeSpan.FromSeconds(session.SessionDuration).ToString(@"mm\:ss"));
                item.SubItems.Add(session.Status);
                
                if (session.Status == "Yeni")
                    item.BackColor = Color.FromArgb(0, 100, 0);
                
                liveVisitorsListView.Items.Add(item);
            }

            // Update page views
            pageViewsListView.Items.Clear();
            foreach (var page in pageViews.OrderByDescending(p => p.Views))
            {
                var item = new ListViewItem(page.Page);
                item.SubItems.Add(page.Views.ToString("N0"));
                item.SubItems.Add(page.UniqueViews.ToString("N0"));
                item.SubItems.Add(TimeSpan.FromSeconds(page.AvgDuration).ToString(@"mm\:ss"));
                item.SubItems.Add($"{page.BounceRate}%");
                item.SubItems.Add($"{page.Change:+#;-#;0}%");
                item.SubItems.Add(page.Trend);
                pageViewsListView.Items.Add(item);
            }

            // Update countries
            countriesListView.Items.Clear();
            foreach (var country in countryStats.OrderByDescending(c => c.Visitors))
            {
                var item = new ListViewItem(country.Country);
                item.SubItems.Add(country.Visitors.ToString("N0"));
                item.SubItems.Add(country.PageViews.ToString("N0"));
                item.SubItems.Add(TimeSpan.FromSeconds(country.AvgDuration).ToString(@"mm\:ss"));
                item.SubItems.Add($"{country.BounceRate}%");
                item.SubItems.Add($"{country.NewVisitorsPercent}%");
                item.SubItems.Add(country.Trend);
                countriesListView.Items.Add(item);
            }

            // Update performance bars
            memoryUsageBar.Value = random.Next(20, 80);
            cpuUsageBar.Value = random.Next(10, 90);
            bandwidthBar.Value = random.Next(30, 70);
        }

        private void StartRealtimeUpdates()
        {
            refreshTimer = new System.Windows.Forms.Timer
            {
                Interval = 5000 // 5 seconds
            };
            refreshTimer.Tick += RefreshTimer_Tick;
            refreshTimer.Start();
        }

        private void RefreshTimer_Tick(object sender, EventArgs e)
        {
            // Simulate real-time updates
            if (random.Next(10) < 3) // 30% chance to add new visitor
            {
                var sampleIPs = new string[] { "192.168.1.101", "203.45.67.89", "172.16.0.55" };
                var countries = new string[] { "🇹🇷 Türkiye", "🇺🇸 ABD", "🇩🇪 Almanya" };
                var pages = new string[] { "/", "/about", "/contact", "/products" };
                var browsers = new string[] { "Chrome", "Firefox", "Safari", "Edge" };

                activeSessions.Insert(0, new VisitorSession
                {
                    IPAddress = sampleIPs[random.Next(sampleIPs.Length)],
                    Country = countries[random.Next(countries.Length)],
                    CurrentPage = pages[random.Next(pages.Length)],
                    Browser = browsers[random.Next(browsers.Length)],
                    SessionDuration = 0,
                    Referrer = "google.com",
                    Status = "Yeni"
                });

                if (activeSessions.Count > 20)
                    activeSessions.RemoveAt(activeSessions.Count - 1);
            }

            // Update session durations
            foreach (var session in activeSessions)
            {
                session.SessionDuration += 5;
                if (session.Status == "Yeni" && session.SessionDuration > 30)
                    session.Status = "Aktif";
            }

            UpdateDisplays();
        }

        private void RefreshAnalytics()
        {
            LoadSampleData();
        }

        private void BtnBlockSelected_Click(object sender, EventArgs e)
        {
            if (liveVisitorsListView.SelectedItems.Count > 0)
            {
                var selectedIP = liveVisitorsListView.SelectedItems[0].Text;
                BlockIP(selectedIP, "Manuel engelleme");
            }
        }

        private void BtnViewDetails_Click(object sender, EventArgs e)
        {
            if (liveVisitorsListView.SelectedItems.Count > 0)
            {
                var selectedIP = liveVisitorsListView.SelectedItems[0].Text;
                MessageBox.Show($"IP Detayları: {selectedIP}\n\nBu özellik geliştirilme aşamasında...", 
                               "Ziyaretçi Detayları", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnBlockIP_Click(object sender, EventArgs e)
        {
            if (!string.IsNullOrWhiteSpace(txtBlockIP.Text))
            {
                BlockIP(txtBlockIP.Text.Trim(), "Manuel IP engelleme");
                txtBlockIP.Clear();
            }
        }

        private void BtnUnblockIP_Click(object sender, EventArgs e)
        {
            if (blockedIPsListView.SelectedItems.Count > 0)
            {
                var selectedIP = blockedIPsListView.SelectedItems[0].Text;
                UnblockIP(selectedIP);
            }
        }

        private void BlockIP(string ipAddress, string reason)
        {
            var item = new ListViewItem(ipAddress);
            item.SubItems.Add(reason);
            item.SubItems.Add(DateTime.Now.ToString("dd.MM.yyyy HH:mm"));
            item.SubItems.Add("Kalıcı");
            item.SubItems.Add("0");
            item.SubItems.Add("-");
            blockedIPsListView.Items.Add(item);

            MessageBox.Show($"IP adresi {ipAddress} başarıyla engellendi.", "IP Engellendi", 
                           MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void UnblockIP(string ipAddress)
        {
            for (int i = 0; i < blockedIPsListView.Items.Count; i++)
            {
                if (blockedIPsListView.Items[i].Text == ipAddress)
                {
                    blockedIPsListView.Items.RemoveAt(i);
                    MessageBox.Show($"IP adresi {ipAddress} engeli kaldırıldı.", "IP Engeli Kaldırıldı", 
                                   MessageBoxButtons.OK, MessageBoxIcon.Information);
                    break;
                }
            }
        }

        protected override void OnFormClosed(FormClosedEventArgs e)
        {
            refreshTimer?.Stop();
            refreshTimer?.Dispose();
            base.OnFormClosed(e);
        }
    }

    // Placeholder Chart class (basic implementation)
    public class Chart : Panel
    {
        public Chart()
        {
            this.BackColor = Color.FromArgb(40, 40, 40);
            this.BorderStyle = BorderStyle.FixedSingle;
        }

        protected override void OnPaint(PaintEventArgs e)
        {
            base.OnPaint(e);
            
            var g = e.Graphics;
            g.Clear(BackColor);
            
            // Draw simple chart placeholder
            using (var pen = new Pen(Color.Cyan, 2))
            {
                var points = new Point[10];
                var random = new Random();
                for (int i = 0; i < 10; i++)
                {
                    points[i] = new Point(i * (Width / 10), Height - random.Next(20, Height - 20));
                }
                if (points.Length > 1)
                    g.DrawLines(pen, points);
            }
        }
    }

    // Data Model Classes
    public class VisitorSession
    {
        public string IPAddress { get; set; } = string.Empty;
        public string Country { get; set; } = string.Empty;
        public string CurrentPage { get; set; } = string.Empty;
        public string Browser { get; set; } = string.Empty;
        public int SessionDuration { get; set; }
        public string Referrer { get; set; } = string.Empty;
        public string Status { get; set; } = string.Empty;
    }

    public class PageView
    {
        public string Page { get; set; } = string.Empty;
        public int Views { get; set; }
        public int UniqueViews { get; set; }
        public int AvgDuration { get; set; }
        public int BounceRate { get; set; }
        public int Change { get; set; }
        public string Trend { get; set; } = string.Empty;
    }

    public class CountryVisit
    {
        public string Country { get; set; } = string.Empty;
        public int Visitors { get; set; }
        public int PageViews { get; set; }
        public int AvgDuration { get; set; }
        public int BounceRate { get; set; }
        public int NewVisitorsPercent { get; set; }
        public string Trend { get; set; } = string.Empty;
    }
}