using System;
using System.Collections.Generic;
using System.ComponentModel;
using System.Data;
using System.Drawing;
using System.Linq;
using System.Text;
using System.Threading.Tasks;
using System.Windows.Forms;
using System.Diagnostics;
using System.Net.NetworkInformation;
using System.IO;
using Newtonsoft.Json;
using System.Net;

namespace DocklineGUI
{
    public partial class SystemMonitoringForm : Form
    {
        private System.Windows.Forms.Timer monitoringTimer;
        private PerformanceCounter cpuCounter;
        private PerformanceCounter ramCounter;
        private List<SystemMetric> systemMetrics;
        private List<ActiveConnection> activeConnections;
        private List<UserSession> activeSessions;
        
        // Chart Controls
        private Panel cpuChartPanel;
        private Panel memoryChartPanel;
        private Panel networkChartPanel;
        
        // Data Lists
        private ListView activeUsersListView;
        private ListView connectionsListView;
        private ListView alertsListView;
        
        // Status Labels
        private Label lblCpuUsage;
        private Label lblMemoryUsage;
        private Label lblDiskUsage;
        private Label lblNetworkTraffic;
        private Label lblActiveUsers;
        private Label lblTotalConnections;
        
        // Buttons
        private Button btnRefresh;
        private Button btnExportReport;
        private Button btnSettings;
        private Button btnBlockIP;
        private Button btnKillSession;

        public SystemMonitoringForm()
        {
            InitializeComponent();
            InitializeMonitoring();
        }

        private void InitializeComponent()
        {
            this.Text = "Dockline System Monitoring - Anlık İzleme";
            this.Size = new Size(1200, 800);
            this.StartPosition = FormStartPosition.CenterScreen;
            this.BackColor = Color.FromArgb(45, 45, 48);
            this.ForeColor = Color.White;
            this.FormBorderStyle = FormBorderStyle.Sizable;
            this.MinimumSize = new Size(1000, 600);

            CreateMainLayout();
            CreateStatusPanels();
            CreateChartPanels();
            CreateDataGrids();
            CreateControlButtons();
        }

        private void CreateMainLayout()
        {
            // Main container with tabs
            var tabControl = new TabControl
            {
                Dock = DockStyle.Fill,
                BackColor = Color.FromArgb(37, 37, 38),
                ForeColor = Color.White
            };

            // System Performance Tab
            var performanceTab = new TabPage("Sistem Performansı")
            {
                BackColor = Color.FromArgb(45, 45, 48),
                ForeColor = Color.White
            };
            
            // Active Users Tab
            var usersTab = new TabPage("Anlık Kullanıcılar")
            {
                BackColor = Color.FromArgb(45, 45, 48),
                ForeColor = Color.White
            };
            
            // Network Connections Tab
            var networkTab = new TabPage("Ağ Bağlantıları")
            {
                BackColor = Color.FromArgb(45, 45, 48),
                ForeColor = Color.White
            };
            
            // Security Alerts Tab
            var alertsTab = new TabPage("Güvenlik Uyarıları")
            {
                BackColor = Color.FromArgb(45, 45, 48),
                ForeColor = Color.White
            };

            tabControl.TabPages.AddRange(new TabPage[] { performanceTab, usersTab, networkTab, alertsTab });
            this.Controls.Add(tabControl);

            // Store tab references
            this.Tag = new { PerformanceTab = performanceTab, UsersTab = usersTab, NetworkTab = networkTab, AlertsTab = alertsTab };
        }

        private void CreateStatusPanels()
        {
            var performanceTab = ((dynamic)this.Tag).PerformanceTab as TabPage;
            
            // Top status panel
            var statusPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 120,
                BackColor = Color.FromArgb(37, 37, 38),
                BorderStyle = BorderStyle.FixedSingle
            };

            // CPU Usage Panel
            var cpuPanel = CreateStatusCard("CPU Kullanımı", "0%", 0, 10);
            lblCpuUsage = cpuPanel.Controls.OfType<Label>().Last();
            
            // Memory Usage Panel
            var memPanel = CreateStatusCard("Bellek Kullanımı", "0%", 200, 10);
            lblMemoryUsage = memPanel.Controls.OfType<Label>().Last();
            
            // Disk Usage Panel
            var diskPanel = CreateStatusCard("Disk Kullanımı", "0%", 400, 10);
            lblDiskUsage = diskPanel.Controls.OfType<Label>().Last();
            
            // Active Users Panel
            var usersPanel = CreateStatusCard("Aktif Kullanıcılar", "0", 600, 10);
            lblActiveUsers = usersPanel.Controls.OfType<Label>().Last();
            
            // Network Traffic Panel
            var networkPanel = CreateStatusCard("Ağ Trafiği", "0 KB/s", 800, 10);
            lblNetworkTraffic = networkPanel.Controls.OfType<Label>().Last();

            statusPanel.Controls.AddRange(new Control[] { cpuPanel, memPanel, diskPanel, usersPanel, networkPanel });
            performanceTab.Controls.Add(statusPanel);
        }

        private Panel CreateStatusCard(string title, string value, int x, int y)
        {
            var panel = new Panel
            {
                Location = new Point(x, y),
                Size = new Size(180, 100),
                BackColor = Color.FromArgb(60, 60, 65),
                BorderStyle = BorderStyle.FixedSingle
            };

            var titleLabel = new Label
            {
                Text = title,
                Location = new Point(10, 10),
                Size = new Size(160, 20),
                ForeColor = Color.LightGray,
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };

            var valueLabel = new Label
            {
                Text = value,
                Location = new Point(10, 40),
                Size = new Size(160, 35),
                ForeColor = Color.Cyan,
                Font = new Font("Segoe UI", 16F, FontStyle.Bold),
                TextAlign = ContentAlignment.MiddleCenter
            };

            panel.Controls.AddRange(new Control[] { titleLabel, valueLabel });
            return panel;
        }

        private void CreateChartPanels()
        {
            var performanceTab = ((dynamic)this.Tag).PerformanceTab as TabPage;
            
            // Charts container
            var chartsPanel = new Panel
            {
                Dock = DockStyle.Fill,
                BackColor = Color.FromArgb(45, 45, 48)
            };

            // CPU Chart
            cpuChartPanel = new Panel
            {
                Location = new Point(10, 10),
                Size = new Size(380, 200),
                BackColor = Color.FromArgb(30, 30, 30),
                BorderStyle = BorderStyle.FixedSingle
            };
            var cpuChartLabel = new Label
            {
                Text = "CPU Kullanım Grafiği",
                Location = new Point(10, 5),
                Size = new Size(200, 20),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };
            cpuChartPanel.Controls.Add(cpuChartLabel);

            // Memory Chart
            memoryChartPanel = new Panel
            {
                Location = new Point(400, 10),
                Size = new Size(380, 200),
                BackColor = Color.FromArgb(30, 30, 30),
                BorderStyle = BorderStyle.FixedSingle
            };
            var memChartLabel = new Label
            {
                Text = "Bellek Kullanım Grafiği",
                Location = new Point(10, 5),
                Size = new Size(200, 20),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };
            memoryChartPanel.Controls.Add(memChartLabel);

            // Network Chart
            networkChartPanel = new Panel
            {
                Location = new Point(10, 220),
                Size = new Size(770, 200),
                BackColor = Color.FromArgb(30, 30, 30),
                BorderStyle = BorderStyle.FixedSingle
            };
            var netChartLabel = new Label
            {
                Text = "Ağ Trafiği Grafiği",
                Location = new Point(10, 5),
                Size = new Size(200, 20),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold)
            };
            networkChartPanel.Controls.Add(netChartLabel);

            chartsPanel.Controls.AddRange(new Control[] { cpuChartPanel, memoryChartPanel, networkChartPanel });
            performanceTab.Controls.Add(chartsPanel);
        }

        private void CreateDataGrids()
        {
            CreateActiveUsersGrid();
            CreateConnectionsGrid();
            CreateAlertsGrid();
        }

        private void CreateActiveUsersGrid()
        {
            var usersTab = ((dynamic)this.Tag).UsersTab as TabPage;

            // Control panel
            var controlPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 50,
                BackColor = Color.FromArgb(37, 37, 38)
            };

            btnKillSession = new Button
            {
                Text = "Oturumu Sonlandır",
                Location = new Point(10, 10),
                Size = new Size(150, 30),
                BackColor = Color.FromArgb(205, 50, 50),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnKillSession.Click += BtnKillSession_Click;

            btnBlockIP = new Button
            {
                Text = "IP Engelle",
                Location = new Point(170, 10),
                Size = new Size(100, 30),
                BackColor = Color.FromArgb(180, 50, 50),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnBlockIP.Click += BtnBlockIP_Click;

            controlPanel.Controls.AddRange(new Control[] { btnKillSession, btnBlockIP });
            usersTab.Controls.Add(controlPanel);

            // Users ListView
            activeUsersListView = new ListView
            {
                Dock = DockStyle.Fill,
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F)
            };

            activeUsersListView.Columns.Add("Session ID", 100);
            activeUsersListView.Columns.Add("IP Adresi", 120);
            activeUsersListView.Columns.Add("User Agent", 200);
            activeUsersListView.Columns.Add("Bağlantı Zamanı", 150);
            activeUsersListView.Columns.Add("Son Aktivite", 150);
            activeUsersListView.Columns.Add("Sayfa", 150);
            activeUsersListView.Columns.Add("Durum", 80);

            usersTab.Controls.Add(activeUsersListView);
        }

        private void CreateConnectionsGrid()
        {
            var networkTab = ((dynamic)this.Tag).NetworkTab as TabPage;

            connectionsListView = new ListView
            {
                Dock = DockStyle.Fill,
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F)
            };

            connectionsListView.Columns.Add("Protocol", 80);
            connectionsListView.Columns.Add("Local Address", 150);
            connectionsListView.Columns.Add("Local Port", 80);
            connectionsListView.Columns.Add("Remote Address", 150);
            connectionsListView.Columns.Add("Remote Port", 80);
            connectionsListView.Columns.Add("State", 100);
            connectionsListView.Columns.Add("Process", 120);

            networkTab.Controls.Add(connectionsListView);
        }

        private void CreateAlertsGrid()
        {
            var alertsTab = ((dynamic)this.Tag).AlertsTab as TabPage;

            alertsListView = new ListView
            {
                Dock = DockStyle.Fill,
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F)
            };

            alertsListView.Columns.Add("Zaman", 150);
            alertsListView.Columns.Add("Seviye", 80);
            alertsListView.Columns.Add("Tip", 120);
            alertsListView.Columns.Add("IP Adresi", 120);
            alertsListView.Columns.Add("Açıklama", 300);
            alertsListView.Columns.Add("Durum", 80);

            alertsTab.Controls.Add(alertsListView);

            // Add sample alerts
            LoadSampleAlerts();
        }

        private void CreateControlButtons()
        {
            var buttonPanel = new Panel
            {
                Dock = DockStyle.Bottom,
                Height = 50,
                BackColor = Color.FromArgb(37, 37, 38)
            };

            btnRefresh = new Button
            {
                Text = "Yenile",
                Location = new Point(10, 10),
                Size = new Size(100, 30),
                BackColor = Color.FromArgb(70, 130, 180),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnRefresh.Click += BtnRefresh_Click;

            btnExportReport = new Button
            {
                Text = "Rapor Ver",
                Location = new Point(120, 10),
                Size = new Size(100, 30),
                BackColor = Color.FromArgb(60, 179, 113),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnExportReport.Click += BtnExportReport_Click;

            btnSettings = new Button
            {
                Text = "Ayarlar",
                Location = new Point(230, 10),
                Size = new Size(100, 30),
                BackColor = Color.FromArgb(128, 128, 128),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnSettings.Click += BtnSettings_Click;

            var closeBtn = new Button
            {
                Text = "Kapat",
                Location = new Point(this.Width - 110, 10),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(180, 50, 50),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Anchor = AnchorStyles.Top | AnchorStyles.Right
            };
            closeBtn.Click += (s, e) => this.Close();

            buttonPanel.Controls.AddRange(new Control[] { btnRefresh, btnExportReport, btnSettings, closeBtn });
            this.Controls.Add(buttonPanel);
        }

        private void InitializeMonitoring()
        {
            systemMetrics = new List<SystemMetric>();
            activeConnections = new List<ActiveConnection>();
            activeSessions = new List<UserSession>();

            try
            {
                cpuCounter = new PerformanceCounter("Processor", "% Processor Time", "_Total");
                ramCounter = new PerformanceCounter("Memory", "Available MBytes");
            }
            catch (Exception ex)
            {
                LogError($"Performance counter initialization failed: {ex.Message}");
            }

            monitoringTimer = new System.Windows.Forms.Timer
            {
                Interval = 2000 // 2 seconds
            };
            monitoringTimer.Tick += MonitoringTimer_Tick;
            monitoringTimer.Start();

            LoadInitialData();
        }

        private void MonitoringTimer_Tick(object sender, EventArgs e)
        {
            UpdateSystemMetrics();
            UpdateActiveUsers();
            UpdateNetworkConnections();
            UpdateCharts();
        }

        private void UpdateSystemMetrics()
        {
            try
            {
                // CPU Usage
                float cpuUsage = cpuCounter?.NextValue() ?? 0f;
                lblCpuUsage.Text = $"{cpuUsage:F1}%";
                lblCpuUsage.ForeColor = cpuUsage > 80 ? Color.Red : cpuUsage > 60 ? Color.Orange : Color.Cyan;

                // Memory Usage
                float availableRAM = ramCounter?.NextValue() ?? 0f;
                float totalRAM = GetTotalRAM();
                float usedRAM = totalRAM - availableRAM;
                float memoryPercentage = (usedRAM / totalRAM) * 100;
                lblMemoryUsage.Text = $"{memoryPercentage:F1}%";
                lblMemoryUsage.ForeColor = memoryPercentage > 80 ? Color.Red : memoryPercentage > 60 ? Color.Orange : Color.Cyan;

                // Disk Usage
                DriveInfo cDrive = new DriveInfo("C");
                if (cDrive.IsReady)
                {
                    double diskUsedPercentage = ((double)(cDrive.TotalSize - cDrive.TotalFreeSpace) / cDrive.TotalSize) * 100;
                    lblDiskUsage.Text = $"{diskUsedPercentage:F1}%";
                    lblDiskUsage.ForeColor = diskUsedPercentage > 90 ? Color.Red : diskUsedPercentage > 75 ? Color.Orange : Color.Cyan;
                }

                // Active Users Count
                lblActiveUsers.Text = activeSessions.Count.ToString();
                lblActiveUsers.ForeColor = activeSessions.Count > 50 ? Color.Orange : Color.Cyan;

                // Network Traffic (simulated for now)
                Random rand = new Random();
                int networkTraffic = rand.Next(10, 1000);
                lblNetworkTraffic.Text = $"{networkTraffic} KB/s";

                // Add to metrics history
                systemMetrics.Add(new SystemMetric
                {
                    Timestamp = DateTime.Now,
                    CpuUsage = cpuUsage,
                    MemoryUsage = memoryPercentage,
                    DiskUsage = cDrive.IsReady ? ((double)(cDrive.TotalSize - cDrive.TotalFreeSpace) / cDrive.TotalSize) * 100 : 0,
                    NetworkTraffic = networkTraffic
                });

                // Keep only last 100 entries
                if (systemMetrics.Count > 100)
                    systemMetrics.RemoveAt(0);
            }
            catch (Exception ex)
            {
                LogError($"System metrics update failed: {ex.Message}");
            }
        }

        private float GetTotalRAM()
        {
            try
            {
                // Alternative method using Environment for approximate RAM info
                // This is a simplified approach without System.Management dependency
                return 16384f; // Simulated 16GB for display purposes
            }
            catch
            {
                return 8192f; // Default 8GB
            }
        }

        private void UpdateActiveUsers()
        {
            // Simulate active user sessions
            if (activeSessions.Count == 0)
            {
                LoadSampleSessions();
            }

            activeUsersListView.Items.Clear();
            foreach (var session in activeSessions)
            {
                var item = new ListViewItem(session.SessionId);
                item.SubItems.Add(session.IPAddress);
                item.SubItems.Add(session.UserAgent);
                item.SubItems.Add(session.ConnectTime.ToString("HH:mm:ss"));
                item.SubItems.Add(session.LastActivity.ToString("HH:mm:ss"));
                item.SubItems.Add(session.CurrentPage);
                item.SubItems.Add(session.Status);
                
                // Color coding based on status
                if (session.Status == "Suspicious")
                    item.ForeColor = Color.Orange;
                else if (session.Status == "Blocked")
                    item.ForeColor = Color.Red;
                else
                    item.ForeColor = Color.White;

                activeUsersListView.Items.Add(item);
            }
        }

        private void UpdateNetworkConnections()
        {
            connectionsListView.Items.Clear();
            
            try
            {
                var tcpConnections = IPGlobalProperties.GetIPGlobalProperties().GetActiveTcpConnections();
                
                foreach (var connection in tcpConnections.Take(50)) // Limit to 50 connections
                {
                    var item = new ListViewItem("TCP");
                    item.SubItems.Add(connection.LocalEndPoint.Address.ToString());
                    item.SubItems.Add(connection.LocalEndPoint.Port.ToString());
                    item.SubItems.Add(connection.RemoteEndPoint.Address.ToString());
                    item.SubItems.Add(connection.RemoteEndPoint.Port.ToString());
                    item.SubItems.Add(connection.State.ToString());
                    item.SubItems.Add("N/A");

                    connectionsListView.Items.Add(item);
                }
            }
            catch (Exception ex)
            {
                LogError($"Network connections update failed: {ex.Message}");
            }
        }

        private void UpdateCharts()
        {
            // Simple chart update using panel painting
            cpuChartPanel.Invalidate();
            memoryChartPanel.Invalidate();
            networkChartPanel.Invalidate();
        }

        private void LoadInitialData()
        {
            LoadSampleSessions();
            LoadSampleAlerts();
        }

        private void LoadSampleSessions()
        {
            activeSessions.AddRange(new[]
            {
                new UserSession { SessionId = "SES001", IPAddress = "192.168.1.100", UserAgent = "Chrome/91.0", ConnectTime = DateTime.Now.AddMinutes(-30), LastActivity = DateTime.Now.AddMinutes(-2), CurrentPage = "/dashboard", Status = "Active" },
                new UserSession { SessionId = "SES002", IPAddress = "10.0.0.25", UserAgent = "Firefox/89.0", ConnectTime = DateTime.Now.AddMinutes(-15), LastActivity = DateTime.Now.AddMinutes(-1), CurrentPage = "/api/status", Status = "Active" },
                new UserSession { SessionId = "SES003", IPAddress = "203.0.113.5", UserAgent = "Unknown", ConnectTime = DateTime.Now.AddMinutes(-60), LastActivity = DateTime.Now.AddMinutes(-45), CurrentPage = "/login", Status = "Suspicious" },
                new UserSession { SessionId = "SES004", IPAddress = "192.168.1.50", UserAgent = "Edge/91.0", ConnectTime = DateTime.Now.AddMinutes(-5), LastActivity = DateTime.Now, CurrentPage = "/services", Status = "Active" }
            });
        }

        private void LoadSampleAlerts()
        {
            var alerts = new[]
            {
                new { Time = DateTime.Now.AddMinutes(-10), Level = "WARNING", Type = "Rate Limit", IP = "203.0.113.5", Description = "Yüksek istek sayısı tespit edildi", Status = "Active" },
                new { Time = DateTime.Now.AddMinutes(-25), Level = "INFO", Type = "Login", IP = "192.168.1.100", Description = "Başarılı giriş", Status = "Resolved" },
                new { Time = DateTime.Now.AddMinutes(-45), Level = "ERROR", Type = "Failed Auth", IP = "198.51.100.10", Description = "Birden fazla başarısız giriş denemesi", Status = "Active" },
                new { Time = DateTime.Now.AddMinutes(-120), Level = "CRITICAL", Type = "Security", IP = "198.51.100.10", Description = "SQL Injection denemesi tespit edildi", Status = "Blocked" }
            };

            foreach (var alert in alerts)
            {
                var item = new ListViewItem(alert.Time.ToString("HH:mm:ss"));
                item.SubItems.Add(alert.Level);
                item.SubItems.Add(alert.Type);
                item.SubItems.Add(alert.IP);
                item.SubItems.Add(alert.Description);
                item.SubItems.Add(alert.Status);

                // Color coding
                switch (alert.Level)
                {
                    case "CRITICAL": item.ForeColor = Color.Red; break;
                    case "ERROR": item.ForeColor = Color.Orange; break;
                    case "WARNING": item.ForeColor = Color.Yellow; break;
                    default: item.ForeColor = Color.White; break;
                }

                alertsListView.Items.Add(item);
            }
        }

        private void BtnRefresh_Click(object sender, EventArgs e)
        {
            UpdateSystemMetrics();
            UpdateActiveUsers();
            UpdateNetworkConnections();
            MessageBox.Show("Veriler yenilendi!", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void BtnExportReport_Click(object sender, EventArgs e)
        {
            try
            {
                var report = new
                {
                    GeneratedAt = DateTime.Now,
                    SystemMetrics = systemMetrics.TakeLast(20),
                    ActiveSessions = activeSessions,
                    ActiveConnections = activeConnections.Take(20),
                    SystemInfo = new
                    {
                        CPUUsage = lblCpuUsage.Text,
                        MemoryUsage = lblMemoryUsage.Text,
                        DiskUsage = lblDiskUsage.Text,
                        ActiveUsers = lblActiveUsers.Text
                    }
                };

                string json = JsonConvert.SerializeObject(report, Formatting.Indented);
                string filename = $"system_report_{DateTime.Now:yyyyMMdd_HHmmss}.json";
                
                File.WriteAllText(filename, json);
                MessageBox.Show($"Rapor başarıyla kaydedildi: {filename}", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Rapor kaydetme hatası: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void BtnSettings_Click(object sender, EventArgs e)
        {
            MessageBox.Show("Ayarlar sayfası henüz geliştirme aşamasında.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void BtnKillSession_Click(object sender, EventArgs e)
        {
            if (activeUsersListView.SelectedItems.Count > 0)
            {
                var selectedSession = activeUsersListView.SelectedItems[0].Text;
                var result = MessageBox.Show($"'{selectedSession}' oturumunu sonlandırmak istediğinizden emin misiniz?", 
                    "Oturum Sonlandır", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
                
                if (result == DialogResult.Yes)
                {
                    var session = activeSessions.FirstOrDefault(s => s.SessionId == selectedSession);
                    if (session != null)
                    {
                        session.Status = "Terminated";
                        MessageBox.Show("Oturum başarıyla sonlandırıldı!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                        UpdateActiveUsers();
                    }
                }
            }
        }

        private void BtnBlockIP_Click(object sender, EventArgs e)
        {
            if (activeUsersListView.SelectedItems.Count > 0)
            {
                var selectedIP = activeUsersListView.SelectedItems[0].SubItems[1].Text;
                var result = MessageBox.Show($"'{selectedIP}' IP adresini engellemek istediğinizden emin misiniz?", 
                    "IP Engelle", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
                
                if (result == DialogResult.Yes)
                {
                    var session = activeSessions.FirstOrDefault(s => s.IPAddress == selectedIP);
                    if (session != null)
                    {
                        session.Status = "Blocked";
                        MessageBox.Show($"IP adresi {selectedIP} başarıyla engellendi!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                        UpdateActiveUsers();
                    }
                }
            }
        }

        private void LogError(string message)
        {
            try
            {
                File.AppendAllText("monitoring_errors.log", $"{DateTime.Now}: {message}\n");
            }
            catch { }
        }

        protected override void OnFormClosing(FormClosingEventArgs e)
        {
            monitoringTimer?.Stop();
            monitoringTimer?.Dispose();
            cpuCounter?.Dispose();
            ramCounter?.Dispose();
            base.OnFormClosing(e);
        }
    }

    // Data Models
    public class SystemMetric
    {
        public DateTime Timestamp { get; set; }
        public float CpuUsage { get; set; }
        public double MemoryUsage { get; set; }
        public double DiskUsage { get; set; }
        public int NetworkTraffic { get; set; }
    }

    public class ActiveConnection
    {
        public string Protocol { get; set; } = "";
        public string LocalAddress { get; set; } = "";
        public int LocalPort { get; set; }
        public string RemoteAddress { get; set; } = "";
        public int RemotePort { get; set; }
        public string State { get; set; } = "";
        public string ProcessName { get; set; } = "";
    }

    public class UserSession
    {
        public string SessionId { get; set; } = "";
        public string IPAddress { get; set; } = "";
        public string UserAgent { get; set; } = "";
        public DateTime ConnectTime { get; set; }
        public DateTime LastActivity { get; set; }
        public string CurrentPage { get; set; } = "";
        public string Status { get; set; } = "";
    }
}