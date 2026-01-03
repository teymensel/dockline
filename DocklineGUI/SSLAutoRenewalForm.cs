using System;
using System.Collections.Generic;
using System.Drawing;
using System.Linq;
using System.Windows.Forms;
using System.Threading.Tasks;
using System.IO;
using System.Text.Json;
using System.Threading;
using Newtonsoft.Json;
using System.Security.Cryptography.X509Certificates;
using System.Net.Http;
using System.Diagnostics;

namespace DocklineGUI
{
    public partial class SSLAutoRenewalForm : Form
    {
        private System.Windows.Forms.Timer renewalCheckTimer;
        private List<SSLCertificate> certificates;
        private List<RenewalLog> renewalLogs;
        private List<DomainValidation> domainValidations;
        private Random random;

        // SSL Certificate Management Components
        private ListView certificatesListView;
        private ListView renewalLogsListView;
        private ListView domainValidationsListView;

        // Let's Encrypt Configuration
        private TextBox txtLetsEncryptEmail;
        private ComboBox cmbLetsEncryptServer;
        private CheckBox chkAutoRenewal;
        private NumericUpDown numRenewalDays;
        private CheckBox chkEmailNotifications;

        // Certificate Analytics
        private ProgressBar sslHealthScore;
        private Label lblHealthScore;
        private Label lblExpiringCerts;
        private Label lblTotalCerts;
        private Label lblRenewalSuccess;

        // Action Buttons
        private Button btnAddCertificate;
        private Button btnRenewCertificate;
        private Button btnImportCertificate;
        private Button btnExportCertificate;
        private Button btnTestRenewal;

        public SSLAutoRenewalForm()
        {
            InitializeComponent();
            InitializeData();
            StartRenewalChecker();
        }

        private void InitializeComponent()
        {
            this.Size = new Size(1400, 900);
            this.Text = "🔒 SSL Certificate Auto-Renewal Management System";
            this.BackColor = Color.FromArgb(25, 25, 25);
            this.ForeColor = Color.White;
            this.StartPosition = FormStartPosition.CenterScreen;
            this.ShowIcon = false;

            CreateSSLInterface();
        }

        private void CreateSSLInterface()
        {
            // Header Panel
            var headerPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 100,
                BackColor = Color.FromArgb(35, 35, 35),
                Padding = new Padding(20, 10, 20, 10)
            };

            var titleLabel = new Label
            {
                Text = "🔐 SSL Sertifika Otomatik Yenileme Merkezi",
                Font = new Font("Segoe UI", 18F, FontStyle.Bold),
                ForeColor = Color.Cyan,
                Location = new Point(20, 15),
                Size = new Size(500, 30)
            };

            var statusLabel = new Label
            {
                Text = $"🤖 Let's Encrypt Aktif • Otomatik Yenileme: AÇIK • Son Kontrol: {DateTime.Now:HH:mm:ss}",
                Font = new Font("Segoe UI", 12F, FontStyle.Regular),
                ForeColor = Color.Lime,
                Location = new Point(20, 50),
                Size = new Size(600, 20)
            };

            // Global SSL Settings
            chkAutoRenewal = new CheckBox
            {
                Text = "Otomatik Yenileme Etkin",
                ForeColor = Color.Lime,
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                Checked = true,
                Location = new Point(1000, 20),
                Size = new Size(180, 25)
            };

            var btnEmergencyRenewal = CreateButton("🚨 Acil Yenileme", 1200, 20, 120, 30, Color.FromArgb(255, 140, 0));
            btnEmergencyRenewal.Click += BtnEmergencyRenewal_Click;

            chkEmailNotifications = new CheckBox
            {
                Text = "Email Bildirimleri",
                ForeColor = Color.White,
                Checked = true,
                Location = new Point(1000, 50),
                Size = new Size(140, 25)
            };

            headerPanel.Controls.AddRange(new Control[] { titleLabel, statusLabel, chkAutoRenewal, btnEmergencyRenewal, chkEmailNotifications });

            // SSL Health Statistics Panel
            var statsPanel = new Panel
            {
                Location = new Point(20, 120),
                Size = new Size(1350, 80),
                BackColor = Color.FromArgb(30, 30, 30),
                BorderStyle = BorderStyle.FixedSingle
            };

            CreateSSLStatsBoxes(statsPanel);

            // Main Content Area
            var mainSplitter = new SplitContainer
            {
                Dock = DockStyle.Fill,
                SplitterDistance = 800,
                BackColor = Color.FromArgb(40, 40, 40),
                Location = new Point(0, 220),
                Size = new Size(1400, 660)
            };

            // Left Panel - Certificate Management
            var leftPanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(10) };
            CreateCertificateManagementPanel(leftPanel);

            // Right Panel - Let's Encrypt & Logs
            var rightPanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(10) };
            CreateLetsEncryptPanel(rightPanel);

            mainSplitter.Panel1.Controls.Add(leftPanel);
            mainSplitter.Panel2.Controls.Add(rightPanel);

            this.Controls.AddRange(new Control[] { headerPanel, statsPanel, mainSplitter });
        }

        private void CreateSSLStatsBoxes(Panel parent)
        {
            var statBoxes = new (string title, string value, Color color)[]
            {
                ("🔒 Toplam Sertifika", "23", Color.Cyan),
                ("⚠️ Süresi Dolacak", "4", Color.Orange),
                ("✅ Yenileme Başarı", "98.7%", Color.Lime),
                ("🔄 Bu Ay Yenilenen", "12", Color.Yellow),
                ("🛡️ SSL Sağlık Skoru", "94%", Color.LightBlue),
                ("📅 Sonraki Yenileme", "2 gün", Color.LightGreen)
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

                // Store references for dynamic updates
                switch (i)
                {
                    case 0: lblTotalCerts = valueLabel; break;
                    case 1: lblExpiringCerts = valueLabel; break;
                    case 2: lblRenewalSuccess = valueLabel; break;
                    case 4: 
                        sslHealthScore = new ProgressBar { 
                            Value = 94, 
                            ForeColor = Color.LightBlue,
                            Location = new Point(10, 40),
                            Size = new Size(190, 15)
                        };
                        lblHealthScore = valueLabel;
                        statBox.Controls.Add(sslHealthScore);
                        break;
                }
            }
        }

        private void CreateCertificateManagementPanel(Panel parent)
        {
            // Certificate List
            var certGroup = new GroupBox
            {
                Text = "🔐 SSL Sertifika Listesi",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                Location = new Point(10, 10),
                Size = new Size(770, 400)
            };

            certificatesListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(15, 30),
                Size = new Size(740, 320),
                Font = new Font("Consolas", 8F)
            };

            certificatesListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Domain", Width = 150 },
                new ColumnHeader { Text = "Sağlayıcı", Width = 80 },
                new ColumnHeader { Text = "Başlangıç", Width = 80 },
                new ColumnHeader { Text = "Bitiş", Width = 80 },
                new ColumnHeader { Text = "Kalan Gün", Width = 70 },
                new ColumnHeader { Text = "Durum", Width = 80 },
                new ColumnHeader { Text = "Oto-Yenileme", Width = 80 },
                new ColumnHeader { Text = "Son Yenileme", Width = 90 }
            });

            var certButtonsPanel = new Panel
            {
                Location = new Point(15, 355),
                Size = new Size(740, 35)
            };

            btnAddCertificate = CreateButton("➕ Yeni SSL", 0, 5, 90, 25, Color.FromArgb(16, 124, 16));
            btnRenewCertificate = CreateButton("🔄 Yenile", 100, 5, 80, 25, Color.FromArgb(255, 140, 0));
            btnImportCertificate = CreateButton("📥 İçe Aktar", 190, 5, 90, 25, Color.FromArgb(0, 120, 215));
            btnExportCertificate = CreateButton("📤 Dışa Aktar", 290, 5, 90, 25, Color.FromArgb(138, 43, 226));
            btnTestRenewal = CreateButton("🧪 Test Yenileme", 390, 5, 100, 25, Color.FromArgb(196, 43, 28));
            var btnCertDetails = CreateButton("🔍 Detaylar", 500, 5, 80, 25, Color.FromArgb(85, 85, 85));

            btnAddCertificate.Click += BtnAddCertificate_Click;
            btnRenewCertificate.Click += BtnRenewCertificate_Click;
            btnImportCertificate.Click += BtnImportCertificate_Click;
            btnExportCertificate.Click += BtnExportCertificate_Click;
            btnTestRenewal.Click += BtnTestRenewal_Click;

            certButtonsPanel.Controls.AddRange(new Control[] {
                btnAddCertificate, btnRenewCertificate, btnImportCertificate, 
                btnExportCertificate, btnTestRenewal, btnCertDetails
            });

            certGroup.Controls.AddRange(new Control[] { certificatesListView, certButtonsPanel });

            // Domain Validation Status
            var validationGroup = new GroupBox
            {
                Text = "✅ Domain Doğrulama Durumu",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                Location = new Point(10, 420),
                Size = new Size(770, 200)
            };

            domainValidationsListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(15, 30),
                Size = new Size(740, 130),
                Font = new Font("Consolas", 8F)
            };

            domainValidationsListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Domain", Width = 150 },
                new ColumnHeader { Text = "Doğrulama Türü", Width = 100 },
                new ColumnHeader { Text = "Durum", Width = 80 },
                new ColumnHeader { Text = "Son Kontrol", Width = 120 },
                new ColumnHeader { Text = "Challenge", Width = 100 },
                new ColumnHeader { Text = "Token", Width = 120 },
                new ColumnHeader { Text = "Hata", Width = 90 }
            });

            var validationButtonPanel = new Panel
            {
                Location = new Point(15, 165),
                Size = new Size(740, 30)
            };

            var btnValidateDomain = CreateButton("✅ Domain Doğrula", 0, 0, 120, 25, Color.FromArgb(16, 124, 16));
            var btnRevalidate = CreateButton("🔄 Yeniden Doğrula", 130, 0, 110, 25, Color.FromArgb(255, 140, 0));
            var btnClearValidation = CreateButton("🗑️ Temizle", 250, 0, 80, 25, Color.FromArgb(196, 43, 28));

            validationButtonPanel.Controls.AddRange(new Control[] { btnValidateDomain, btnRevalidate, btnClearValidation });

            validationGroup.Controls.AddRange(new Control[] { domainValidationsListView, validationButtonPanel });

            parent.Controls.AddRange(new Control[] { certGroup, validationGroup });
        }

        private void CreateLetsEncryptPanel(Panel parent)
        {
            // Let's Encrypt Configuration
            var leConfigGroup = new GroupBox
            {
                Text = "🤖 Let's Encrypt Yapılandırması",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                Location = new Point(10, 10),
                Size = new Size(550, 220)
            };

            // Email Configuration
            var emailLabel = new Label
            {
                Text = "📧 Email Adresi:",
                ForeColor = Color.White,
                Location = new Point(15, 35),
                Size = new Size(100, 20)
            };

            txtLetsEncryptEmail = new TextBox
            {
                PlaceholderText = "admin@domain.com",
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(120, 33),
                Size = new Size(200, 25),
                Text = "admin@example.com"
            };

            // Server Environment
            var serverLabel = new Label
            {
                Text = "🌐 Sunucu:",
                ForeColor = Color.White,
                Location = new Point(15, 70),
                Size = new Size(100, 20)
            };

            cmbLetsEncryptServer = new ComboBox
            {
                DropDownStyle = ComboBoxStyle.DropDownList,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(120, 68),
                Size = new Size(200, 25)
            };

            cmbLetsEncryptServer.Items.AddRange(new string[] {
                "Production (Let's Encrypt)",
                "Staging (Test Environment)",
                "ZeroSSL Production",
                "BuyPass Production"
            });
            cmbLetsEncryptServer.SelectedIndex = 0;

            // Renewal Settings
            var renewalLabel = new Label
            {
                Text = "📅 Yenileme Süresi:",
                ForeColor = Color.White,
                Location = new Point(15, 105),
                Size = new Size(100, 20)
            };

            numRenewalDays = new NumericUpDown
            {
                Minimum = 1,
                Maximum = 89,
                Value = 30,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(120, 103),
                Size = new Size(60, 25)
            };

            var daysLabel = new Label
            {
                Text = "gün önce",
                ForeColor = Color.White,
                Location = new Point(190, 105),
                Size = new Size(60, 20)
            };

            // Advanced Options
            var chkWildcardSupport = new CheckBox
            {
                Text = "Wildcard SSL Desteği (*.domain.com)",
                ForeColor = Color.White,
                Checked = true,
                Location = new Point(15, 140),
                Size = new Size(250, 25)
            };

            var chkECCSupport = new CheckBox
            {
                Text = "ECC (Elliptic Curve) Sertifika",
                ForeColor = Color.White,
                Location = new Point(270, 140),
                Size = new Size(200, 25)
            };

            var btnTestConnection = CreateButton("🧪 Bağlantı Test", 15, 175, 120, 30, Color.FromArgb(0, 120, 215));
            var btnSaveConfig = CreateButton("💾 Ayarları Kaydet", 145, 175, 120, 30, Color.FromArgb(16, 124, 16));

            leConfigGroup.Controls.AddRange(new Control[] {
                emailLabel, txtLetsEncryptEmail, serverLabel, cmbLetsEncryptServer,
                renewalLabel, numRenewalDays, daysLabel, chkWildcardSupport, chkECCSupport,
                btnTestConnection, btnSaveConfig
            });

            // Renewal Logs
            var logsGroup = new GroupBox
            {
                Text = "📋 Yenileme Logları",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                Location = new Point(10, 240),
                Size = new Size(550, 380)
            };

            renewalLogsListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(15, 30),
                Size = new Size(520, 310),
                Font = new Font("Consolas", 8F)
            };

            renewalLogsListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Tarih", Width = 90 },
                new ColumnHeader { Text = "Domain", Width = 120 },
                new ColumnHeader { Text = "İşlem", Width = 80 },
                new ColumnHeader { Text = "Durum", Width = 70 },
                new ColumnHeader { Text = "Süre", Width = 60 },
                new ColumnHeader { Text = "Hata Mesajı", Width = 100 }
            });

            var logsButtonPanel = new Panel
            {
                Location = new Point(15, 345),
                Size = new Size(520, 30)
            };

            var btnClearLogs = CreateButton("🗑️ Logları Temizle", 0, 0, 110, 25, Color.FromArgb(196, 43, 28));
            var btnExportLogs = CreateButton("📤 Log Export", 120, 0, 90, 25, Color.FromArgb(0, 120, 215));
            var btnViewFullLog = CreateButton("📖 Tam Log", 220, 0, 80, 25, Color.FromArgb(138, 43, 226));
            var btnFilterLogs = CreateButton("🔍 Filtrele", 310, 0, 80, 25, Color.FromArgb(255, 140, 0));

            logsButtonPanel.Controls.AddRange(new Control[] { btnClearLogs, btnExportLogs, btnViewFullLog, btnFilterLogs });

            logsGroup.Controls.AddRange(new Control[] { renewalLogsListView, logsButtonPanel });

            parent.Controls.AddRange(new Control[] { leConfigGroup, logsGroup });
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
            certificates = new List<SSLCertificate>();
            renewalLogs = new List<RenewalLog>();
            domainValidations = new List<DomainValidation>();

            LoadSampleData();
        }

        private void LoadSampleData()
        {
            // Sample SSL certificates
            certificates.Clear();
            var sampleCerts = new[]
            {
                new SSLCertificate { 
                    Domain = "example.com", 
                    Provider = "Let's Encrypt", 
                    IssueDate = DateTime.Now.AddDays(-60), 
                    ExpiryDate = DateTime.Now.AddDays(30), 
                    Status = "Aktif", 
                    AutoRenewal = true,
                    LastRenewal = DateTime.Now.AddDays(-60)
                },
                new SSLCertificate { 
                    Domain = "*.subdomain.com", 
                    Provider = "Let's Encrypt", 
                    IssueDate = DateTime.Now.AddDays(-45), 
                    ExpiryDate = DateTime.Now.AddDays(45), 
                    Status = "Aktif", 
                    AutoRenewal = true,
                    LastRenewal = DateTime.Now.AddDays(-45)
                },
                new SSLCertificate { 
                    Domain = "test.com", 
                    Provider = "ZeroSSL", 
                    IssueDate = DateTime.Now.AddDays(-80), 
                    ExpiryDate = DateTime.Now.AddDays(10), 
                    Status = "Süresi Dolacak", 
                    AutoRenewal = true,
                    LastRenewal = DateTime.Now.AddDays(-80)
                },
                new SSLCertificate { 
                    Domain = "old-site.com", 
                    Provider = "Let's Encrypt", 
                    IssueDate = DateTime.Now.AddDays(-85), 
                    ExpiryDate = DateTime.Now.AddDays(5), 
                    Status = "ACİL Yenileme", 
                    AutoRenewal = false,
                    LastRenewal = DateTime.Now.AddDays(-85)
                }
            };

            certificates.AddRange(sampleCerts);

            // Sample renewal logs
            renewalLogs.Clear();
            var sampleLogs = new[]
            {
                new RenewalLog { 
                    Date = DateTime.Now.AddHours(-2), 
                    Domain = "example.com", 
                    Operation = "Yenileme", 
                    Status = "Başarılı", 
                    Duration = 45, 
                    ErrorMessage = "" 
                },
                new RenewalLog { 
                    Date = DateTime.Now.AddHours(-6), 
                    Domain = "test.com", 
                    Operation = "Doğrulama", 
                    Status = "Başarısız", 
                    Duration = 12, 
                    ErrorMessage = "DNS challenge failed" 
                },
                new RenewalLog { 
                    Date = DateTime.Now.AddHours(-12), 
                    Domain = "*.subdomain.com", 
                    Operation = "Wildcard", 
                    Status = "Başarılı", 
                    Duration = 78, 
                    ErrorMessage = "" 
                }
            };

            renewalLogs.AddRange(sampleLogs);

            // Sample domain validations
            domainValidations.Clear();
            var sampleValidations = new[]
            {
                new DomainValidation { 
                    Domain = "example.com", 
                    ValidationType = "HTTP-01", 
                    Status = "Geçerli", 
                    LastCheck = DateTime.Now.AddMinutes(-15), 
                    Challenge = "/.well-known/acme-challenge/", 
                    Token = "abc123def456", 
                    Error = "" 
                },
                new DomainValidation { 
                    Domain = "*.subdomain.com", 
                    ValidationType = "DNS-01", 
                    Status = "Beklemede", 
                    LastCheck = DateTime.Now.AddMinutes(-5), 
                    Challenge = "_acme-challenge TXT", 
                    Token = "xyz789uvw012", 
                    Error = "DNS propagation" 
                }
            };

            domainValidations.AddRange(sampleValidations);

            UpdateDisplays();
        }

        private void UpdateDisplays()
        {
            // Update certificates list
            certificatesListView.Items.Clear();
            foreach (var cert in certificates.OrderBy(c => c.ExpiryDate))
            {
                var item = new ListViewItem(cert.Domain);
                item.SubItems.Add(cert.Provider);
                item.SubItems.Add(cert.IssueDate.ToString("dd.MM.yyyy"));
                item.SubItems.Add(cert.ExpiryDate.ToString("dd.MM.yyyy"));
                item.SubItems.Add(((int)(cert.ExpiryDate - DateTime.Now).TotalDays).ToString());
                item.SubItems.Add(cert.Status);
                item.SubItems.Add(cert.AutoRenewal ? "✅" : "❌");
                item.SubItems.Add(cert.LastRenewal?.ToString("dd.MM.yyyy") ?? "Hiç");

                // Color code based on status
                switch (cert.Status)
                {
                    case "ACİL Yenileme":
                        item.BackColor = Color.FromArgb(120, 0, 0);
                        break;
                    case "Süresi Dolacak":
                        item.BackColor = Color.FromArgb(120, 60, 0);
                        break;
                    case "Aktif":
                        item.BackColor = Color.FromArgb(0, 80, 0);
                        break;
                }

                certificatesListView.Items.Add(item);
            }

            // Update renewal logs
            renewalLogsListView.Items.Clear();
            foreach (var log in renewalLogs.OrderByDescending(l => l.Date).Take(20))
            {
                var item = new ListViewItem(log.Date.ToString("dd.MM HH:mm"));
                item.SubItems.Add(log.Domain);
                item.SubItems.Add(log.Operation);
                item.SubItems.Add(log.Status);
                item.SubItems.Add($"{log.Duration}s");
                item.SubItems.Add(log.ErrorMessage);

                if (log.Status == "Başarısız")
                    item.ForeColor = Color.Red;
                else if (log.Status == "Başarılı")
                    item.ForeColor = Color.Lime;

                renewalLogsListView.Items.Add(item);
            }

            // Update domain validations
            domainValidationsListView.Items.Clear();
            foreach (var validation in domainValidations)
            {
                var item = new ListViewItem(validation.Domain);
                item.SubItems.Add(validation.ValidationType);
                item.SubItems.Add(validation.Status);
                item.SubItems.Add(validation.LastCheck.ToString("dd.MM HH:mm"));
                item.SubItems.Add(validation.Challenge);
                item.SubItems.Add(validation.Token);
                item.SubItems.Add(validation.Error);

                switch (validation.Status)
                {
                    case "Geçerli":
                        item.ForeColor = Color.Lime;
                        break;
                    case "Beklemede":
                        item.ForeColor = Color.Yellow;
                        break;
                    case "Başarısız":
                        item.ForeColor = Color.Red;
                        break;
                }

                domainValidationsListView.Items.Add(item);
            }

            // Update statistics
            UpdateStatistics();
        }

        private void UpdateStatistics()
        {
            if (lblTotalCerts != null)
                lblTotalCerts.Text = certificates.Count.ToString();

            if (lblExpiringCerts != null)
            {
                var expiring = certificates.Count(c => (c.ExpiryDate - DateTime.Now).TotalDays <= 30);
                lblExpiringCerts.Text = expiring.ToString();
            }

            if (lblRenewalSuccess != null)
            {
                var successRate = renewalLogs.Count > 0 ? 
                    (double)renewalLogs.Count(l => l.Status == "Başarılı") / renewalLogs.Count * 100 : 0;
                lblRenewalSuccess.Text = $"{successRate:F1}%";
            }

            if (sslHealthScore != null && lblHealthScore != null)
            {
                var healthScore = CalculateSSLHealthScore();
                sslHealthScore.Value = (int)healthScore;
                lblHealthScore.Text = $"{healthScore:F0}%";
            }
        }

        private double CalculateSSLHealthScore()
        {
            if (certificates.Count == 0) return 0;

            double score = 100;
            
            // Deduct points for certificates expiring soon
            var expiringSoon = certificates.Count(c => (c.ExpiryDate - DateTime.Now).TotalDays <= 7);
            score -= expiringSoon * 15;

            var expiringThisMonth = certificates.Count(c => (c.ExpiryDate - DateTime.Now).TotalDays <= 30);
            score -= expiringThisMonth * 5;

            // Deduct points for disabled auto-renewal
            var noAutoRenewal = certificates.Count(c => !c.AutoRenewal);
            score -= noAutoRenewal * 10;

            // Deduct points for recent failures
            var recentFailures = renewalLogs.Count(l => l.Date >= DateTime.Now.AddDays(-7) && l.Status == "Başarısız");
            score -= recentFailures * 8;

            return Math.Max(0, Math.Min(100, score));
        }

        private void StartRenewalChecker()
        {
            renewalCheckTimer = new System.Windows.Forms.Timer
            {
                Interval = 3600000 // 1 hour
            };
            renewalCheckTimer.Tick += RenewalCheckTimer_Tick;
            renewalCheckTimer.Start();
        }

        private void RenewalCheckTimer_Tick(object sender, EventArgs e)
        {
            // Check for certificates that need renewal
            foreach (var cert in certificates)
            {
                if (cert.AutoRenewal && (cert.ExpiryDate - DateTime.Now).TotalDays <= (double)numRenewalDays.Value)
                {
                    // Simulate auto-renewal process
                    SimulateRenewalProcess(cert);
                }
            }
        }

        private void SimulateRenewalProcess(SSLCertificate cert)
        {
            var success = random.Next(10) < 9; // 90% success rate

            var log = new RenewalLog
            {
                Date = DateTime.Now,
                Domain = cert.Domain,
                Operation = "Oto-Yenileme",
                Status = success ? "Başarılı" : "Başarısız",
                Duration = random.Next(30, 120),
                ErrorMessage = success ? "" : "Connection timeout"
            };

            renewalLogs.Insert(0, log);

            if (success)
            {
                cert.IssueDate = DateTime.Now;
                cert.ExpiryDate = DateTime.Now.AddDays(90);
                cert.LastRenewal = DateTime.Now;
                cert.Status = "Aktif";
            }
            else
            {
                cert.Status = "Yenileme Hatası";
            }

            // Keep only last 100 logs
            if (renewalLogs.Count > 100)
                renewalLogs.RemoveRange(100, renewalLogs.Count - 100);

            UpdateDisplays();
        }

        private void BtnAddCertificate_Click(object sender, EventArgs e)
        {
            var dialog = new SSLCertificateDialog();
            if (dialog.ShowDialog() == DialogResult.OK)
            {
                var newCert = new SSLCertificate
                {
                    Domain = dialog.Domain,
                    Provider = dialog.Provider,
                    IssueDate = DateTime.Now,
                    ExpiryDate = DateTime.Now.AddDays(90),
                    Status = "Yeni",
                    AutoRenewal = true,
                    LastRenewal = null
                };

                certificates.Add(newCert);
                UpdateDisplays();

                MessageBox.Show($"SSL sertifikası {newCert.Domain} için başarıyla eklendi.", 
                               "SSL Eklendi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnRenewCertificate_Click(object sender, EventArgs e)
        {
            if (certificatesListView.SelectedItems.Count > 0)
            {
                var selectedDomain = certificatesListView.SelectedItems[0].Text;
                var cert = certificates.FirstOrDefault(c => c.Domain == selectedDomain);
                
                if (cert != null)
                {
                    SimulateRenewalProcess(cert);
                    MessageBox.Show($"{cert.Domain} sertifikası yenileme işlemi başlatıldı.", 
                                   "Yenileme Başlatıldı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
            }
        }

        private void BtnImportCertificate_Click(object sender, EventArgs e)
        {
            var openDialog = new OpenFileDialog
            {
                Title = "SSL Sertifikası Seç",
                Filter = "Certificate files (*.crt;*.pem;*.cer)|*.crt;*.pem;*.cer|All files (*.*)|*.*"
            };

            if (openDialog.ShowDialog() == DialogResult.OK)
            {
                MessageBox.Show($"Sertifika dosyası seçildi: {openDialog.FileName}\n\nİçe aktarma işlemi geliştirilme aşamasında...", 
                               "Sertifika İçe Aktar", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnExportCertificate_Click(object sender, EventArgs e)
        {
            if (certificatesListView.SelectedItems.Count > 0)
            {
                var selectedDomain = certificatesListView.SelectedItems[0].Text;
                
                var saveDialog = new SaveFileDialog
                {
                    Title = "Sertifikayı Kaydet",
                    FileName = $"{selectedDomain}.crt",
                    Filter = "Certificate files (*.crt)|*.crt|PEM files (*.pem)|*.pem|All files (*.*)|*.*"
                };

                if (saveDialog.ShowDialog() == DialogResult.OK)
                {
                    MessageBox.Show($"Sertifika dışa aktarıldı: {saveDialog.FileName}", 
                                   "Dışa Aktarım Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
            }
        }

        private void BtnTestRenewal_Click(object sender, EventArgs e)
        {
            if (certificatesListView.SelectedItems.Count > 0)
            {
                var selectedDomain = certificatesListView.SelectedItems[0].Text;
                
                MessageBox.Show($"Test yenileme işlemi başlatılıyor: {selectedDomain}\n\n" +
                               "• Domain doğrulama kontrolü\n" +
                               "• Let's Encrypt bağlantı testi\n" +
                               "• Challenge response testi\n\n" +
                               "Bu işlem birkaç dakika sürebilir...", 
                               "Test Yenileme", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnEmergencyRenewal_Click(object sender, EventArgs e)
        {
            var result = MessageBox.Show("TÜM sertifikaları acil olarak yenilemek istediğinizden emin misiniz?\n\n" +
                                        "Bu işlem uzun sürebilir ve rate limit'e takılma riski vardır!", 
                                        "Acil Toplu Yenileme", 
                                        MessageBoxButtons.YesNo, MessageBoxIcon.Warning);
            
            if (result == DialogResult.Yes)
            {
                foreach (var cert in certificates.Where(c => c.AutoRenewal))
                {
                    SimulateRenewalProcess(cert);
                }
                
                MessageBox.Show("Acil toplu yenileme işlemi başlatıldı. Logları kontrol edin.", 
                               "Toplu Yenileme Başlatıldı", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        protected override void OnFormClosed(FormClosedEventArgs e)
        {
            renewalCheckTimer?.Stop();
            renewalCheckTimer?.Dispose();
            base.OnFormClosed(e);
        }
    }

    // Data Models
    public class SSLCertificate
    {
        public string Domain { get; set; }
        public string Provider { get; set; }
        public DateTime IssueDate { get; set; }
        public DateTime ExpiryDate { get; set; }
        public string Status { get; set; }
        public bool AutoRenewal { get; set; }
        public DateTime? LastRenewal { get; set; }
    }

    public class RenewalLog
    {
        public DateTime Date { get; set; }
        public string Domain { get; set; }
        public string Operation { get; set; }
        public string Status { get; set; }
        public int Duration { get; set; }
        public string ErrorMessage { get; set; }
    }

    public class DomainValidation
    {
        public string Domain { get; set; }
        public string ValidationType { get; set; }
        public string Status { get; set; }
        public DateTime LastCheck { get; set; }
        public string Challenge { get; set; }
        public string Token { get; set; }
        public string Error { get; set; }
    }

    // Dialog for adding new SSL certificate
    public partial class SSLCertificateDialog : Form
    {
        public string Domain { get; private set; }
        public string Provider { get; private set; }

        private TextBox txtDomain;
        private ComboBox cmbProvider;

        public SSLCertificateDialog()
        {
            InitializeDialog();
        }

        private void InitializeDialog()
        {
            this.Size = new Size(400, 200);
            this.Text = "Yeni SSL Sertifikası";
            this.BackColor = Color.FromArgb(30, 30, 30);
            this.ForeColor = Color.White;
            this.StartPosition = FormStartPosition.CenterParent;
            this.FormBorderStyle = FormBorderStyle.FixedDialog;
            this.MaximizeBox = false;
            this.MinimizeBox = false;

            var lblDomain = new Label
            {
                Text = "Domain Adı:",
                ForeColor = Color.White,
                Location = new Point(20, 30),
                Size = new Size(80, 20)
            };

            txtDomain = new TextBox
            {
                PlaceholderText = "example.com veya *.example.com",
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(110, 28),
                Size = new Size(250, 25)
            };

            var lblProvider = new Label
            {
                Text = "Sağlayıcı:",
                ForeColor = Color.White,
                Location = new Point(20, 70),
                Size = new Size(80, 20)
            };

            cmbProvider = new ComboBox
            {
                DropDownStyle = ComboBoxStyle.DropDownList,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(110, 68),
                Size = new Size(150, 25)
            };

            cmbProvider.Items.AddRange(new string[] {
                "Let's Encrypt",
                "ZeroSSL", 
                "BuyPass",
                "Manual Import"
            });
            cmbProvider.SelectedIndex = 0;

            var btnOK = new Button
            {
                Text = "SSL Oluştur",
                BackColor = Color.FromArgb(16, 124, 16),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Location = new Point(200, 120),
                Size = new Size(80, 30),
                DialogResult = DialogResult.OK
            };

            var btnCancel = new Button
            {
                Text = "İptal",
                BackColor = Color.FromArgb(85, 85, 85),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Location = new Point(290, 120),
                Size = new Size(80, 30),
                DialogResult = DialogResult.Cancel
            };

            btnOK.Click += (s, e) => {
                if (!string.IsNullOrWhiteSpace(txtDomain.Text))
                {
                    Domain = txtDomain.Text.Trim();
                    Provider = cmbProvider.SelectedItem?.ToString() ?? "Let's Encrypt";
                }
            };

            this.Controls.AddRange(new Control[] { lblDomain, txtDomain, lblProvider, cmbProvider, btnOK, btnCancel });
            this.AcceptButton = btnOK;
            this.CancelButton = btnCancel;
        }
    }
}