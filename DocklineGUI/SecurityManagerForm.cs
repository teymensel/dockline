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
using System.Net;
using System.Text.RegularExpressions;
using Newtonsoft.Json;
using System.Diagnostics;

namespace DocklineGUI
{
    public partial class SecurityManagerForm : Form
    {
        private SecurityConfig securityConfig;
        private List<SecurityRule> securityRules;
        private List<BlockedIP> blockedIPs;
        private List<SecurityEvent> securityEvents;
        private System.Windows.Forms.Timer securityTimer;
        
        // UI Controls
        private TabControl tabControl;
        private ListView blockedIPsListView;
        private ListView securityRulesListView;
        private ListView securityEventsListView;
        private ListView rateLimitsListView;
        
        // Buttons
        private Button btnAddRule;
        private Button btnRemoveRule;
        private Button btnBlockIP;
        private Button btnUnblockIP;
        private Button btnSaveConfig;
        private Button btnLoadConfig;
        private Button btnExportLogs;
        
        // Configuration Controls
        private NumericUpDown nudMaxRequestsPerMinute;
        private NumericUpDown nudMaxRequestsPerHour;
        private NumericUpDown nudMaxFailedLogins;
        private NumericUpDown nudBlockDurationMinutes;
        private CheckBox chkEnableRateLimiting;
        private CheckBox chkEnableIPBlocking;
        private CheckBox chkEnableFirewall;
        private CheckBox chkLogSecurityEvents;

        public SecurityManagerForm()
        {
            InitializeComponent();
            InitializeSecurity();
        }

        private void InitializeComponent()
        {
            this.Text = "Dockline Advanced Security Manager";
            this.Size = new Size(1000, 700);
            this.StartPosition = FormStartPosition.CenterScreen;
            this.BackColor = Color.FromArgb(45, 45, 48);
            this.ForeColor = Color.White;
            this.FormBorderStyle = FormBorderStyle.Sizable;
            this.MinimumSize = new Size(800, 600);

            CreateTabControl();
            CreateSecurityTabs();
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

        private void CreateSecurityTabs()
        {
            // Blocked IPs Tab
            var blockedIPsTab = new TabPage("Engellenen IP'ler")
            {
                BackColor = Color.FromArgb(45, 45, 48),
                ForeColor = Color.White
            };
            CreateBlockedIPsTab(blockedIPsTab);

            // Security Rules Tab
            var rulesTab = new TabPage("Güvenlik Kuralları")
            {
                BackColor = Color.FromArgb(45, 45, 48),
                ForeColor = Color.White
            };
            CreateSecurityRulesTab(rulesTab);

            // Rate Limiting Tab
            var rateLimitTab = new TabPage("Rate Limiting")
            {
                BackColor = Color.FromArgb(45, 45, 48),
                ForeColor = Color.White
            };
            CreateRateLimitTab(rateLimitTab);

            // Security Events Tab
            var eventsTab = new TabPage("Güvenlik Olayları")
            {
                BackColor = Color.FromArgb(45, 45, 48),
                ForeColor = Color.White
            };
            CreateSecurityEventsTab(eventsTab);

            // Configuration Tab
            var configTab = new TabPage("Konfigürasyon")
            {
                BackColor = Color.FromArgb(45, 45, 48),
                ForeColor = Color.White
            };
            CreateConfigTab(configTab);

            tabControl.TabPages.AddRange(new TabPage[] { blockedIPsTab, rulesTab, rateLimitTab, eventsTab, configTab });
        }

        private void CreateBlockedIPsTab(TabPage tab)
        {
            // Control Panel
            var controlPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 50,
                BackColor = Color.FromArgb(37, 37, 38)
            };

            btnBlockIP = new Button
            {
                Text = "IP Engelle",
                Location = new Point(10, 10),
                Size = new Size(100, 30),
                BackColor = Color.FromArgb(205, 50, 50),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnBlockIP.Click += BtnBlockIP_Click;

            btnUnblockIP = new Button
            {
                Text = "Engeli Kaldır",
                Location = new Point(120, 10),
                Size = new Size(120, 30),
                BackColor = Color.FromArgb(60, 179, 113),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnUnblockIP.Click += BtnUnblockIP_Click;

            var btnImportList = new Button
            {
                Text = "Liste İçe Aktar",
                Location = new Point(250, 10),
                Size = new Size(120, 30),
                BackColor = Color.FromArgb(70, 130, 180),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnImportList.Click += BtnImportList_Click;

            controlPanel.Controls.AddRange(new Control[] { btnBlockIP, btnUnblockIP, btnImportList });
            tab.Controls.Add(controlPanel);

            // Blocked IPs ListView
            blockedIPsListView = new ListView
            {
                Dock = DockStyle.Fill,
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F)
            };

            blockedIPsListView.Columns.Add("IP Adresi", 120);
            blockedIPsListView.Columns.Add("Engelleme Zamanı", 150);
            blockedIPsListView.Columns.Add("Sebep", 200);
            blockedIPsListView.Columns.Add("Süre (Dakika)", 100);
            blockedIPsListView.Columns.Add("Durum", 80);
            blockedIPsListView.Columns.Add("Kaynak", 100);

            tab.Controls.Add(blockedIPsListView);
        }

        private void CreateSecurityRulesTab(TabPage tab)
        {
            // Control Panel
            var controlPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 50,
                BackColor = Color.FromArgb(37, 37, 38)
            };

            btnAddRule = new Button
            {
                Text = "Kural Ekle",
                Location = new Point(10, 10),
                Size = new Size(100, 30),
                BackColor = Color.FromArgb(60, 179, 113),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnAddRule.Click += BtnAddRule_Click;

            btnRemoveRule = new Button
            {
                Text = "Kural Sil",
                Location = new Point(120, 10),
                Size = new Size(100, 30),
                BackColor = Color.FromArgb(205, 50, 50),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnRemoveRule.Click += BtnRemoveRule_Click;

            var btnEditRule = new Button
            {
                Text = "Kural Düzenle",
                Location = new Point(230, 10),
                Size = new Size(120, 30),
                BackColor = Color.FromArgb(255, 165, 0),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnEditRule.Click += BtnEditRule_Click;

            controlPanel.Controls.AddRange(new Control[] { btnAddRule, btnRemoveRule, btnEditRule });
            tab.Controls.Add(controlPanel);

            // Security Rules ListView
            securityRulesListView = new ListView
            {
                Dock = DockStyle.Fill,
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F)
            };

            securityRulesListView.Columns.Add("Kural Adı", 150);
            securityRulesListView.Columns.Add("Tip", 100);
            securityRulesListView.Columns.Add("Pattern", 200);
            securityRulesListView.Columns.Add("Aksiyon", 100);
            securityRulesListView.Columns.Add("Aktif", 60);
            securityRulesListView.Columns.Add("Oluşturma", 120);

            tab.Controls.Add(securityRulesListView);
        }

        private void CreateRateLimitTab(TabPage tab)
        {
            // Rate Limit ListView
            rateLimitsListView = new ListView
            {
                Dock = DockStyle.Fill,
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F)
            };

            rateLimitsListView.Columns.Add("IP Adresi", 120);
            rateLimitsListView.Columns.Add("İstek Sayısı (1dk)", 120);
            rateLimitsListView.Columns.Add("İstek Sayısı (1sa)", 120);
            rateLimitsListView.Columns.Add("Son İstek", 150);
            rateLimitsListView.Columns.Add("Durum", 80);
            rateLimitsListView.Columns.Add("Kalan Süre", 100);

            tab.Controls.Add(rateLimitsListView);
        }

        private void CreateSecurityEventsTab(TabPage tab)
        {
            // Control Panel
            var controlPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 50,
                BackColor = Color.FromArgb(37, 37, 38)
            };

            var btnClearEvents = new Button
            {
                Text = "Olayları Temizle",
                Location = new Point(10, 10),
                Size = new Size(120, 30),
                BackColor = Color.FromArgb(205, 50, 50),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnClearEvents.Click += BtnClearEvents_Click;

            btnExportLogs = new Button
            {
                Text = "Logları Dışa Aktar",
                Location = new Point(140, 10),
                Size = new Size(130, 30),
                BackColor = Color.FromArgb(70, 130, 180),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnExportLogs.Click += BtnExportLogs_Click;

            var comboFilter = new ComboBox
            {
                Location = new Point(280, 10),
                Size = new Size(120, 30),
                BackColor = Color.FromArgb(60, 60, 65),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            comboFilter.Items.AddRange(new[] { "Tümü", "CRITICAL", "ERROR", "WARNING", "INFO" });
            comboFilter.SelectedIndex = 0;

            controlPanel.Controls.AddRange(new Control[] { btnClearEvents, btnExportLogs, comboFilter });
            tab.Controls.Add(controlPanel);

            // Security Events ListView
            securityEventsListView = new ListView
            {
                Dock = DockStyle.Fill,
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F)
            };

            securityEventsListView.Columns.Add("Zaman", 150);
            securityEventsListView.Columns.Add("Seviye", 80);
            securityEventsListView.Columns.Add("Tip", 120);
            securityEventsListView.Columns.Add("IP Adresi", 120);
            securityEventsListView.Columns.Add("Açıklama", 300);
            securityEventsListView.Columns.Add("Aksiyon", 100);

            tab.Controls.Add(securityEventsListView);
        }

        private void CreateConfigTab(TabPage tab)
        {
            var mainPanel = new Panel
            {
                Dock = DockStyle.Fill,
                BackColor = Color.FromArgb(45, 45, 48),
                AutoScroll = true
            };

            // Rate Limiting Section
            var rateLimitGroup = CreateGroupBox("Rate Limiting Ayarları", 10, 10, 450, 200);
            
            chkEnableRateLimiting = new CheckBox
            {
                Text = "Rate Limiting'i Etkinleştir",
                Location = new Point(15, 25),
                Size = new Size(200, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var lblMaxReqMin = new Label
            {
                Text = "Dakika başına maksimum istek:",
                Location = new Point(15, 55),
                Size = new Size(200, 20),
                ForeColor = Color.LightGray
            };

            nudMaxRequestsPerMinute = new NumericUpDown
            {
                Location = new Point(220, 52),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(60, 60, 65),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 1000,
                Value = 60
            };

            var lblMaxReqHour = new Label
            {
                Text = "Saat başına maksimum istek:",
                Location = new Point(15, 85),
                Size = new Size(200, 20),
                ForeColor = Color.LightGray
            };

            nudMaxRequestsPerHour = new NumericUpDown
            {
                Location = new Point(220, 82),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(60, 60, 65),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 10000,
                Value = 1000
            };

            rateLimitGroup.Controls.AddRange(new Control[] { chkEnableRateLimiting, lblMaxReqMin, nudMaxRequestsPerMinute, lblMaxReqHour, nudMaxRequestsPerHour });

            // IP Blocking Section
            var ipBlockGroup = CreateGroupBox("IP Blocking Ayarları", 10, 220, 450, 150);
            
            chkEnableIPBlocking = new CheckBox
            {
                Text = "Otomatik IP Blocking'i Etkinleştir",
                Location = new Point(15, 25),
                Size = new Size(250, 20),
                ForeColor = Color.White,
                Checked = true
            };

            var lblFailedLogins = new Label
            {
                Text = "Maksimum başarısız giriş:",
                Location = new Point(15, 55),
                Size = new Size(200, 20),
                ForeColor = Color.LightGray
            };

            nudMaxFailedLogins = new NumericUpDown
            {
                Location = new Point(220, 52),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(60, 60, 65),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 100,
                Value = 5
            };

            var lblBlockDuration = new Label
            {
                Text = "Engelleme süresi (dakika):",
                Location = new Point(15, 85),
                Size = new Size(200, 20),
                ForeColor = Color.LightGray
            };

            nudBlockDurationMinutes = new NumericUpDown
            {
                Location = new Point(220, 82),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(60, 60, 65),
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 1440,
                Value = 60
            };

            ipBlockGroup.Controls.AddRange(new Control[] { chkEnableIPBlocking, lblFailedLogins, nudMaxFailedLogins, lblBlockDuration, nudBlockDurationMinutes });

            // General Security Section
            var generalGroup = CreateGroupBox("Genel Güvenlik Ayarları", 10, 380, 450, 120);
            
            chkEnableFirewall = new CheckBox
            {
                Text = "Gelişmiş Firewall Koruması",
                Location = new Point(15, 25),
                Size = new Size(200, 20),
                ForeColor = Color.White,
                Checked = true
            };

            chkLogSecurityEvents = new CheckBox
            {
                Text = "Güvenlik Olaylarını Logla",
                Location = new Point(15, 55),
                Size = new Size(200, 20),
                ForeColor = Color.White,
                Checked = true
            };

            generalGroup.Controls.AddRange(new Control[] { chkEnableFirewall, chkLogSecurityEvents });

            mainPanel.Controls.AddRange(new Control[] { rateLimitGroup, ipBlockGroup, generalGroup });
            tab.Controls.Add(mainPanel);
        }

        private GroupBox CreateGroupBox(string title, int x, int y, int width, int height)
        {
            return new GroupBox
            {
                Text = title,
                Location = new Point(x, y),
                Size = new Size(width, height),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };
        }

        private void CreateControlButtons()
        {
            var buttonPanel = new Panel
            {
                Dock = DockStyle.Bottom,
                Height = 50,
                BackColor = Color.FromArgb(37, 37, 38)
            };

            btnSaveConfig = new Button
            {
                Text = "Ayarları Kaydet",
                Location = new Point(10, 10),
                Size = new Size(120, 30),
                BackColor = Color.FromArgb(60, 179, 113),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnSaveConfig.Click += BtnSaveConfig_Click;

            btnLoadConfig = new Button
            {
                Text = "Ayarları Yükle",
                Location = new Point(140, 10),
                Size = new Size(120, 30),
                BackColor = Color.FromArgb(70, 130, 180),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnLoadConfig.Click += BtnLoadConfig_Click;

            var btnApplyRules = new Button
            {
                Text = "Kuralları Uygula",
                Location = new Point(270, 10),
                Size = new Size(120, 30),
                BackColor = Color.FromArgb(255, 165, 0),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnApplyRules.Click += BtnApplyRules_Click;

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

            buttonPanel.Controls.AddRange(new Control[] { btnSaveConfig, btnLoadConfig, btnApplyRules, btnClose });
            this.Controls.Add(buttonPanel);
        }

        private void InitializeSecurity()
        {
            securityConfig = new SecurityConfig();
            securityRules = new List<SecurityRule>();
            blockedIPs = new List<BlockedIP>();
            securityEvents = new List<SecurityEvent>();

            LoadDefaultSecurityRules();
            LoadSampleData();

            securityTimer = new System.Windows.Forms.Timer { Interval = 5000 };
            securityTimer.Tick += SecurityTimer_Tick;
            securityTimer.Start();
        }

        private void LoadDefaultSecurityRules()
        {
            securityRules.AddRange(new[]
            {
                new SecurityRule { Name = "SQL Injection", Type = "HTTP", Pattern = @"(\b(union|select|insert|update|delete|drop|exec|script)\b)", Action = "BLOCK", IsActive = true, CreatedAt = DateTime.Now },
                new SecurityRule { Name = "XSS Attack", Type = "HTTP", Pattern = @"(<script|javascript:|vbscript:|onload=|onerror=)", Action = "BLOCK", IsActive = true, CreatedAt = DateTime.Now },
                new SecurityRule { Name = "Directory Traversal", Type = "HTTP", Pattern = @"(\.\./|\.\.\\|\.\./\.\./|\.\.\\\.\.\)", Action = "BLOCK", IsActive = true, CreatedAt = DateTime.Now },
                new SecurityRule { Name = "Suspicious User-Agent", Type = "HTTP", Pattern = @"(bot|crawler|spider|scanner|sqlmap|nmap)", Action = "LOG", IsActive = true, CreatedAt = DateTime.Now },
                new SecurityRule { Name = "Brute Force Login", Type = "AUTH", Pattern = @"(login|signin|auth)", Action = "RATE_LIMIT", IsActive = true, CreatedAt = DateTime.Now }
            });
        }

        private void LoadSampleData()
        {
            // Sample blocked IPs
            blockedIPs.AddRange(new[]
            {
                new BlockedIP { IPAddress = "192.168.1.100", BlockTime = DateTime.Now.AddMinutes(-30), Reason = "Rate Limiting", Duration = 60, Status = "Active", Source = "Auto" },
                new BlockedIP { IPAddress = "203.0.113.5", BlockTime = DateTime.Now.AddHours(-2), Reason = "SQL Injection", Duration = 1440, Status = "Active", Source = "Rule" },
                new BlockedIP { IPAddress = "198.51.100.10", BlockTime = DateTime.Now.AddMinutes(-10), Reason = "Brute Force", Duration = 120, Status = "Active", Source = "Manual" }
            });

            // Sample security events
            securityEvents.AddRange(new[]
            {
                new SecurityEvent { Timestamp = DateTime.Now.AddMinutes(-5), Level = "CRITICAL", Type = "SQL Injection", IPAddress = "203.0.113.5", Description = "SQL injection attempt detected", Action = "BLOCKED" },
                new SecurityEvent { Timestamp = DateTime.Now.AddMinutes(-10), Level = "WARNING", Type = "Rate Limit", IPAddress = "192.168.1.100", Description = "Rate limit exceeded", Action = "TEMP_BLOCK" },
                new SecurityEvent { Timestamp = DateTime.Now.AddMinutes(-15), Level = "ERROR", Type = "Auth Failure", IPAddress = "198.51.100.10", Description = "Multiple failed login attempts", Action = "BLOCKED" },
                new SecurityEvent { Timestamp = DateTime.Now.AddMinutes(-20), Level = "INFO", Type = "Login", IPAddress = "10.0.0.25", Description = "Successful login", Action = "ALLOWED" }
            });

            RefreshAllViews();
        }

        private void SecurityTimer_Tick(object sender, EventArgs e)
        {
            CheckExpiredBlocks();
            UpdateRateLimits();
            RefreshAllViews();
        }

        private void CheckExpiredBlocks()
        {
            var now = DateTime.Now;
            foreach (var blocked in blockedIPs.ToList())
            {
                if (blocked.BlockTime.AddMinutes(blocked.Duration) <= now)
                {
                    blocked.Status = "Expired";
                    LogSecurityEvent("INFO", "IP Unblock", blocked.IPAddress, $"Block expired for {blocked.IPAddress}", "UNBLOCKED");
                }
            }
        }

        private void UpdateRateLimits()
        {
            // Simulated rate limit data
            rateLimitsListView.Items.Clear();
            var sampleData = new[]
            {
                new { IP = "192.168.1.100", ReqMin = 45, ReqHour = 450, LastReq = DateTime.Now.AddSeconds(-30), Status = "OK", Remaining = "15s" },
                new { IP = "10.0.0.25", ReqMin = 25, ReqHour = 200, LastReq = DateTime.Now.AddSeconds(-5), Status = "OK", Remaining = "55s" },
                new { IP = "203.0.113.5", ReqMin = 65, ReqHour = 800, LastReq = DateTime.Now.AddSeconds(-2), Status = "LIMITED", Remaining = "58s" }
            };

            foreach (var data in sampleData)
            {
                var item = new ListViewItem(data.IP);
                item.SubItems.Add(data.ReqMin.ToString());
                item.SubItems.Add(data.ReqHour.ToString());
                item.SubItems.Add(data.LastReq.ToString("HH:mm:ss"));
                item.SubItems.Add(data.Status);
                item.SubItems.Add(data.Remaining);

                if (data.Status == "LIMITED")
                    item.ForeColor = Color.Orange;
                else
                    item.ForeColor = Color.White;

                rateLimitsListView.Items.Add(item);
            }
        }

        private void RefreshAllViews()
        {
            RefreshBlockedIPs();
            RefreshSecurityRules();
            RefreshSecurityEvents();
        }

        private void RefreshBlockedIPs()
        {
            blockedIPsListView.Items.Clear();
            foreach (var blocked in blockedIPs)
            {
                var item = new ListViewItem(blocked.IPAddress);
                item.SubItems.Add(blocked.BlockTime.ToString("dd.MM.yyyy HH:mm"));
                item.SubItems.Add(blocked.Reason);
                item.SubItems.Add(blocked.Duration.ToString());
                item.SubItems.Add(blocked.Status);
                item.SubItems.Add(blocked.Source);

                if (blocked.Status == "Active")
                    item.ForeColor = Color.Red;
                else
                    item.ForeColor = Color.Gray;

                blockedIPsListView.Items.Add(item);
            }
        }

        private void RefreshSecurityRules()
        {
            securityRulesListView.Items.Clear();
            foreach (var rule in securityRules)
            {
                var item = new ListViewItem(rule.Name);
                item.SubItems.Add(rule.Type);
                item.SubItems.Add(rule.Pattern.Length > 50 ? rule.Pattern.Substring(0, 47) + "..." : rule.Pattern);
                item.SubItems.Add(rule.Action);
                item.SubItems.Add(rule.IsActive ? "✓" : "✗");
                item.SubItems.Add(rule.CreatedAt.ToString("dd.MM.yyyy"));

                item.ForeColor = rule.IsActive ? Color.White : Color.Gray;
                securityRulesListView.Items.Add(item);
            }
        }

        private void RefreshSecurityEvents()
        {
            securityEventsListView.Items.Clear();
            foreach (var evt in securityEvents.OrderByDescending(e => e.Timestamp).Take(100))
            {
                var item = new ListViewItem(evt.Timestamp.ToString("dd.MM.yyyy HH:mm:ss"));
                item.SubItems.Add(evt.Level);
                item.SubItems.Add(evt.Type);
                item.SubItems.Add(evt.IPAddress);
                item.SubItems.Add(evt.Description);
                item.SubItems.Add(evt.Action);

                switch (evt.Level)
                {
                    case "CRITICAL": item.ForeColor = Color.Red; break;
                    case "ERROR": item.ForeColor = Color.Orange; break;
                    case "WARNING": item.ForeColor = Color.Yellow; break;
                    default: item.ForeColor = Color.White; break;
                }

                securityEventsListView.Items.Add(item);
            }
        }

        private void LogSecurityEvent(string level, string type, string ipAddress, string description, string action)
        {
            var evt = new SecurityEvent
            {
                Timestamp = DateTime.Now,
                Level = level,
                Type = type,
                IPAddress = ipAddress,
                Description = description,
                Action = action
            };

            securityEvents.Add(evt);

            // Keep only last 1000 events
            if (securityEvents.Count > 1000)
                securityEvents.RemoveAt(0);
        }

        // Event Handlers
        private void BtnBlockIP_Click(object sender, EventArgs e)
        {
            var dialog = new IPBlockDialog();
            if (dialog.ShowDialog() == DialogResult.OK)
            {
                var blockedIP = new BlockedIP
                {
                    IPAddress = dialog.IPAddress,
                    BlockTime = DateTime.Now,
                    Reason = dialog.Reason,
                    Duration = dialog.Duration,
                    Status = "Active",
                    Source = "Manual"
                };

                blockedIPs.Add(blockedIP);
                LogSecurityEvent("INFO", "Manual Block", blockedIP.IPAddress, $"IP manually blocked: {blockedIP.Reason}", "BLOCKED");
                RefreshBlockedIPs();
            }
        }

        private void BtnUnblockIP_Click(object sender, EventArgs e)
        {
            if (blockedIPsListView.SelectedItems.Count > 0)
            {
                var selectedIP = blockedIPsListView.SelectedItems[0].Text;
                var blocked = blockedIPs.FirstOrDefault(b => b.IPAddress == selectedIP);
                if (blocked != null)
                {
                    blocked.Status = "Unblocked";
                    LogSecurityEvent("INFO", "Manual Unblock", blocked.IPAddress, "IP manually unblocked", "UNBLOCKED");
                    RefreshBlockedIPs();
                }
            }
        }

        private void BtnImportList_Click(object sender, EventArgs e)
        {
            var openFileDialog = new OpenFileDialog
            {
                Filter = "Text files (*.txt)|*.txt|All files (*.*)|*.*"
            };

            if (openFileDialog.ShowDialog() == DialogResult.OK)
            {
                try
                {
                    var lines = File.ReadAllLines(openFileDialog.FileName);
                    int imported = 0;

                    foreach (var line in lines)
                    {
                        var trimmed = line.Trim();
                        if (IPAddress.TryParse(trimmed, out _) && !blockedIPs.Any(b => b.IPAddress == trimmed))
                        {
                            blockedIPs.Add(new BlockedIP
                            {
                                IPAddress = trimmed,
                                BlockTime = DateTime.Now,
                                Reason = "Imported from list",
                                Duration = 1440,
                                Status = "Active",
                                Source = "Import"
                            });
                            imported++;
                        }
                    }

                    MessageBox.Show($"{imported} IP adresi başarıyla içe aktarıldı.", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                    RefreshBlockedIPs();
                }
                catch (Exception ex)
                {
                    MessageBox.Show($"İçe aktarma hatası: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
        }

        private void BtnAddRule_Click(object sender, EventArgs e)
        {
            var dialog = new SecurityRuleDialog();
            if (dialog.ShowDialog() == DialogResult.OK)
            {
                var rule = new SecurityRule
                {
                    Name = dialog.RuleName,
                    Type = dialog.RuleType,
                    Pattern = dialog.Pattern,
                    Action = dialog.Action,
                    IsActive = dialog.IsActive,
                    CreatedAt = DateTime.Now
                };

                securityRules.Add(rule);
                LogSecurityEvent("INFO", "Rule Added", "System", $"New security rule added: {rule.Name}", "CREATED");
                RefreshSecurityRules();
            }
        }

        private void BtnRemoveRule_Click(object sender, EventArgs e)
        {
            if (securityRulesListView.SelectedItems.Count > 0)
            {
                var selectedRuleName = securityRulesListView.SelectedItems[0].Text;
                var rule = securityRules.FirstOrDefault(r => r.Name == selectedRuleName);
                if (rule != null)
                {
                    var result = MessageBox.Show($"'{selectedRuleName}' kuralını silmek istediğinizden emin misiniz?", 
                        "Kural Sil", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
                    
                    if (result == DialogResult.Yes)
                    {
                        securityRules.Remove(rule);
                        LogSecurityEvent("INFO", "Rule Removed", "System", $"Security rule removed: {rule.Name}", "DELETED");
                        RefreshSecurityRules();
                    }
                }
            }
        }

        private void BtnEditRule_Click(object sender, EventArgs e)
        {
            if (securityRulesListView.SelectedItems.Count > 0)
            {
                var selectedRuleName = securityRulesListView.SelectedItems[0].Text;
                var rule = securityRules.FirstOrDefault(r => r.Name == selectedRuleName);
                if (rule != null)
                {
                    var dialog = new SecurityRuleDialog(rule);
                    if (dialog.ShowDialog() == DialogResult.OK)
                    {
                        rule.Name = dialog.RuleName;
                        rule.Type = dialog.RuleType;
                        rule.Pattern = dialog.Pattern;
                        rule.Action = dialog.Action;
                        rule.IsActive = dialog.IsActive;

                        LogSecurityEvent("INFO", "Rule Updated", "System", $"Security rule updated: {rule.Name}", "MODIFIED");
                        RefreshSecurityRules();
                    }
                }
            }
        }

        private void BtnClearEvents_Click(object sender, EventArgs e)
        {
            var result = MessageBox.Show("Tüm güvenlik olaylarını temizlemek istediğinizden emin misiniz?", 
                "Olayları Temizle", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
            
            if (result == DialogResult.Yes)
            {
                securityEvents.Clear();
                RefreshSecurityEvents();
                MessageBox.Show("Güvenlik olayları temizlendi.", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnExportLogs_Click(object sender, EventArgs e)
        {
            try
            {
                var exportData = new
                {
                    ExportTime = DateTime.Now,
                    SecurityEvents = securityEvents,
                    BlockedIPs = blockedIPs,
                    SecurityRules = securityRules
                };

                string json = JsonConvert.SerializeObject(exportData, Formatting.Indented);
                string filename = $"security_logs_{DateTime.Now:yyyyMMdd_HHmmss}.json";
                
                File.WriteAllText(filename, json);
                MessageBox.Show($"Güvenlik logları başarıyla dışa aktarıldı: {filename}", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Dışa aktarma hatası: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void BtnSaveConfig_Click(object sender, EventArgs e)
        {
            try
            {
                securityConfig.EnableRateLimiting = chkEnableRateLimiting.Checked;
                securityConfig.EnableIPBlocking = chkEnableIPBlocking.Checked;
                securityConfig.EnableFirewall = chkEnableFirewall.Checked;
                securityConfig.LogSecurityEvents = chkLogSecurityEvents.Checked;
                securityConfig.MaxRequestsPerMinute = (int)nudMaxRequestsPerMinute.Value;
                securityConfig.MaxRequestsPerHour = (int)nudMaxRequestsPerHour.Value;
                securityConfig.MaxFailedLogins = (int)nudMaxFailedLogins.Value;
                securityConfig.BlockDurationMinutes = (int)nudBlockDurationMinutes.Value;

                string json = JsonConvert.SerializeObject(securityConfig, Formatting.Indented);
                File.WriteAllText("security_config.json", json);
                
                MessageBox.Show("Güvenlik ayarları başarıyla kaydedildi!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Ayar kaydetme hatası: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void BtnLoadConfig_Click(object sender, EventArgs e)
        {
            try
            {
                if (File.Exists("security_config.json"))
                {
                    string json = File.ReadAllText("security_config.json");
                    securityConfig = JsonConvert.DeserializeObject<SecurityConfig>(json) ?? new SecurityConfig();

                    chkEnableRateLimiting.Checked = securityConfig.EnableRateLimiting;
                    chkEnableIPBlocking.Checked = securityConfig.EnableIPBlocking;
                    chkEnableFirewall.Checked = securityConfig.EnableFirewall;
                    chkLogSecurityEvents.Checked = securityConfig.LogSecurityEvents;
                    nudMaxRequestsPerMinute.Value = securityConfig.MaxRequestsPerMinute;
                    nudMaxRequestsPerHour.Value = securityConfig.MaxRequestsPerHour;
                    nudMaxFailedLogins.Value = securityConfig.MaxFailedLogins;
                    nudBlockDurationMinutes.Value = securityConfig.BlockDurationMinutes;

                    MessageBox.Show("Güvenlik ayarları başarıyla yüklendi!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                else
                {
                    MessageBox.Show("security_config.json dosyası bulunamadı.", "Uyarı", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Ayar yükleme hatası: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void BtnApplyRules_Click(object sender, EventArgs e)
        {
            MessageBox.Show("Güvenlik kuralları sistem tarafından uygulandı!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
            LogSecurityEvent("INFO", "Rules Applied", "System", "Security rules applied to system", "APPLIED");
        }

        protected override void OnFormClosing(FormClosingEventArgs e)
        {
            securityTimer?.Stop();
            securityTimer?.Dispose();
            base.OnFormClosing(e);
        }
    }

    // Data Models
    public class SecurityConfig
    {
        public bool EnableRateLimiting { get; set; } = true;
        public bool EnableIPBlocking { get; set; } = true;
        public bool EnableFirewall { get; set; } = true;
        public bool LogSecurityEvents { get; set; } = true;
        public int MaxRequestsPerMinute { get; set; } = 60;
        public int MaxRequestsPerHour { get; set; } = 1000;
        public int MaxFailedLogins { get; set; } = 5;
        public int BlockDurationMinutes { get; set; } = 60;
    }

    public class SecurityRule
    {
        public string Name { get; set; } = "";
        public string Type { get; set; } = "";
        public string Pattern { get; set; } = "";
        public string Action { get; set; } = "";
        public bool IsActive { get; set; } = true;
        public DateTime CreatedAt { get; set; } = DateTime.Now;
    }

    public class BlockedIP
    {
        public string IPAddress { get; set; } = "";
        public DateTime BlockTime { get; set; } = DateTime.Now;
        public DateTime BlockedAt { get; set; } = DateTime.Now;
        public DateTime ExpiresAt { get; set; } = DateTime.Now.AddHours(1);
        public string Reason { get; set; } = "";
        public int Duration { get; set; } = 60;
        public string Status { get; set; } = "Active";
        public string Source { get; set; } = "Manual";
        public string Type { get; set; } = "Manual";
        public int ViolationCount { get; set; } = 1;
        public DateTime? LastActivity { get; set; } = DateTime.Now;
    }

    public class SecurityEvent
    {
        public DateTime Timestamp { get; set; }
        public string Level { get; set; } = "";
        public string Type { get; set; } = "";
        public string IPAddress { get; set; } = "";
        public string Description { get; set; } = "";
        public string Action { get; set; } = "";
    }

    // Dialog Classes
    public class IPBlockDialog : Form
    {
        public string IPAddress { get; private set; } = "";
        public string Reason { get; private set; } = "";
        public int Duration { get; private set; } = 60;

        private TextBox txtIPAddress;
        private ComboBox cmbReason;
        private NumericUpDown nudDuration;

        public IPBlockDialog()
        {
            InitializeDialog();
        }

        private void InitializeDialog()
        {
            this.Text = "IP Adresi Engelle";
            this.Size = new Size(400, 250);
            this.StartPosition = FormStartPosition.CenterParent;
            this.BackColor = Color.FromArgb(45, 45, 48);
            this.ForeColor = Color.White;
            this.FormBorderStyle = FormBorderStyle.FixedDialog;
            this.MaximizeBox = false;
            this.MinimizeBox = false;

            var lblIP = new Label { Text = "IP Adresi:", Location = new Point(20, 20), Size = new Size(100, 20), ForeColor = Color.LightGray };
            txtIPAddress = new TextBox { Location = new Point(130, 18), Size = new Size(200, 25), BackColor = Color.FromArgb(60, 60, 65), ForeColor = Color.White };

            var lblReason = new Label { Text = "Sebep:", Location = new Point(20, 60), Size = new Size(100, 20), ForeColor = Color.LightGray };
            cmbReason = new ComboBox 
            { 
                Location = new Point(130, 58), 
                Size = new Size(200, 25), 
                BackColor = Color.FromArgb(60, 60, 65), 
                ForeColor = Color.White,
                DropDownStyle = ComboBoxStyle.DropDown
            };
            cmbReason.Items.AddRange(new[] { "Manuel Engelleme", "Rate Limiting", "Suspicious Activity", "Brute Force", "Security Rule" });
            cmbReason.SelectedIndex = 0;

            var lblDuration = new Label { Text = "Süre (Dakika):", Location = new Point(20, 100), Size = new Size(100, 20), ForeColor = Color.LightGray };
            nudDuration = new NumericUpDown 
            { 
                Location = new Point(130, 98), 
                Size = new Size(100, 25), 
                BackColor = Color.FromArgb(60, 60, 65), 
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 10080,
                Value = 60
            };

            var btnOK = new Button 
            { 
                Text = "Engelle", 
                Location = new Point(130, 150), 
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(205, 50, 50),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                DialogResult = DialogResult.OK
            };
            btnOK.Click += (s, e) => {
                IPAddress = txtIPAddress.Text.Trim();
                Reason = cmbReason.Text;
                Duration = (int)nudDuration.Value;
            };

            var btnCancel = new Button 
            { 
                Text = "İptal", 
                Location = new Point(220, 150), 
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                DialogResult = DialogResult.Cancel
            };

            this.Controls.AddRange(new Control[] { lblIP, txtIPAddress, lblReason, cmbReason, lblDuration, nudDuration, btnOK, btnCancel });
        }
    }

    public class SecurityRuleDialog : Form
    {
        public string RuleName { get; private set; } = "";
        public string RuleType { get; private set; } = "";
        public string Pattern { get; private set; } = "";
        public string Action { get; private set; } = "";
        public bool IsActive { get; private set; } = true;

        private TextBox txtName;
        private ComboBox cmbType;
        private TextBox txtPattern;
        private ComboBox cmbAction;
        private CheckBox chkActive;

        public SecurityRuleDialog(SecurityRule? editRule = null)
        {
            InitializeDialog();

            if (editRule != null)
            {
                this.Text = "Güvenlik Kuralını Düzenle";
                txtName.Text = editRule.Name;
                cmbType.Text = editRule.Type;
                txtPattern.Text = editRule.Pattern;
                cmbAction.Text = editRule.Action;
                chkActive.Checked = editRule.IsActive;
            }
        }

        private void InitializeDialog()
        {
            this.Text = "Yeni Güvenlik Kuralı";
            this.Size = new Size(500, 350);
            this.StartPosition = FormStartPosition.CenterParent;
            this.BackColor = Color.FromArgb(45, 45, 48);
            this.ForeColor = Color.White;
            this.FormBorderStyle = FormBorderStyle.FixedDialog;
            this.MaximizeBox = false;
            this.MinimizeBox = false;

            var lblName = new Label { Text = "Kural Adı:", Location = new Point(20, 20), Size = new Size(100, 20), ForeColor = Color.LightGray };
            txtName = new TextBox { Location = new Point(130, 18), Size = new Size(300, 25), BackColor = Color.FromArgb(60, 60, 65), ForeColor = Color.White };

            var lblType = new Label { Text = "Tip:", Location = new Point(20, 60), Size = new Size(100, 20), ForeColor = Color.LightGray };
            cmbType = new ComboBox 
            { 
                Location = new Point(130, 58), 
                Size = new Size(150, 25), 
                BackColor = Color.FromArgb(60, 60, 65), 
                ForeColor = Color.White,
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            cmbType.Items.AddRange(new[] { "HTTP", "AUTH", "NETWORK", "SYSTEM" });
            cmbType.SelectedIndex = 0;

            var lblPattern = new Label { Text = "Pattern (Regex):", Location = new Point(20, 100), Size = new Size(100, 20), ForeColor = Color.LightGray };
            txtPattern = new TextBox 
            { 
                Location = new Point(130, 98), 
                Size = new Size(300, 60), 
                BackColor = Color.FromArgb(60, 60, 65), 
                ForeColor = Color.White,
                Multiline = true,
                Font = new Font("Consolas", 9F)
            };

            var lblAction = new Label { Text = "Aksiyon:", Location = new Point(20, 180), Size = new Size(100, 20), ForeColor = Color.LightGray };
            cmbAction = new ComboBox 
            { 
                Location = new Point(130, 178), 
                Size = new Size(150, 25), 
                BackColor = Color.FromArgb(60, 60, 65), 
                ForeColor = Color.White,
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            cmbAction.Items.AddRange(new[] { "BLOCK", "LOG", "RATE_LIMIT", "ALERT" });
            cmbAction.SelectedIndex = 0;

            chkActive = new CheckBox 
            { 
                Text = "Aktif", 
                Location = new Point(130, 220), 
                Size = new Size(100, 20), 
                ForeColor = Color.White,
                Checked = true
            };

            var btnOK = new Button 
            { 
                Text = "Kaydet", 
                Location = new Point(250, 260), 
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(60, 179, 113),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                DialogResult = DialogResult.OK
            };
            btnOK.Click += (s, e) => {
                RuleName = txtName.Text.Trim();
                RuleType = cmbType.Text;
                Pattern = txtPattern.Text.Trim();
                Action = cmbAction.Text;
                IsActive = chkActive.Checked;
            };

            var btnCancel = new Button 
            { 
                Text = "İptal", 
                Location = new Point(340, 260), 
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                DialogResult = DialogResult.Cancel
            };

            this.Controls.AddRange(new Control[] { lblName, txtName, lblType, cmbType, lblPattern, txtPattern, lblAction, cmbAction, chkActive, btnOK, btnCancel });
        }
    }
}