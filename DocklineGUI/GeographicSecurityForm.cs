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
using System.Text.RegularExpressions;

namespace DocklineGUI
{
    public partial class GeographicSecurityForm : Form
    {
        private System.Windows.Forms.Timer refreshTimer;
        private Dictionary<string, CountryInfo> countryDatabase;
        private List<GeoBlockRule> geoBlockRules;
        private List<ThreatIntelligence> threatData;
        private Random random;

        // Geographic Blocking Components
        private ListView countryBlockListView;
        private ListView allowedCountriesListView;
        private ListView threatIntelListView;
        private ComboBox cmbBlockMode;
        private CheckBox chkEnableGeoBlocking;

        // World Map Visualization (placeholder)
        private Panel worldMapPanel;
        private Label lblBlockedCountries;
        private Label lblAllowedCountries;
        private Label lblThreatLevel;

        // IP Geolocation Components
        private ListView geoLocationListView;
        private TextBox txtLookupIP;
        private Button btnLookupIP;
        private Button btnBulkLookup;

        // Security Stats
        private Label lblTotalBlocked;
        private Label lblTopThreatCountry;
        private Label lblSecurityScore;
        private ProgressBar securityScoreBar;

        public GeographicSecurityForm()
        {
            InitializeComponent();
            InitializeData();
            LoadCountryDatabase();
            StartRealtimeUpdates();
        }

        private void InitializeComponent()
        {
            this.Size = new Size(1400, 900);
            this.Text = "🌍 Geographic Security & IP Tracking System";
            this.BackColor = Color.FromArgb(25, 25, 25);
            this.ForeColor = Color.White;
            this.StartPosition = FormStartPosition.CenterScreen;
            this.ShowIcon = false;

            CreateGeographicInterface();
        }

        private void CreateGeographicInterface()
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
                Text = "🗺️ Coğrafi Güvenlik & IP Takip Merkezi",
                Font = new Font("Segoe UI", 18F, FontStyle.Bold),
                ForeColor = Color.Cyan,
                Location = new Point(20, 15),
                Size = new Size(450, 30)
            };

            var securityStatusLabel = new Label
            {
                Text = $"🛡️ Güvenlik Durumu: YÜKSEK • Engellenen Ülke: 12 • Son Güncelleme: {DateTime.Now:HH:mm:ss}",
                Font = new Font("Segoe UI", 11F, FontStyle.Regular),
                ForeColor = Color.Orange,
                Location = new Point(20, 45),
                Size = new Size(600, 20)
            };

            // Global Enable/Disable
            chkEnableGeoBlocking = new CheckBox
            {
                Text = "Coğrafi Engelleme Aktif",
                ForeColor = Color.Lime,
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                Checked = true,
                Location = new Point(1000, 25),
                Size = new Size(200, 30)
            };

            var btnEmergencyUnblock = CreateButton("🚨 Acil Durum", 1220, 25, 120, 30, Color.FromArgb(196, 43, 28));
            btnEmergencyUnblock.Click += BtnEmergencyUnblock_Click;

            headerPanel.Controls.AddRange(new Control[] { titleLabel, securityStatusLabel, chkEnableGeoBlocking, btnEmergencyUnblock });

            // Statistics Panel
            var statsPanel = new Panel
            {
                Location = new Point(20, 100),
                Size = new Size(1350, 80),
                BackColor = Color.FromArgb(30, 30, 30),
                BorderStyle = BorderStyle.FixedSingle
            };

            CreateSecurityStatsBoxes(statsPanel);

            // Main Content Area
            var mainSplitter = new SplitContainer
            {
                Dock = DockStyle.Fill,
                SplitterDistance = 700,
                BackColor = Color.FromArgb(40, 40, 40),
                Location = new Point(0, 200),
                Size = new Size(1400, 680)
            };

            // Left Panel - Country Blocking & Map
            var leftPanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(10) };
            CreateCountryBlockingPanel(leftPanel);

            // Right Panel - IP Geolocation & Threat Intelligence
            var rightPanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(10) };
            CreateGeolocationPanel(rightPanel);

            mainSplitter.Panel1.Controls.Add(leftPanel);
            mainSplitter.Panel2.Controls.Add(rightPanel);

            this.Controls.AddRange(new Control[] { headerPanel, statsPanel, mainSplitter });
        }

        private void CreateSecurityStatsBoxes(Panel parent)
        {
            var statBoxes = new (string title, string value, Color color)[]
            {
                ("🚫 Engellenen Ülke", "12", Color.Red),
                ("✅ İzin Verilen Ülke", "195", Color.Lime),
                ("⚠️ Tehdit Seviyesi", "ORTA", Color.Orange),
                ("🛡️ Güvenlik Skoru", "87%", Color.Cyan),
                ("📊 Günlük Blok", "2,847", Color.Yellow),
                ("🌍 Aktif IP Aralığı", "156M", Color.LightBlue)
            };

            for (int i = 0; i < statBoxes.Length; i++)
            {
                var statBox = new Panel
                {
                    Size = new Size(210, 60),
                    Location = new Point(10 + (i * 220), 10),
                    BackColor = Color.FromArgb(45, 45, 45),
                    BorderStyle = BorderStyle.FixedSingle
                };

                var valueLabel = new Label
                {
                    Text = statBoxes[i].value,
                    Font = new Font("Segoe UI", 16F, FontStyle.Bold),
                    ForeColor = statBoxes[i].color,
                    Location = new Point(10, 10),
                    Size = new Size(190, 25),
                    TextAlign = ContentAlignment.MiddleCenter
                };

                var titleLabel = new Label
                {
                    Text = statBoxes[i].title,
                    Font = new Font("Segoe UI", 9F),
                    ForeColor = Color.White,
                    Location = new Point(10, 35),
                    Size = new Size(190, 20),
                    TextAlign = ContentAlignment.MiddleCenter
                };

                statBox.Controls.AddRange(new Control[] { valueLabel, titleLabel });
                parent.Controls.Add(statBox);

                // Store references for updates
                switch (i)
                {
                    case 0: lblBlockedCountries = valueLabel; break;
                    case 1: lblAllowedCountries = valueLabel; break;
                    case 2: lblThreatLevel = valueLabel; break;
                    case 3: securityScoreBar = new ProgressBar { Value = 87 }; break;
                }
            }
        }

        private void CreateCountryBlockingPanel(Panel parent)
        {
            // World Map Visualization
            var mapGroup = new GroupBox
            {
                Text = "🗺️ Dünya Haritası & Coğrafi Bloklar",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                Location = new Point(10, 10),
                Size = new Size(670, 300)
            };

            worldMapPanel = new Panel
            {
                Location = new Point(15, 30),
                Size = new Size(640, 230),
                BackColor = Color.FromArgb(35, 35, 35),
                BorderStyle = BorderStyle.FixedSingle
            };
            worldMapPanel.Paint += WorldMapPanel_Paint;

            var mapLegendPanel = new Panel
            {
                Location = new Point(15, 265),
                Size = new Size(640, 30),
                BackColor = Color.FromArgb(40, 40, 40)
            };

            var legendLabels = new (string text, Color color)[]
            {
                ("🔴 Engellenen", Color.Red),
                ("🟢 İzin Verilen", Color.Lime), 
                ("🟡 Şüpheli", Color.Yellow),
                ("⚪ Bilinmeyen", Color.Gray)
            };

            for (int i = 0; i < legendLabels.Length; i++)
            {
                var legendBox = new Panel
                {
                    Size = new Size(15, 15),
                    BackColor = legendLabels[i].color,
                    Location = new Point(10 + (i * 150), 8)
                };

                var legendLabel = new Label
                {
                    Text = legendLabels[i].text,
                    ForeColor = Color.White,
                    Font = new Font("Segoe UI", 8F),
                    Location = new Point(30 + (i * 150), 5),
                    Size = new Size(100, 20)
                };

                mapLegendPanel.Controls.AddRange(new Control[] { legendBox, legendLabel });
            }

            mapGroup.Controls.AddRange(new Control[] { worldMapPanel, mapLegendPanel });

            // Country Blocking List
            var blockingGroup = new GroupBox
            {
                Text = "🚫 Engellenen Ülkeler Yönetimi",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                Location = new Point(10, 320),
                Size = new Size(670, 280)
            };

            // Block mode selector
            var modePanel = new Panel
            {
                Location = new Point(15, 30),
                Size = new Size(640, 40),
                BackColor = Color.FromArgb(45, 45, 45)
            };

            var modeLabel = new Label
            {
                Text = "Engelleme Modu:",
                ForeColor = Color.White,
                Location = new Point(10, 12),
                Size = new Size(100, 20)
            };

            cmbBlockMode = new ComboBox
            {
                DropDownStyle = ComboBoxStyle.DropDownList,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(115, 10),
                Size = new Size(150, 25)
            };

            cmbBlockMode.Items.AddRange(new string[] {
                "Beyaz Liste (Sadece İzin Verilenler)",
                "Kara Liste (Sadece Engellenler)",
                "Hibrit (Beyaz + Kara Liste)"
            });
            cmbBlockMode.SelectedIndex = 1;

            var btnApplyMode = CreateButton("✅ Uygula", 275, 10, 80, 25, Color.FromArgb(16, 124, 16));
            var btnImportList = CreateButton("📥 Liste İçe Aktar", 365, 10, 120, 25, Color.FromArgb(0, 120, 215));
            var btnExportList = CreateButton("📤 Liste Dışa Aktar", 495, 10, 120, 25, Color.FromArgb(138, 43, 226));

            modePanel.Controls.AddRange(new Control[] { modeLabel, cmbBlockMode, btnApplyMode, btnImportList, btnExportList });

            countryBlockListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(15, 80),
                Size = new Size(640, 160),
                Font = new Font("Consolas", 8F)
            };

            countryBlockListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "🏳️ Ülke", Width = 120 },
                new ColumnHeader { Text = "Kodu", Width = 50 },
                new ColumnHeader { Text = "Durum", Width = 80 },
                new ColumnHeader { Text = "Sebep", Width = 150 },
                new ColumnHeader { Text = "Ekleme Tarihi", Width = 100 },
                new ColumnHeader { Text = "Son Engelleme", Width = 100 },
                new ColumnHeader { Text = "Engellenen IP", Width = 80 }
            });

            var countryButtonsPanel = new Panel
            {
                Location = new Point(15, 245),
                Size = new Size(640, 30)
            };

            var btnAddCountry = CreateButton("🌍 Ülke Ekle", 0, 0, 100, 25, Color.FromArgb(196, 43, 28));
            var btnRemoveCountry = CreateButton("✅ Kaldır", 110, 0, 80, 25, Color.FromArgb(16, 124, 16));
            var btnBulkBlock = CreateButton("📝 Toplu İşlem", 200, 0, 100, 25, Color.FromArgb(255, 140, 0));
            var btnCountryStats = CreateButton("📊 İstatistikler", 310, 0, 100, 25, Color.FromArgb(0, 120, 215));

            btnAddCountry.Click += BtnAddCountry_Click;
            btnRemoveCountry.Click += BtnRemoveCountry_Click;

            countryButtonsPanel.Controls.AddRange(new Control[] { btnAddCountry, btnRemoveCountry, btnBulkBlock, btnCountryStats });

            blockingGroup.Controls.AddRange(new Control[] { modePanel, countryBlockListView, countryButtonsPanel });

            parent.Controls.AddRange(new Control[] { mapGroup, blockingGroup });
        }

        private void CreateGeolocationPanel(Panel parent)
        {
            // IP Geolocation Lookup
            var lookupGroup = new GroupBox
            {
                Text = "🔍 IP Geolocation Sorgusu",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                Location = new Point(10, 10),
                Size = new Size(600, 200)
            };

            // Lookup input
            var lookupPanel = new Panel
            {
                Location = new Point(15, 30),
                Size = new Size(570, 40),
                BackColor = Color.FromArgb(45, 45, 45)
            };

            var lblLookupIP = new Label
            {
                Text = "IP Adresi:",
                ForeColor = Color.White,
                Location = new Point(10, 12),
                Size = new Size(70, 20)
            };

            txtLookupIP = new TextBox
            {
                PlaceholderText = "192.168.1.100 veya domain.com",
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(85, 10),
                Size = new Size(200, 25)
            };

            btnLookupIP = CreateButton("🔍 Sorgula", 295, 10, 80, 25, Color.FromArgb(0, 120, 215));
            btnBulkLookup = CreateButton("📝 Toplu Sorgu", 385, 10, 100, 25, Color.FromArgb(138, 43, 226));

            btnLookupIP.Click += BtnLookupIP_Click;
            btnBulkLookup.Click += BtnBulkLookup_Click;

            lookupPanel.Controls.AddRange(new Control[] { lblLookupIP, txtLookupIP, btnLookupIP, btnBulkLookup });

            // Geolocation results
            geoLocationListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(15, 80),
                Size = new Size(570, 110),
                Font = new Font("Consolas", 8F)
            };

            geoLocationListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "IP Adresi", Width = 100 },
                new ColumnHeader { Text = "Ülke", Width = 80 },
                new ColumnHeader { Text = "Şehir", Width = 80 },
                new ColumnHeader { Text = "ISP", Width = 100 },
                new ColumnHeader { Text = "ASN", Width = 60 },
                new ColumnHeader { Text = "Koordinat", Width = 100 },
                new ColumnHeader { Text = "Risk", Width = 50 }
            });

            lookupGroup.Controls.AddRange(new Control[] { lookupPanel, geoLocationListView });

            // Threat Intelligence
            var threatGroup = new GroupBox
            {
                Text = "🚨 Tehdit İstihbaratı",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                Location = new Point(10, 220),
                Size = new Size(600, 380)
            };

            threatIntelListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(15, 30),
                Size = new Size(570, 300),
                Font = new Font("Consolas", 8F)
            };

            threatIntelListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "IP/Ağ", Width = 100 },
                new ColumnHeader { Text = "Ülke", Width = 60 },
                new ColumnHeader { Text = "Tehdit Türü", Width = 100 },
                new ColumnHeader { Text = "Risk Seviyesi", Width = 80 },
                new ColumnHeader { Text = "İlk Görülme", Width = 90 },
                new ColumnHeader { Text = "Son Aktivite", Width = 90 },
                new ColumnHeader { Text = "Kaynak", Width = 70 }
            });

            var threatButtonsPanel = new Panel
            {
                Location = new Point(15, 340),
                Size = new Size(570, 30)
            };

            var btnUpdateThreatDB = CreateButton("🔄 Tehdit DB Güncelle", 0, 0, 130, 25, Color.FromArgb(255, 140, 0));
            var btnBlockThreat = CreateButton("🚫 Tehdidi Engelle", 140, 0, 110, 25, Color.FromArgb(196, 43, 28));
            var btnWhitelistThreat = CreateButton("✅ Beyaz Liste", 260, 0, 100, 25, Color.FromArgb(16, 124, 16));
            var btnThreatReport = CreateButton("📊 Rapor", 370, 0, 80, 25, Color.FromArgb(0, 120, 215));

            threatButtonsPanel.Controls.AddRange(new Control[] { btnUpdateThreatDB, btnBlockThreat, btnWhitelistThreat, btnThreatReport });

            threatGroup.Controls.AddRange(new Control[] { threatIntelListView, threatButtonsPanel });

            parent.Controls.AddRange(new Control[] { lookupGroup, threatGroup });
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

        private void WorldMapPanel_Paint(object sender, PaintEventArgs e)
        {
            var g = e.Graphics;
            g.Clear(Color.FromArgb(35, 35, 35));

            // Draw simplified world map representation
            using (var pen = new Pen(Color.Gray, 1))
            using (var blockedBrush = new SolidBrush(Color.Red))
            using (var allowedBrush = new SolidBrush(Color.Green))
            using (var suspiciousBrush = new SolidBrush(Color.Yellow))
            {
                // Draw continent outlines (simplified)
                var continents = new (Rectangle rect, Color color)[]
                {
                    // North America - Allowed
                    (new Rectangle(80, 50, 120, 80), Color.Green),
                    // Europe - Mixed
                    (new Rectangle(250, 40, 80, 60), Color.Yellow),
                    // Asia - Blocked
                    (new Rectangle(350, 30, 150, 100), Color.Red),
                    // Africa - Allowed
                    (new Rectangle(240, 110, 90, 120), Color.Green),
                    // South America - Allowed
                    (new Rectangle(120, 140, 60, 120), Color.Green),
                    // Australia - Allowed
                    (new Rectangle(480, 180, 60, 40), Color.Green)
                };

                foreach (var (rect, color) in continents)
                {
                    using (var brush = new SolidBrush(Color.FromArgb(100, color)))
                    {
                        g.FillEllipse(brush, rect);
                        g.DrawEllipse(pen, rect);
                    }
                }

                // Add threat indicators
                var threatPoints = new (Point point, Color color)[]
                {
                    (new Point(400, 80), Color.Red),      // China
                    (new Point(420, 60), Color.Red),      // Russia
                    (new Point(290, 90), Color.Yellow),   // Eastern Europe
                    (new Point(460, 100), Color.Orange)   // Middle East
                };

                foreach (var (point, color) in threatPoints)
                {
                    using (var brush = new SolidBrush(color))
                    {
                        g.FillEllipse(brush, new Rectangle(point.X - 5, point.Y - 5, 10, 10));
                    }
                }
            }

            // Add map title
            using (var font = new Font("Segoe UI", 10F, FontStyle.Bold))
            using (var brush = new SolidBrush(Color.White))
            {
                g.DrawString("Gerçek Zamanlı Coğrafi Güvenlik Haritası", font, brush, new Point(10, 10));
                g.DrawString($"Son Güncelleme: {DateTime.Now:HH:mm:ss}", font, brush, new Point(10, 210));
            }
        }

        private void InitializeData()
        {
            random = new Random();
            geoBlockRules = new List<GeoBlockRule>();
            threatData = new List<ThreatIntelligence>();
            countryDatabase = new Dictionary<string, CountryInfo>();

            LoadSampleData();
        }

        private void LoadCountryDatabase()
        {
            // Sample country data with IP ranges and threat levels
            var countries = new[]
            {
                new CountryInfo { Code = "TR", Name = "🇹🇷 Türkiye", ThreatLevel = "DÜşük", IPRanges = new[] { "85.96.0.0/13", "78.160.0.0/11" } },
                new CountryInfo { Code = "US", Name = "🇺🇸 Amerika", ThreatLevel = "DÜşük", IPRanges = new[] { "8.8.8.0/24", "4.4.4.0/24" } },
                new CountryInfo { Code = "CN", Name = "🇨🇳 Çin", ThreatLevel = "YÜKSEK", IPRanges = new[] { "1.0.0.0/8", "27.0.0.0/8" } },
                new CountryInfo { Code = "RU", Name = "🇷🇺 Rusya", ThreatLevel = "YÜKSEK", IPRanges = new[] { "5.8.0.0/13", "37.140.0.0/13" } },
                new CountryInfo { Code = "DE", Name = "🇩🇪 Almanya", ThreatLevel = "DÜşük", IPRanges = new[] { "2.0.0.0/8", "3.0.0.0/8" } }
            };

            foreach (var country in countries)
            {
                countryDatabase[country.Code] = country;
            }
        }

        private void LoadSampleData()
        {
            // Sample blocked countries
            geoBlockRules.Clear();
            var blockedCountries = new[]
            {
                new GeoBlockRule { CountryCode = "CN", CountryName = "🇨🇳 Çin", Reason = "Yüksek tehdit seviyesi", BlockedDate = DateTime.Now.AddDays(-30), BlockedIPs = 15847 },
                new GeoBlockRule { CountryCode = "RU", CountryName = "🇷🇺 Rusya", Reason = "Bot trafiği", BlockedDate = DateTime.Now.AddDays(-25), BlockedIPs = 8923 },
                new GeoBlockRule { CountryCode = "KP", CountryName = "🇰🇵 Kuzey Kore", Reason = "Güvenlik politikası", BlockedDate = DateTime.Now.AddDays(-60), BlockedIPs = 234 },
                new GeoBlockRule { CountryCode = "IR", CountryName = "🇮🇷 İran", Reason = "Spam trafiği", BlockedDate = DateTime.Now.AddDays(-15), BlockedIPs = 3421 },
                new GeoBlockRule { CountryCode = "PK", CountryName = "🇵🇰 Pakistan", Reason = "Kötü amaçlı etkinlik", BlockedDate = DateTime.Now.AddDays(-10), BlockedIPs = 1876 }
            };

            geoBlockRules.AddRange(blockedCountries);

            // Sample threat intelligence
            threatData.Clear();
            var threats = new[]
            {
                new ThreatIntelligence { IPAddress = "1.2.3.4", Country = "🇨🇳", ThreatType = "Botnet", RiskLevel = "YÜKSEK", FirstSeen = DateTime.Now.AddDays(-5), LastActivity = DateTime.Now.AddHours(-2), Source = "Shodan" },
                new ThreatIntelligence { IPAddress = "5.6.7.8", Country = "🇷🇺", ThreatType = "Brute Force", RiskLevel = "ORTA", FirstSeen = DateTime.Now.AddDays(-3), LastActivity = DateTime.Now.AddHours(-1), Source = "AbuseIPDB" },
                new ThreatIntelligence { IPAddress = "9.10.11.12", Country = "🇮🇷", ThreatType = "Spam", RiskLevel = "DÜşük", FirstSeen = DateTime.Now.AddDays(-1), LastActivity = DateTime.Now.AddMinutes(-30), Source = "SpamHaus" }
            };

            threatData.AddRange(threats);

            UpdateDisplays();
        }

        private void UpdateDisplays()
        {
            // Update country blocking list
            countryBlockListView.Items.Clear();
            foreach (var rule in geoBlockRules.OrderByDescending(r => r.BlockedIPs))
            {
                var item = new ListViewItem(rule.CountryName);
                item.SubItems.Add(rule.CountryCode);
                item.SubItems.Add("🚫 Engelli");
                item.SubItems.Add(rule.Reason);
                item.SubItems.Add(rule.BlockedDate.ToString("dd.MM.yyyy"));
                item.SubItems.Add(DateTime.Now.ToString("HH:mm:ss"));
                item.SubItems.Add(rule.BlockedIPs.ToString("N0"));
                item.BackColor = Color.FromArgb(80, 0, 0);
                countryBlockListView.Items.Add(item);
            }

            // Update threat intelligence list
            threatIntelListView.Items.Clear();
            foreach (var threat in threatData.OrderByDescending(t => t.RiskLevel))
            {
                var item = new ListViewItem(threat.IPAddress);
                item.SubItems.Add(threat.Country);
                item.SubItems.Add(threat.ThreatType);
                item.SubItems.Add(threat.RiskLevel);
                item.SubItems.Add(threat.FirstSeen.ToString("dd.MM HH:mm"));
                item.SubItems.Add(threat.LastActivity.ToString("dd.MM HH:mm"));
                item.SubItems.Add(threat.Source);
                
                switch (threat.RiskLevel)
                {
                    case "YÜKSEK":
                        item.BackColor = Color.FromArgb(100, 0, 0);
                        break;
                    case "ORTA":
                        item.BackColor = Color.FromArgb(100, 50, 0);
                        break;
                    case "DÜşük":
                        item.BackColor = Color.FromArgb(50, 50, 0);
                        break;
                }
                
                threatIntelListView.Items.Add(item);
            }

            // Refresh map
            worldMapPanel.Invalidate();
        }

        private void StartRealtimeUpdates()
        {
            refreshTimer = new System.Windows.Forms.Timer
            {
                Interval = 10000 // 10 seconds
            };
            refreshTimer.Tick += RefreshTimer_Tick;
            refreshTimer.Start();
        }

        private void RefreshTimer_Tick(object sender, EventArgs e)
        {
            // Simulate real-time threat updates
            if (random.Next(10) < 2) // 20% chance
            {
                var newThreat = new ThreatIntelligence
                {
                    IPAddress = $"{random.Next(1, 255)}.{random.Next(1, 255)}.{random.Next(1, 255)}.{random.Next(1, 255)}",
                    Country = "🇨🇳",
                    ThreatType = new[] { "Botnet", "Brute Force", "Spam", "DDoS" }[random.Next(4)],
                    RiskLevel = new[] { "YÜKSEK", "ORTA", "DÜşük" }[random.Next(3)],
                    FirstSeen = DateTime.Now,
                    LastActivity = DateTime.Now,
                    Source = new[] { "Shodan", "AbuseIPDB", "SpamHaus" }[random.Next(3)]
                };

                threatData.Insert(0, newThreat);
                if (threatData.Count > 50)
                    threatData.RemoveAt(threatData.Count - 1);
            }

            UpdateDisplays();
        }

        private void BtnLookupIP_Click(object sender, EventArgs e)
        {
            if (!string.IsNullOrWhiteSpace(txtLookupIP.Text))
            {
                PerformIPLookup(txtLookupIP.Text.Trim());
            }
        }

        private void BtnBulkLookup_Click(object sender, EventArgs e)
        {
            MessageBox.Show("Toplu IP sorgusu özelliği geliştirilme aşamasında...", 
                           "Bulk Lookup", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void PerformIPLookup(string ipAddress)
        {
            // Simulate geolocation lookup
            var sampleResults = new[]
            {
                new { IP = ipAddress, Country = "🇹🇷 Türkiye", City = "İstanbul", ISP = "Türk Telekom", ASN = "AS9121", Coords = "41.0082,28.9784", Risk = "DÜşük" },
                new { IP = ipAddress, Country = "🇺🇸 ABD", City = "New York", ISP = "Verizon", ASN = "AS701", Coords = "40.7128,-74.0060", Risk = "DÜşük" },
                new { IP = ipAddress, Country = "🇨🇳 Çin", City = "Beijing", ISP = "China Telecom", ASN = "AS4134", Coords = "39.9042,116.4074", Risk = "YÜKSEK" }
            };

            var result = sampleResults[random.Next(sampleResults.Length)];
            
            geoLocationListView.Items.Clear();
            var item = new ListViewItem(result.IP);
            item.SubItems.Add(result.Country);
            item.SubItems.Add(result.City);
            item.SubItems.Add(result.ISP);
            item.SubItems.Add(result.ASN);
            item.SubItems.Add(result.Coords);
            item.SubItems.Add(result.Risk);
            
            if (result.Risk == "YÜKSEK")
                item.BackColor = Color.FromArgb(100, 0, 0);
            
            geoLocationListView.Items.Add(item);
        }

        private void BtnAddCountry_Click(object sender, EventArgs e)
        {
            var dialog = new CountrySelectionDialog();
            if (dialog.ShowDialog() == DialogResult.OK)
            {
                var newRule = new GeoBlockRule
                {
                    CountryCode = dialog.SelectedCountryCode,
                    CountryName = dialog.SelectedCountryName,
                    Reason = dialog.BlockReason,
                    BlockedDate = DateTime.Now,
                    BlockedIPs = 0
                };

                geoBlockRules.Add(newRule);
                UpdateDisplays();
                
                MessageBox.Show($"{newRule.CountryName} ülkesi başarıyla engellendi.", 
                               "Ülke Engellendi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnRemoveCountry_Click(object sender, EventArgs e)
        {
            if (countryBlockListView.SelectedItems.Count > 0)
            {
                var selectedCountry = countryBlockListView.SelectedItems[0].SubItems[1].Text;
                var rule = geoBlockRules.FirstOrDefault(r => r.CountryCode == selectedCountry);
                
                if (rule != null)
                {
                    geoBlockRules.Remove(rule);
                    UpdateDisplays();
                    
                    MessageBox.Show($"{rule.CountryName} ülkesinin engeli kaldırıldı.", 
                                   "Engel Kaldırıldı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
            }
        }

        private void BtnEmergencyUnblock_Click(object sender, EventArgs e)
        {
            var result = MessageBox.Show("TÜM coğrafi engellemeleri geçici olarak kaldırmak istediğinizden emin misiniz?\n\nBu işlem güvenlik riskine yol açabilir!", 
                                        "Acil Durum - Tüm Engelleri Kaldır", 
                                        MessageBoxButtons.YesNo, MessageBoxIcon.Warning);
            
            if (result == DialogResult.Yes)
            {
                chkEnableGeoBlocking.Checked = false;
                MessageBox.Show("Acil durum modu etkinleştirildi. Tüm coğrafi engeller geçici olarak kaldırıldı.", 
                               "Acil Durum Aktif", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        protected override void OnFormClosed(FormClosedEventArgs e)
        {
            refreshTimer?.Stop();
            refreshTimer?.Dispose();
            base.OnFormClosed(e);
        }
    }

    // Data Models
    public class CountryInfo
    {
        public string Code { get; set; }
        public string Name { get; set; }
        public string ThreatLevel { get; set; }
        public string[] IPRanges { get; set; }
    }

    public class GeoBlockRule
    {
        public string CountryCode { get; set; }
        public string CountryName { get; set; }
        public string Reason { get; set; }
        public DateTime BlockedDate { get; set; }
        public int BlockedIPs { get; set; }
    }

    public class ThreatIntelligence
    {
        public string IPAddress { get; set; }
        public string Country { get; set; }
        public string ThreatType { get; set; }
        public string RiskLevel { get; set; }
        public DateTime FirstSeen { get; set; }
        public DateTime LastActivity { get; set; }
        public string Source { get; set; }
    }

    // Dialog for country selection
    public partial class CountrySelectionDialog : Form
    {
        public string SelectedCountryCode { get; private set; }
        public string SelectedCountryName { get; private set; }
        public string BlockReason { get; private set; }

        private ComboBox cmbCountries;
        private TextBox txtReason;

        public CountrySelectionDialog()
        {
            InitializeDialog();
        }

        private void InitializeDialog()
        {
            this.Size = new Size(400, 250);
            this.Text = "Ülke Engelleme";
            this.BackColor = Color.FromArgb(30, 30, 30);
            this.ForeColor = Color.White;
            this.StartPosition = FormStartPosition.CenterParent;
            this.FormBorderStyle = FormBorderStyle.FixedDialog;
            this.MaximizeBox = false;
            this.MinimizeBox = false;

            var lblCountry = new Label
            {
                Text = "Engellenecek Ülke:",
                ForeColor = Color.White,
                Location = new Point(20, 30),
                Size = new Size(120, 20)
            };

            cmbCountries = new ComboBox
            {
                DropDownStyle = ComboBoxStyle.DropDownList,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(150, 28),
                Size = new Size(200, 25)
            };

            cmbCountries.Items.AddRange(new string[] {
                "🇨🇳 Çin (CN)",
                "🇷🇺 Rusya (RU)", 
                "🇰🇵 Kuzey Kore (KP)",
                "🇮🇷 İran (IR)",
                "🇵🇰 Pakistan (PK)",
                "🇻🇳 Vietnam (VN)",
                "🇧🇩 Bangladeş (BD)"
            });

            var lblReason = new Label
            {
                Text = "Engelleme Sebebi:",
                ForeColor = Color.White,
                Location = new Point(20, 70),
                Size = new Size(120, 20)
            };

            txtReason = new TextBox
            {
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(150, 68),
                Size = new Size(200, 50),
                Multiline = true,
                Text = "Güvenlik tehdidi"
            };

            var btnOK = new Button
            {
                Text = "Engelle",
                BackColor = Color.FromArgb(196, 43, 28),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Location = new Point(200, 150),
                Size = new Size(80, 30),
                DialogResult = DialogResult.OK
            };

            var btnCancel = new Button
            {
                Text = "İptal",
                BackColor = Color.FromArgb(85, 85, 85),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Location = new Point(290, 150),
                Size = new Size(80, 30),
                DialogResult = DialogResult.Cancel
            };

            btnOK.Click += (s, e) => {
                if (cmbCountries.SelectedItem != null)
                {
                    var selected = cmbCountries.SelectedItem.ToString();
                    SelectedCountryName = selected.Split('(')[0].Trim();
                    SelectedCountryCode = selected.Split('(')[1].Replace(")", "");
                    BlockReason = txtReason.Text;
                }
            };

            this.Controls.AddRange(new Control[] { lblCountry, cmbCountries, lblReason, txtReason, btnOK, btnCancel });
            this.AcceptButton = btnOK;
            this.CancelButton = btnCancel;
        }
    }
}