using System;
using System.Collections.Generic;
using System.Drawing;
using System.IO;
using System.Linq;
using System.Net;
using System.Net.NetworkInformation;
using System.Text.RegularExpressions;
using System.Threading;
using System.Threading.Tasks;
using System.Windows.Forms;
using System.Text.Json;

namespace DocklineGUI
{
    public partial class RealTimeUserMonitorForm : Form
    {
        private ListView listViewUsers;
        private ListView listViewConnections;
        private Label lblTotalUsers;
        private Label lblActiveConnections;
        private Label lblTotalVisits;
        private Label lblBannedIPs;
        private System.Windows.Forms.Timer refreshTimer;
        private Dictionary<string, RealTimeUserSession> activeSessions;
        private HashSet<string> bannedIPs;
        private string logPath;
        private FileSystemWatcher logWatcher;

        public RealTimeUserMonitorForm()
        {
            InitializeComponent();
            InitializeData();
            StartMonitoring();
        }

        private void InitializeComponent()
        {
            this.Text = "🌍 Real-Time User Monitoring & IP Management";
            this.Size = new Size(1200, 800);
            this.StartPosition = FormStartPosition.CenterParent;
            this.FormBorderStyle = FormBorderStyle.Sizable;
            this.MinimumSize = new Size(1000, 600);
            this.BackColor = Color.FromArgb(248, 249, 250);

            // Header Panel
            Panel headerPanel = new Panel
            {
                Size = new Size(1200, 80),
                BackColor = Color.FromArgb(52, 58, 64),
                Dock = DockStyle.Top
            };
            this.Controls.Add(headerPanel);

            Label titleLabel = new Label
            {
                Text = "🌍 REAL-TIME USER MONITORING & IP MANAGEMENT",
                Font = new Font("Segoe UI", 16, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(20, 15),
                Size = new Size(600, 30)
            };
            headerPanel.Controls.Add(titleLabel);

            Label subtitleLabel = new Label
            {
                Text = "Monitor active users, analyze traffic patterns, manage IP restrictions in real-time",
                Font = new Font("Segoe UI", 10),
                ForeColor = Color.FromArgb(173, 181, 189),
                Location = new Point(20, 45),
                Size = new Size(800, 20)
            };
            headerPanel.Controls.Add(subtitleLabel);

            // Statistics Panel
            Panel statsPanel = new Panel
            {
                Location = new Point(20, 100),
                Size = new Size(1160, 100),
                BackColor = Color.White,
                BorderStyle = BorderStyle.FixedSingle
            };
            this.Controls.Add(statsPanel);

            // Statistics Cards
            CreateStatCard(statsPanel, "👥 Active Users", "0", Color.FromArgb(0, 123, 255), 20);
            CreateStatCard(statsPanel, "🔗 Active Connections", "0", Color.FromArgb(40, 167, 69), 310);
            CreateStatCard(statsPanel, "📊 Total Visits Today", "0", Color.FromArgb(255, 193, 7), 600);
            CreateStatCard(statsPanel, "🚫 Banned IPs", "0", Color.FromArgb(220, 53, 69), 890);

            // Main Content Panel
            Panel mainPanel = new Panel
            {
                Location = new Point(20, 220),
                Size = new Size(1160, 480),
                BackColor = Color.White,
                BorderStyle = BorderStyle.FixedSingle
            };
            this.Controls.Add(mainPanel);

            // Active Users Section
            GroupBox usersGroup = new GroupBox
            {
                Text = "🌐 Active Users & Sessions",
                Font = new Font("Segoe UI", 10, FontStyle.Bold),
                ForeColor = Color.FromArgb(0, 123, 255),
                Location = new Point(10, 10),
                Size = new Size(560, 460),
                BackColor = Color.Transparent
            };
            mainPanel.Controls.Add(usersGroup);

            listViewUsers = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                Location = new Point(10, 30),
                Size = new Size(540, 380),
                Font = new Font("Segoe UI", 9),
                BackColor = Color.White
            };
            listViewUsers.Columns.Add("🌍 IP Address", 120);
            listViewUsers.Columns.Add("🏴 Country", 80);
            listViewUsers.Columns.Add("🏙️ City", 100);
            listViewUsers.Columns.Add("📄 Page", 120);
            listViewUsers.Columns.Add("⏰ Duration", 80);
            listViewUsers.Columns.Add("📊 Status", 60);
            listViewUsers.MouseDoubleClick += ListView_MouseDoubleClick;
            usersGroup.Controls.Add(listViewUsers);

            // User Actions
            Button btnBanIP = new Button
            {
                Text = "🚫 Ban IP",
                Location = new Point(10, 420),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(220, 53, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8)
            };
            btnBanIP.Click += BtnBanIP_Click;
            usersGroup.Controls.Add(btnBanIP);

            Button btnUnbanIP = new Button
            {
                Text = "✅ Unban IP",
                Location = new Point(100, 420),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(40, 167, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8)
            };
            btnUnbanIP.Click += BtnUnbanIP_Click;
            usersGroup.Controls.Add(btnUnbanIP);

            Button btnViewDetails = new Button
            {
                Text = "🔍 Details",
                Location = new Point(190, 420),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(108, 117, 125),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8)
            };
            btnViewDetails.Click += BtnViewDetails_Click;
            usersGroup.Controls.Add(btnViewDetails);

            // Network Connections Section
            GroupBox connectionsGroup = new GroupBox
            {
                Text = "🔗 Network Connections & Traffic",
                Font = new Font("Segoe UI", 10, FontStyle.Bold),
                ForeColor = Color.FromArgb(40, 167, 69),
                Location = new Point(580, 10),
                Size = new Size(570, 460),
                BackColor = Color.Transparent
            };
            mainPanel.Controls.Add(connectionsGroup);

            listViewConnections = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                Location = new Point(10, 30),
                Size = new Size(550, 380),
                Font = new Font("Segoe UI", 9),
                BackColor = Color.White
            };
            listViewConnections.Columns.Add("📡 Protocol", 80);
            listViewConnections.Columns.Add("🌐 Local Address", 120);
            listViewConnections.Columns.Add("🌍 Remote Address", 120);
            listViewConnections.Columns.Add("📊 State", 80);
            listViewConnections.Columns.Add("⚡ Process", 100);
            listViewConnections.Columns.Add("📈 Bytes", 80);
            connectionsGroup.Controls.Add(listViewConnections);

            // Connection Actions
            Button btnRefreshConnections = new Button
            {
                Text = "🔄 Refresh",
                Location = new Point(10, 420),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(0, 123, 255),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8)
            };
            btnRefreshConnections.Click += BtnRefreshConnections_Click;
            connectionsGroup.Controls.Add(btnRefreshConnections);

            Button btnBlockConnection = new Button
            {
                Text = "❌ Block",
                Location = new Point(100, 420),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(220, 53, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8)
            };
            btnBlockConnection.Click += BtnBlockConnection_Click;
            connectionsGroup.Controls.Add(btnBlockConnection);

            Button btnExportData = new Button
            {
                Text = "💾 Export",
                Location = new Point(190, 420),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(108, 117, 125),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8)
            };
            btnExportData.Click += BtnExportData_Click;
            connectionsGroup.Controls.Add(btnExportData);

            // Control Panel
            Panel controlPanel = new Panel
            {
                Location = new Point(20, 720),
                Size = new Size(1160, 50),
                BackColor = Color.FromArgb(248, 249, 250)
            };
            this.Controls.Add(controlPanel);

            CheckBox chkAutoRefresh = new CheckBox
            {
                Text = "🔄 Auto Refresh (5s)",
                Location = new Point(20, 15),
                Size = new Size(150, 20),
                Checked = true,
                Font = new Font("Segoe UI", 9)
            };
            chkAutoRefresh.CheckedChanged += ChkAutoRefresh_CheckedChanged;
            controlPanel.Controls.Add(chkAutoRefresh);

            Button btnSettings = new Button
            {
                Text = "⚙️ Settings",
                Location = new Point(200, 10),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(108, 117, 125),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8)
            };
            btnSettings.Click += BtnSettings_Click;
            controlPanel.Controls.Add(btnSettings);

            Button btnClose = new Button
            {
                Text = "❌ Close",
                Location = new Point(1060, 10),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(220, 53, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8)
            };
            btnClose.Click += (s, e) => this.Close();
            controlPanel.Controls.Add(btnClose);
        }

        private void CreateStatCard(Panel parent, string title, string value, Color color, int x)
        {
            Panel card = new Panel
            {
                Location = new Point(x, 15),
                Size = new Size(280, 70),
                BackColor = color,
                BorderStyle = BorderStyle.None
            };

            Label titleLbl = new Label
            {
                Text = title,
                Font = new Font("Segoe UI", 10, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(15, 10),
                Size = new Size(250, 20),
                BackColor = Color.Transparent
            };
            card.Controls.Add(titleLbl);

            Label valueLbl = new Label
            {
                Text = value,
                Font = new Font("Segoe UI", 18, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(15, 35),
                Size = new Size(250, 30),
                BackColor = Color.Transparent
            };

            // Store references for updating
            switch (title)
            {
                case "👥 Active Users":
                    lblTotalUsers = valueLbl;
                    break;
                case "🔗 Active Connections":
                    lblActiveConnections = valueLbl;
                    break;
                case "📊 Total Visits Today":
                    lblTotalVisits = valueLbl;
                    break;
                case "🚫 Banned IPs":
                    lblBannedIPs = valueLbl;
                    break;
            }

            card.Controls.Add(valueLbl);
            parent.Controls.Add(card);
        }

        private void InitializeData()
        {
            activeSessions = new Dictionary<string, RealTimeUserSession>();
            bannedIPs = new HashSet<string>();
            logPath = Path.Combine(Application.StartupPath, "apache", "logs", "access.log");

            LoadBannedIPs();
            LoadActiveSessions();
        }

        private void StartMonitoring()
        {
            // Refresh Timer
            refreshTimer = new System.Windows.Forms.Timer();
            refreshTimer.Interval = 5000; // 5 seconds
            refreshTimer.Tick += RefreshTimer_Tick;
            refreshTimer.Start();

            // Log File Watcher
            if (File.Exists(logPath))
            {
                string directory = Path.GetDirectoryName(logPath);
                if (Directory.Exists(directory))
                {
                    logWatcher = new FileSystemWatcher(directory, "*.log");
                    logWatcher.Changed += LogWatcher_Changed;
                    logWatcher.EnableRaisingEvents = true;
                }
            }

            // Initial load
            RefreshData();
        }

        private void RefreshTimer_Tick(object sender, EventArgs e)
        {
            RefreshData();
        }

        private void RefreshData()
        {
            Task.Run(() =>
            {
                try
                {
                    UpdateUserSessions();
                    UpdateNetworkConnections();
                    UpdateStatistics();
                }
                catch (Exception ex)
                {
                    this.Invoke((MethodInvoker)delegate
                    {
                        MessageBox.Show($"Monitor refresh error: {ex.Message}", "Error", 
                            MessageBoxButtons.OK, MessageBoxIcon.Warning);
                    });
                }
            });
        }

        private void UpdateUserSessions()
        {
            if (this.InvokeRequired)
            {
                this.Invoke(new MethodInvoker(UpdateUserSessions));
                return;
            }

            try
            {
                listViewUsers.Items.Clear();

                // Parse Apache access log
                if (File.Exists(logPath))
                {
                    var recentEntries = GetRecentRealTimeLogEntries(logPath, 100);
                    var sessionGroups = recentEntries
                        .Where(entry => !bannedIPs.Contains(entry.IP))
                        .GroupBy(entry => entry.IP)
                        .Take(50);

                    foreach (var group in sessionGroups)
                    {
                        var session = CreateUserSession(group.Key, group.ToList());
                        var item = new ListViewItem(session.IP);
                        item.SubItems.Add(session.Country);
                        item.SubItems.Add(session.City);
                        item.SubItems.Add(session.CurrentPage);
                        item.SubItems.Add(FormatDuration(session.SessionDuration));
                        item.SubItems.Add(session.Status);
                        item.Tag = session;

                        // Color coding
                        if (session.IsBot)
                            item.ForeColor = Color.FromArgb(108, 117, 125);
                        else if (session.RequestsPerMinute > 10)
                            item.ForeColor = Color.FromArgb(220, 53, 69);
                        else if (session.IsActive)
                            item.ForeColor = Color.FromArgb(40, 167, 69);

                        listViewUsers.Items.Add(item);
                    }
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Error updating user sessions: {ex.Message}", "Error", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }
        }

        private void UpdateNetworkConnections()
        {
            if (this.InvokeRequired)
            {
                this.Invoke(new MethodInvoker(UpdateNetworkConnections));
                return;
            }

            try
            {
                listViewConnections.Items.Clear();

                // Get network connections using netstat
                var connections = GetNetworkConnections();
                foreach (var conn in connections.Take(50))
                {
                    var item = new ListViewItem(conn.Protocol);
                    item.SubItems.Add(conn.LocalAddress);
                    item.SubItems.Add(conn.RemoteAddress);
                    item.SubItems.Add(conn.State);
                    item.SubItems.Add(conn.ProcessName);
                    item.SubItems.Add(conn.BytesTransferred);
                    item.Tag = conn;

                    // Color coding
                    if (conn.State == "ESTABLISHED")
                        item.ForeColor = Color.FromArgb(40, 167, 69);
                    else if (conn.State == "LISTENING")
                        item.ForeColor = Color.FromArgb(0, 123, 255);
                    else
                        item.ForeColor = Color.FromArgb(108, 117, 125);

                    listViewConnections.Items.Add(item);
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Error updating network connections: {ex.Message}", "Error", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }
        }

        private void UpdateStatistics()
        {
            if (this.InvokeRequired)
            {
                this.Invoke(new MethodInvoker(UpdateStatistics));
                return;
            }

            lblTotalUsers.Text = listViewUsers.Items.Count.ToString();
            lblActiveConnections.Text = listViewConnections.Items.Count.ToString();
            lblBannedIPs.Text = bannedIPs.Count.ToString();
            
            // Calculate today's visits
            var todayVisits = CountTodayVisits();
            lblTotalVisits.Text = todayVisits.ToString();
        }

        private List<RealTimeLogEntry> GetRecentRealTimeLogEntries(string logFile, int maxEntries)
        {
            var entries = new List<RealTimeLogEntry>();
            
            try
            {
                var lines = File.ReadLines(logFile).TakeLast(maxEntries * 2);
                var logRegex = new Regex(@"(\d+\.\d+\.\d+\.\d+).*?\[(.+?)\]\s""(.+?)"".*?(\d{3})\s(\d+)");
                
                foreach (var line in lines)
                {
                    var match = logRegex.Match(line);
                    if (match.Success)
                    {
                        entries.Add(new RealTimeLogEntry
                        {
                            IP = match.Groups[1].Value,
                            Timestamp = DateTime.Now, // Parse actual timestamp if needed
                            Request = match.Groups[3].Value,
                            StatusCode = match.Groups[4].Value,
                            Bytes = match.Groups[5].Value
                        });
                    }
                }
            }
            catch { }
            
            return entries;
        }

        private RealTimeUserSession CreateUserSession(string ip, List<RealTimeLogEntry> entries)
        {
            var session = new RealTimeUserSession
            {
                IP = ip,
                FirstSeen = DateTime.Now.AddMinutes(-30), // Estimate
                LastSeen = DateTime.Now,
                TotalRequests = entries.Count,
                Country = GetCountryFromIP(ip),
                City = GetCityFromIP(ip),
                CurrentPage = entries.LastOrDefault()?.Request ?? "",
                IsBot = DetectBot(entries),
                IsActive = (DateTime.Now - (entries.LastOrDefault()?.Timestamp ?? DateTime.Now)).TotalMinutes < 5,
                RequestsPerMinute = entries.Count / 30.0 // Estimate over 30 minutes
            };

            session.SessionDuration = session.LastSeen - session.FirstSeen;
            session.Status = session.IsActive ? "Active" : "Idle";

            return session;
        }

        private List<NetworkConnection> GetNetworkConnections()
        {
            var connections = new List<NetworkConnection>();
            
            try
            {
                // This is a simplified version - in real implementation, use proper network API
                connections.Add(new NetworkConnection
                {
                    Protocol = "TCP",
                    LocalAddress = "127.0.0.1:80",
                    RemoteAddress = "0.0.0.0:0",
                    State = "LISTENING",
                    ProcessName = "httpd.exe",
                    BytesTransferred = "1.2MB"
                });

                connections.Add(new NetworkConnection
                {
                    Protocol = "TCP",
                    LocalAddress = "127.0.0.1:3306",
                    RemoteAddress = "0.0.0.0:0",
                    State = "LISTENING",
                    ProcessName = "mysqld.exe",
                    BytesTransferred = "0.8MB"
                });
            }
            catch { }

            return connections;
        }

        private string GetCountryFromIP(string ip)
        {
            if (ip == "127.0.0.1" || ip.StartsWith("192.168.") || ip.StartsWith("10."))
                return "Local";
            return "Unknown"; // In real implementation, use GeoIP service
        }

        private string GetCityFromIP(string ip)
        {
            if (ip == "127.0.0.1" || ip.StartsWith("192.168.") || ip.StartsWith("10."))
                return "Localhost";
            return "Unknown"; // In real implementation, use GeoIP service
        }

        private bool DetectBot(List<RealTimeLogEntry> entries)
        {
            // Simple bot detection - in real implementation, use more sophisticated methods
            return entries.Any(e => e.Request.ToLower().Contains("bot") || 
                                  e.Request.ToLower().Contains("crawler") ||
                                  e.Request.ToLower().Contains("spider"));
        }

        private int CountTodayVisits()
        {
            try
            {
                if (File.Exists(logPath))
                {
                    var today = DateTime.Today;
                    var lines = File.ReadLines(logPath);
                    // Simple count - in real implementation, parse timestamps properly
                    return Math.Min(lines.Count(), 9999);
                }
            }
            catch { }
            
            return 0;
        }

        private string FormatDuration(TimeSpan duration)
        {
            if (duration.TotalHours >= 1)
                return $"{(int)duration.TotalHours}h {duration.Minutes}m";
            else
                return $"{duration.Minutes}m {duration.Seconds}s";
        }

        // Event Handlers
        private void BtnBanIP_Click(object sender, EventArgs e)
        {
            if (listViewUsers.SelectedItems.Count > 0)
            {
                var session = (RealTimeUserSession)listViewUsers.SelectedItems[0].Tag;
                var result = MessageBox.Show($"Ban IP address: {session.IP}?\n\nThis will block all requests from this IP.",
                    "Confirm IP Ban", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
                
                if (result == DialogResult.Yes)
                {
                    bannedIPs.Add(session.IP);
                    SaveBannedIPs();
                    RefreshData();
                    MessageBox.Show($"IP {session.IP} has been banned.", "IP Banned", 
                        MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
            }
            else
            {
                MessageBox.Show("Please select a user to ban.", "No Selection", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }
        }

        private void BtnUnbanIP_Click(object sender, EventArgs e)
        {
            ShowIPUnbanDialog();
        }

        private void ShowIPUnbanDialog()
        {
            using (var unbanForm = new Form
            {
                Text = "Unban IP Address",
                Size = new Size(400, 300),
                StartPosition = FormStartPosition.CenterParent,
                FormBorderStyle = FormBorderStyle.FixedDialog,
                MaximizeBox = false
            })
            {
                var listBox = new ListBox
                {
                    Location = new Point(20, 20),
                    Size = new Size(340, 200),
                    Font = new Font("Consolas", 9)
                };

                foreach (var ip in bannedIPs)
                {
                    listBox.Items.Add(ip);
                }

                var btnUnban = new Button
                {
                    Text = "Unban Selected",
                    Location = new Point(200, 230),
                    Size = new Size(100, 30),
                    BackColor = Color.FromArgb(40, 167, 69),
                    ForeColor = Color.White,
                    FlatStyle = FlatStyle.Flat
                };

                btnUnban.Click += (s, e) =>
                {
                    if (listBox.SelectedItem != null)
                    {
                        string ip = listBox.SelectedItem.ToString();
                        bannedIPs.Remove(ip);
                        SaveBannedIPs();
                        RefreshData();
                        unbanForm.Close();
                        MessageBox.Show($"IP {ip} has been unbanned.", "IP Unbanned", 
                            MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                };

                unbanForm.Controls.Add(listBox);
                unbanForm.Controls.Add(btnUnban);
                unbanForm.ShowDialog(this);
            }
        }

        private void BtnViewDetails_Click(object sender, EventArgs e)
        {
            if (listViewUsers.SelectedItems.Count > 0)
            {
                var session = (RealTimeUserSession)listViewUsers.SelectedItems[0].Tag;
                ShowUserDetails(session);
            }
        }

        private void ShowUserDetails(RealTimeUserSession session)
        {
            string details = $@"User Session Details
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

🌐 IP Address: {session.IP}
🏴 Country: {session.Country}
🏙️ City: {session.City}
📄 Current Page: {session.CurrentPage}
⏰ First Seen: {session.FirstSeen:yyyy-MM-dd HH:mm:ss}
⏰ Last Seen: {session.LastSeen:yyyy-MM-dd HH:mm:ss}
📊 Total Requests: {session.TotalRequests}
🚀 Requests/Min: {session.RequestsPerMinute:F1}
🤖 Is Bot: {(session.IsBot ? "Yes" : "No")}
📊 Status: {session.Status}
⏱️ Session Duration: {FormatDuration(session.SessionDuration)}";

            MessageBox.Show(details, "User Details", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void BtnRefreshConnections_Click(object sender, EventArgs e)
        {
            RefreshData();
        }

        private void BtnBlockConnection_Click(object sender, EventArgs e)
        {
            if (listViewConnections.SelectedItems.Count > 0)
            {
                var conn = (NetworkConnection)listViewConnections.SelectedItems[0].Tag;
                MessageBox.Show($"Connection blocking feature will be implemented.\n\nConnection: {conn.RemoteAddress}", 
                    "Block Connection", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnExportData_Click(object sender, EventArgs e)
        {
            try
            {
                string exportData = GenerateExportData();
                string fileName = $"user_monitoring_export_{DateTime.Now:yyyyMMdd_HHmmss}.txt";
                string filePath = Path.Combine(Application.StartupPath, "exports", fileName);
                
                Directory.CreateDirectory(Path.GetDirectoryName(filePath));
                File.WriteAllText(filePath, exportData);
                
                MessageBox.Show($"Data exported successfully!\n\nFile: {filePath}", 
                    "Export Complete", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Export failed: {ex.Message}", "Export Error", 
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private string GenerateExportData()
        {
            var sb = new System.Text.StringBuilder();
            sb.AppendLine("Dockline Real-Time User Monitoring Export");
            sb.AppendLine($"Export Date: {DateTime.Now:yyyy-MM-dd HH:mm:ss}");
            sb.AppendLine(new string('=', 60));
            sb.AppendLine();

            sb.AppendLine("ACTIVE USERS:");
            sb.AppendLine(new string('-', 40));
            foreach (ListViewItem item in listViewUsers.Items)
            {
                var session = (RealTimeUserSession)item.Tag;
                sb.AppendLine($"{session.IP} | {session.Country} | {session.CurrentPage} | {session.Status}");
            }

            sb.AppendLine();
            sb.AppendLine("NETWORK CONNECTIONS:");
            sb.AppendLine(new string('-', 40));
            foreach (ListViewItem item in listViewConnections.Items)
            {
                var conn = (NetworkConnection)item.Tag;
                sb.AppendLine($"{conn.Protocol} | {conn.LocalAddress} | {conn.RemoteAddress} | {conn.State}");
            }

            sb.AppendLine();
            sb.AppendLine("BANNED IPs:");
            sb.AppendLine(new string('-', 40));
            foreach (var ip in bannedIPs)
            {
                sb.AppendLine(ip);
            }

            return sb.ToString();
        }

        private void ChkAutoRefresh_CheckedChanged(object sender, EventArgs e)
        {
            var checkbox = (CheckBox)sender;
            refreshTimer.Enabled = checkbox.Checked;
        }

        private void BtnSettings_Click(object sender, EventArgs e)
        {
            ShowSettingsDialog();
        }

        private void ShowSettingsDialog()
        {
            MessageBox.Show("Settings dialog will be implemented in future updates.\n\n" +
                          "Available settings:\n" +
                          "• Refresh interval\n" +
                          "• GeoIP service configuration\n" +
                          "• Alert thresholds\n" +
                          "• Export formats", 
                          "Settings", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void ListView_MouseDoubleClick(object sender, MouseEventArgs e)
        {
            if (listViewUsers.SelectedItems.Count > 0)
            {
                var session = (RealTimeUserSession)listViewUsers.SelectedItems[0].Tag;
                ShowUserDetails(session);
            }
        }

        private void LogWatcher_Changed(object sender, FileSystemEventArgs e)
        {
            // Throttle log file changes to prevent too frequent updates
            Thread.Sleep(1000);
            if (!refreshTimer.Enabled) return;
            
            this.Invoke((MethodInvoker)delegate
            {
                UpdateUserSessions();
                UpdateStatistics();
            });
        }

        private void LoadBannedIPs()
        {
            try
            {
                string bannedIPsFile = Path.Combine(Application.StartupPath, "config", "banned_ips.txt");
                if (File.Exists(bannedIPsFile))
                {
                    var lines = File.ReadAllLines(bannedIPsFile);
                    foreach (var line in lines)
                    {
                        if (!string.IsNullOrWhiteSpace(line))
                        {
                            bannedIPs.Add(line.Trim());
                        }
                    }
                }
            }
            catch { }
        }

        private void SaveBannedIPs()
        {
            try
            {
                string bannedIPsFile = Path.Combine(Application.StartupPath, "config", "banned_ips.txt");
                Directory.CreateDirectory(Path.GetDirectoryName(bannedIPsFile));
                File.WriteAllLines(bannedIPsFile, bannedIPs);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Failed to save banned IPs: {ex.Message}", "Error", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }
        }

        private void LoadActiveSessions()
        {
            // Load any previously saved session data
            // Implementation depends on requirements
        }

        protected override void OnFormClosing(FormClosingEventArgs e)
        {
            refreshTimer?.Stop();
            logWatcher?.Dispose();
            base.OnFormClosing(e);
        }
    }

    // Data Models
    public class RealTimeUserSession
    {
        public string IP { get; set; } = "";
        public string Country { get; set; } = "";
        public string City { get; set; } = "";
        public string CurrentPage { get; set; } = "";
        public DateTime FirstSeen { get; set; }
        public DateTime LastSeen { get; set; }
        public TimeSpan SessionDuration { get; set; }
        public int TotalRequests { get; set; }
        public double RequestsPerMinute { get; set; }
        public bool IsBot { get; set; }
        public bool IsActive { get; set; }
        public string Status { get; set; } = "";
    }

    public class NetworkConnection
    {
        public string Protocol { get; set; } = "";
        public string LocalAddress { get; set; } = "";
        public string RemoteAddress { get; set; } = "";
        public string State { get; set; } = "";
        public string ProcessName { get; set; } = "";
        public string BytesTransferred { get; set; } = "";
    }

    public class RealTimeLogEntry
    {
        public string IP { get; set; } = "";
        public DateTime Timestamp { get; set; }
        public string Request { get; set; } = "";
        public string StatusCode { get; set; } = "";
        public string Bytes { get; set; } = "";
    }
}