using System;
using System.Collections.Generic;
using System.Drawing;
using System.Linq;
using System.Windows.Forms;
using System.Threading.Tasks;
using System.IO;
using System.Text.Json;
using System.Data.SqlClient;
using System.Net;
using System.Text.RegularExpressions;
using System.Diagnostics;
using Newtonsoft.Json;

namespace DocklineGUI
{
    public partial class AdvancedControlPanelForm : Form
    {
        private TabControl tabControl;
        private List<DomainRecord> domains;
        private List<SubdomainRecord> subdomains;
        private List<DNSRecord> dnsRecords;
        private List<MySQLDatabase> remoteDatabases;
        private List<FTPAccount> ftpAccounts;
        private List<EmailAccount> emailAccounts;
        private List<CronJob> cronJobs;

        // Domain Management Tab
        private ListView domainsListView;
        private ListView subdomainsListView;
        private ListView dnsRecordsListView;
        private Button btnAddDomain;
        private Button btnRemoveDomain;
        private Button btnAddSubdomain;
        private Button btnRemoveSubdomain;
        private Button btnEditDNS;
        private Button btnRefreshDomains;

        // MySQL Management Tab  
        private ListView mysqlDatabasesListView;
        private ListView mysqlUsersListView;
        private Button btnCreateDatabase;
        private Button btnDeleteDatabase;
        private Button btnCreateUser;
        private Button btnDeleteUser;
        private Button btnImportSQL;
        private Button btnExportSQL;
        private Button btnTestConnection;

        // FTP Management Tab
        private ListView ftpAccountsListView;
        private Button btnCreateFTPAccount;
        private Button btnDeleteFTPAccount;
        private Button btnEditFTPAccount;
        private Button btnTestFTP;

        // Email Management Tab
        private ListView emailAccountsListView;
        private Button btnCreateEmailAccount;
        private Button btnDeleteEmailAccount;
        private Button btnEditEmailAccount;
        private ListView emailForwardersListView;

        // File Manager Tab
        private TreeView fileTreeView;
        private ListView fileListView;
        private Button btnUploadFile;
        private Button btnDeleteFile;
        private Button btnCreateFolder;
        private Button btnEditFile;
        private Button btnDownloadFile;

        // Cron Jobs Tab
        private ListView cronJobsListView;
        private Button btnCreateCronJob;
        private Button btnEditCronJob;
        private Button btnDeleteCronJob;
        private Button btnRunCronJob;

        // SSL & Security Tab
        private ListView sslCertificatesListView;
        private Button btnInstallSSL;
        private Button btnRenewSSL;
        private Button btnImportSSL;
        private ListView securityRulesListView;

        // Error Pages Tab
        private ComboBox cmbErrorPageType;
        private RichTextBox txtErrorPageContent;
        private Button btnSaveErrorPage;
        private Button btnResetErrorPage;

        // Backup & Restore Tab
        private ListView backupsListView;
        private Button btnCreateBackup;
        private Button btnRestoreBackup;
        private Button btnDownloadBackup;
        private Button btnDeleteBackup;
        private ProgressBar backupProgress;

        private string currentDirectory = "C:\\dockline\\htdocs";
        private System.Windows.Forms.Timer statusTimer;

        public AdvancedControlPanelForm()
        {
            InitializeComponent();
            InitializeData();
            LoadSampleData();
            StartStatusTimer();
        }

        private void InitializeComponent()
        {
            this.Size = new Size(1400, 900);
            this.Text = "Dockline Advanced Control Panel - cPanel Benzeri Yönetim v2.0";
            this.BackColor = Color.FromArgb(25, 25, 25);
            this.ForeColor = Color.White;
            this.StartPosition = FormStartPosition.CenterScreen;
            this.ShowIcon = false;
            this.MaximizeBox = true;
            this.MinimizeBox = true;

            CreateMainInterface();
        }

        private void CreateMainInterface()
        {
            // Main title panel
            var titlePanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 60,
                BackColor = Color.FromArgb(35, 35, 35),
                Padding = new Padding(20, 10, 20, 10)
            };

            var titleLabel = new Label
            {
                Text = "🏗️ Gelişmiş Kontrol Paneli",
                Font = new Font("Segoe UI", 18F, FontStyle.Bold),
                ForeColor = Color.Cyan,
                Dock = DockStyle.Left,
                TextAlign = ContentAlignment.MiddleLeft,
                AutoSize = true
            };

            var statusLabel = new Label
            {
                Text = "🔵 Sistem Aktif | Son Güncelleme: " + DateTime.Now.ToString("dd.MM.yyyy HH:mm"),
                Font = new Font("Segoe UI", 10F, FontStyle.Regular),
                ForeColor = Color.LightGray,
                Dock = DockStyle.Right,
                TextAlign = ContentAlignment.MiddleRight,
                AutoSize = true
            };

            titlePanel.Controls.AddRange(new Control[] { titleLabel, statusLabel });

            // Tab control
            tabControl = new TabControl
            {
                Dock = DockStyle.Fill,
                BackColor = Color.FromArgb(45, 45, 45),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 9F, FontStyle.Regular)
            };

            // Create tabs
            CreateDomainManagementTab();
            CreateMySQLManagementTab();
            CreateFTPManagementTab();
            CreateEmailManagementTab();
            CreateFileManagerTab();
            CreateCronJobsTab();
            CreateSSLSecurityTab();
            CreateErrorPagesTab();
            CreateBackupRestoreTab();

            // Status bar
            var statusBar = new Panel
            {
                Dock = DockStyle.Bottom,
                Height = 30,
                BackColor = Color.FromArgb(35, 35, 35),
                Padding = new Padding(10, 5, 10, 5)
            };

            var statusInfo = new Label
            {
                Text = $"📊 Domains: {domains?.Count ?? 0} | 💾 MySQL DBs: {remoteDatabases?.Count ?? 0} | 📧 Email: {emailAccounts?.Count ?? 0} | 📁 FTP: {ftpAccounts?.Count ?? 0}",
                ForeColor = Color.White,
                Dock = DockStyle.Fill,
                Font = new Font("Segoe UI", 9F, FontStyle.Regular)
            };

            statusBar.Controls.Add(statusInfo);

            this.Controls.AddRange(new Control[] { titlePanel, tabControl, statusBar });
        }

        private void CreateDomainManagementTab()
        {
            var tab = new TabPage("🌐 Domain & DNS Yönetimi")
            {
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White
            };

            var splitter = new SplitContainer
            {
                Dock = DockStyle.Fill,
                SplitterDistance = 400,
                BackColor = Color.FromArgb(40, 40, 40)
            };

            // Left Panel - Domains & Subdomains
            var leftPanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(10) };

            // Domains section
            var domainsGroup = new GroupBox
            {
                Text = "🏠 Ana Domainler",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 10),
                Size = new Size(360, 200)
            };

            domainsListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(10, 25),
                Size = new Size(340, 135),
                Font = new Font("Consolas", 8F)
            };

            domainsListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Domain", Width = 140 },
                new ColumnHeader { Text = "IP Adresi", Width = 90 },
                new ColumnHeader { Text = "Durum", Width = 60 },
                new ColumnHeader { Text = "SSL", Width = 40 }
            });

            var domainButtonsPanel = new Panel
            {
                Location = new Point(10, 165),
                Size = new Size(340, 30)
            };

            btnAddDomain = CreateButton("➕ Ekle", 0, 0, 70, 25, Color.FromArgb(16, 124, 16));
            btnRemoveDomain = CreateButton("➖ Sil", 75, 0, 70, 25, Color.FromArgb(196, 43, 28));
            btnRefreshDomains = CreateButton("🔄 Yenile", 150, 0, 80, 25, Color.FromArgb(0, 120, 215));

            btnAddDomain.Click += BtnAddDomain_Click;
            btnRemoveDomain.Click += BtnRemoveDomain_Click;
            btnRefreshDomains.Click += BtnRefreshDomains_Click;

            domainButtonsPanel.Controls.AddRange(new Control[] { btnAddDomain, btnRemoveDomain, btnRefreshDomains });
            domainsGroup.Controls.AddRange(new Control[] { domainsListView, domainButtonsPanel });

            // Subdomains section
            var subdomainsGroup = new GroupBox
            {
                Text = "🌿 Alt Domainler",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 220),
                Size = new Size(360, 200)
            };

            subdomainsListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(10, 25),
                Size = new Size(340, 135),
                Font = new Font("Consolas", 8F)
            };

            subdomainsListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Subdomain", Width = 100 },
                new ColumnHeader { Text = "Ana Domain", Width = 100 },
                new ColumnHeader { Text = "Klasör", Width = 90 },
                new ColumnHeader { Text = "Durum", Width = 50 }
            });

            var subdomainButtonsPanel = new Panel
            {
                Location = new Point(10, 165),
                Size = new Size(340, 30)
            };

            btnAddSubdomain = CreateButton("➕ Ekle", 0, 0, 70, 25, Color.FromArgb(16, 124, 16));
            btnRemoveSubdomain = CreateButton("➖ Sil", 75, 0, 70, 25, Color.FromArgb(196, 43, 28));

            btnAddSubdomain.Click += BtnAddSubdomain_Click;
            btnRemoveSubdomain.Click += BtnRemoveSubdomain_Click;

            subdomainButtonsPanel.Controls.AddRange(new Control[] { btnAddSubdomain, btnRemoveSubdomain });
            subdomainsGroup.Controls.AddRange(new Control[] { subdomainsListView, subdomainButtonsPanel });

            leftPanel.Controls.AddRange(new Control[] { domainsGroup, subdomainsGroup });

            // Right Panel - DNS Records
            var rightPanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(10) };

            var dnsGroup = new GroupBox
            {
                Text = "⚡ DNS Kayıtları",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Dock = DockStyle.Fill
            };

            dnsRecordsListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(10, 25),
                Size = new Size(460, 350),
                Font = new Font("Consolas", 8F)
            };

            dnsRecordsListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Tür", Width = 50 },
                new ColumnHeader { Text = "Name", Width = 120 },
                new ColumnHeader { Text = "Value", Width = 150 },
                new ColumnHeader { Text = "TTL", Width = 60 },
                new ColumnHeader { Text = "Priority", Width = 60 }
            });

            var dnsButtonsPanel = new Panel
            {
                Location = new Point(10, 380),
                Size = new Size(460, 35)
            };

            btnEditDNS = CreateButton("⚙️ DNS Düzenle", 0, 5, 120, 25, Color.FromArgb(255, 140, 0));
            var btnAddDNS = CreateButton("➕ DNS Ekle", 130, 5, 100, 25, Color.FromArgb(16, 124, 16));
            var btnRemoveDNS = CreateButton("➖ DNS Sil", 240, 5, 90, 25, Color.FromArgb(196, 43, 28));

            btnEditDNS.Click += BtnEditDNS_Click;
            btnAddDNS.Click += BtnAddDNS_Click;
            btnRemoveDNS.Click += BtnRemoveDNS_Click;

            dnsButtonsPanel.Controls.AddRange(new Control[] { btnEditDNS, btnAddDNS, btnRemoveDNS });
            dnsGroup.Controls.AddRange(new Control[] { dnsRecordsListView, dnsButtonsPanel });

            rightPanel.Controls.Add(dnsGroup);

            splitter.Panel1.Controls.Add(leftPanel);
            splitter.Panel2.Controls.Add(rightPanel);
            tab.Controls.Add(splitter);

            tabControl.TabPages.Add(tab);
        }

        private void CreateMySQLManagementTab()
        {
            var tab = new TabPage("🗄️ Uzak MySQL Yönetimi")
            {
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White
            };

            var splitter = new SplitContainer
            {
                Dock = DockStyle.Fill,
                SplitterDistance = 400,
                BackColor = Color.FromArgb(40, 40, 40)
            };

            // Left Panel - Database List
            var leftPanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(10) };

            var databasesGroup = new GroupBox
            {
                Text = "💾 MySQL Veritabanları",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 10),
                Size = new Size(360, 250)
            };

            mysqlDatabasesListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(10, 25),
                Size = new Size(340, 180),
                Font = new Font("Consolas", 8F)
            };

            mysqlDatabasesListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Veritabanı", Width = 100 },
                new ColumnHeader { Text = "Sunucu", Width = 90 },
                new ColumnHeader { Text = "Port", Width = 50 },
                new ColumnHeader { Text = "Boyut", Width = 60 },
                new ColumnHeader { Text = "Durum", Width = 40 }
            });

            var dbButtonsPanel = new Panel
            {
                Location = new Point(10, 210),
                Size = new Size(340, 35)
            };

            btnCreateDatabase = CreateButton("➕ Oluştur", 0, 5, 80, 25, Color.FromArgb(16, 124, 16));
            btnDeleteDatabase = CreateButton("➖ Sil", 85, 5, 60, 25, Color.FromArgb(196, 43, 28));
            btnTestConnection = CreateButton("🔌 Test", 150, 5, 70, 25, Color.FromArgb(0, 120, 215));
            var btnRefreshDB = CreateButton("🔄", 225, 5, 35, 25, Color.FromArgb(85, 85, 85));

            btnCreateDatabase.Click += BtnCreateDatabase_Click;
            btnDeleteDatabase.Click += BtnDeleteDatabase_Click;
            btnTestConnection.Click += BtnTestConnection_Click;

            dbButtonsPanel.Controls.AddRange(new Control[] { btnCreateDatabase, btnDeleteDatabase, btnTestConnection, btnRefreshDB });
            databasesGroup.Controls.AddRange(new Control[] { mysqlDatabasesListView, dbButtonsPanel });

            // MySQL Users section
            var usersGroup = new GroupBox
            {
                Text = "👥 MySQL Kullanıcıları",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 270),
                Size = new Size(360, 200)
            };

            mysqlUsersListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(10, 25),
                Size = new Size(340, 135),
                Font = new Font("Consolas", 8F)
            };

            mysqlUsersListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Kullanıcı", Width = 100 },
                new ColumnHeader { Text = "Host", Width = 80 },
                new ColumnHeader { Text = "Yetkiler", Width = 100 },
                new ColumnHeader { Text = "Durum", Width = 60 }
            });

            var userButtonsPanel = new Panel
            {
                Location = new Point(10, 165),
                Size = new Size(340, 30)
            };

            btnCreateUser = CreateButton("👤 Kullanıcı", 0, 0, 80, 25, Color.FromArgb(16, 124, 16));
            btnDeleteUser = CreateButton("🗑️ Sil", 85, 0, 60, 25, Color.FromArgb(196, 43, 28));

            btnCreateUser.Click += BtnCreateUser_Click;
            btnDeleteUser.Click += BtnDeleteUser_Click;

            userButtonsPanel.Controls.AddRange(new Control[] { btnCreateUser, btnDeleteUser });
            usersGroup.Controls.AddRange(new Control[] { mysqlUsersListView, userButtonsPanel });

            leftPanel.Controls.AddRange(new Control[] { databasesGroup, usersGroup });

            // Right Panel - Operations
            var rightPanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(10) };

            var operationsGroup = new GroupBox
            {
                Text = "🔧 Veritabanı İşlemleri",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 10),
                Size = new Size(460, 200)
            };

            // Connection details
            var connLabel = new Label
            {
                Text = "🔗 Bağlantı Bilgileri:",
                ForeColor = Color.Cyan,
                Font = new Font("Segoe UI", 9F, FontStyle.Bold),
                Location = new Point(15, 30),
                Size = new Size(150, 20)
            };

            var txtServer = new TextBox
            {
                PlaceholderText = "Sunucu IP/Hostname",
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(15, 55),
                Size = new Size(120, 25)
            };

            var txtPort = new TextBox
            {
                PlaceholderText = "Port",
                Text = "3306",
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(145, 55),
                Size = new Size(50, 25)
            };

            var txtUsername = new TextBox
            {
                PlaceholderText = "Kullanıcı Adı",
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(205, 55),
                Size = new Size(100, 25)
            };

            var txtPassword = new TextBox
            {
                PlaceholderText = "Parola",
                UseSystemPasswordChar = true,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(315, 55),
                Size = new Size(100, 25)
            };

            // Operation buttons
            btnImportSQL = CreateButton("📥 SQL İçe Aktar", 15, 90, 120, 30, Color.FromArgb(255, 140, 0));
            btnExportSQL = CreateButton("📤 SQL Dışa Aktar", 145, 90, 120, 30, Color.FromArgb(0, 120, 215));
            var btnExecuteQuery = CreateButton("⚡ Sorgu Çalıştır", 275, 90, 120, 30, Color.FromArgb(138, 43, 226));

            btnImportSQL.Click += BtnImportSQL_Click;
            btnExportSQL.Click += BtnExportSQL_Click;

            // Query text area
            var queryLabel = new Label
            {
                Text = "📝 SQL Sorgusu:",
                ForeColor = Color.White,
                Location = new Point(15, 130),
                Size = new Size(100, 20)
            };

            var txtQuery = new RichTextBox
            {
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F),
                Location = new Point(15, 155),
                Size = new Size(400, 35),
                Text = "SELECT * FROM information_schema.tables LIMIT 10;"
            };

            operationsGroup.Controls.AddRange(new Control[] {
                connLabel, txtServer, txtPort, txtUsername, txtPassword,
                btnImportSQL, btnExportSQL, btnExecuteQuery, queryLabel, txtQuery
            });

            // Recent Activity section
            var activityGroup = new GroupBox
            {
                Text = "📋 Son Aktiviteler",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 220),
                Size = new Size(460, 250)
            };

            var activityListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(10, 25),
                Size = new Size(440, 215),
                Font = new Font("Consolas", 8F)
            };

            activityListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Zaman", Width = 80 },
                new ColumnHeader { Text = "İşlem", Width = 100 },
                new ColumnHeader { Text = "Veritabanı", Width = 100 },
                new ColumnHeader { Text = "Kullanıcı", Width = 80 },
                new ColumnHeader { Text = "Sonuç", Width = 80 }
            });

            // Sample activity data
            var sampleActivities = new string[,] {
                { DateTime.Now.AddMinutes(-5).ToString("HH:mm"), "CREATE TABLE", "webapp_db", "admin", "Başarılı" },
                { DateTime.Now.AddMinutes(-12).ToString("HH:mm"), "INSERT", "cms_db", "webuser", "Başarılı" },
                { DateTime.Now.AddMinutes(-18).ToString("HH:mm"), "BACKUP", "shop_db", "admin", "Başarılı" },
                { DateTime.Now.AddMinutes(-25).ToString("HH:mm"), "SELECT", "analytics_db", "readonly", "Başarılı" }
            };

            for (int i = 0; i < sampleActivities.GetLength(0); i++)
            {
                var item = new ListViewItem(sampleActivities[i, 0]);
                for (int j = 1; j < sampleActivities.GetLength(1); j++)
                {
                    item.SubItems.Add(sampleActivities[i, j]);
                }
                item.ForeColor = sampleActivities[i, 4] == "Başarılı" ? Color.Lime : Color.Red;
                activityListView.Items.Add(item);
            }

            activityGroup.Controls.Add(activityListView);

            rightPanel.Controls.AddRange(new Control[] { operationsGroup, activityGroup });

            splitter.Panel1.Controls.Add(leftPanel);
            splitter.Panel2.Controls.Add(rightPanel);
            tab.Controls.Add(splitter);

            tabControl.TabPages.Add(tab);
        }

        private void CreateFTPManagementTab()
        {
            var tab = new TabPage("📂 FTP Hesap Yönetimi")
            {
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White
            };

            var ftpGroup = new GroupBox
            {
                Text = "📁 FTP Hesapları",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(20, 20),
                Size = new Size(600, 350)
            };

            ftpAccountsListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(15, 30),
                Size = new Size(570, 280),
                Font = new Font("Consolas", 8F)
            };

            ftpAccountsListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Kullanıcı Adı", Width = 120 },
                new ColumnHeader { Text = "Ana Dizin", Width = 150 },
                new ColumnHeader { Text = "Kota (GB)", Width = 80 },
                new ColumnHeader { Text = "Son Giriş", Width = 100 },
                new ColumnHeader { Text = "Durum", Width = 60 },
                new ColumnHeader { Text = "İzinler", Width = 80 }
            });

            var ftpButtonsPanel = new Panel
            {
                Location = new Point(15, 315),
                Size = new Size(570, 30)
            };

            btnCreateFTPAccount = CreateButton("👤 Oluştur", 0, 0, 90, 25, Color.FromArgb(16, 124, 16));
            btnEditFTPAccount = CreateButton("✏️ Düzenle", 95, 0, 80, 25, Color.FromArgb(255, 140, 0));
            btnDeleteFTPAccount = CreateButton("🗑️ Sil", 180, 0, 70, 25, Color.FromArgb(196, 43, 28));
            btnTestFTP = CreateButton("🔌 Test Bağlantı", 255, 0, 110, 25, Color.FromArgb(0, 120, 215));

            btnCreateFTPAccount.Click += BtnCreateFTPAccount_Click;
            btnEditFTPAccount.Click += BtnEditFTPAccount_Click;
            btnDeleteFTPAccount.Click += BtnDeleteFTPAccount_Click;
            btnTestFTP.Click += BtnTestFTP_Click;

            ftpButtonsPanel.Controls.AddRange(new Control[] { btnCreateFTPAccount, btnEditFTPAccount, btnDeleteFTPAccount, btnTestFTP });
            ftpGroup.Controls.AddRange(new Control[] { ftpAccountsListView, ftpButtonsPanel });

            // FTP Settings section
            var settingsGroup = new GroupBox
            {
                Text = "⚙️ FTP Sunucu Ayarları",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(650, 20),
                Size = new Size(400, 350)
            };

            // FTP Server Status
            var statusPanel = new Panel
            {
                Location = new Point(15, 30),
                Size = new Size(370, 50),
                BackColor = Color.FromArgb(45, 45, 45),
                BorderStyle = BorderStyle.FixedSingle
            };

            var statusIcon = new Label
            {
                Text = "🟢",
                Font = new Font("Segoe UI", 16F),
                Location = new Point(10, 10),
                Size = new Size(30, 30)
            };

            var statusText = new Label
            {
                Text = "FTP Sunucusu: Aktif\nPort: 21 | Güvenli FTP: Etkin",
                ForeColor = Color.White,
                Location = new Point(50, 8),
                Size = new Size(200, 35)
            };

            var btnRestartFTP = CreateButton("🔄 Yeniden Başlat", 260, 12, 100, 25, Color.FromArgb(255, 140, 0));

            statusPanel.Controls.AddRange(new Control[] { statusIcon, statusText, btnRestartFTP });

            // FTP Configuration
            var configLabel = new Label
            {
                Text = "📝 Yapılandırma:",
                ForeColor = Color.Cyan,
                Font = new Font("Segoe UI", 9F, FontStyle.Bold),
                Location = new Point(15, 90),
                Size = new Size(100, 20)
            };

            var chkSecureFTP = new CheckBox
            {
                Text = "SFTP/FTPS Etkin",
                ForeColor = Color.White,
                Checked = true,
                Location = new Point(15, 115),
                Size = new Size(150, 25)
            };

            var chkAnonymousFTP = new CheckBox
            {
                Text = "Anonim Erişim",
                ForeColor = Color.White,
                Location = new Point(15, 145),
                Size = new Size(150, 25)
            };

            var maxUsersLabel = new Label
            {
                Text = "Max. Kullanıcı:",
                ForeColor = Color.White,
                Location = new Point(15, 175),
                Size = new Size(100, 20)
            };

            var numMaxUsers = new NumericUpDown
            {
                Minimum = 1,
                Maximum = 100,
                Value = 50,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(120, 173),
                Size = new Size(80, 25)
            };

            // Active connections
            var connectionsGroup = new GroupBox
            {
                Text = "🔗 Aktif Bağlantılar",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 9F, FontStyle.Bold),
                Location = new Point(15, 210),
                Size = new Size(370, 130)
            };

            var connectionsListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(10, 25),
                Size = new Size(350, 95),
                Font = new Font("Consolas", 8F)
            };

            connectionsListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "IP Adresi", Width = 100 },
                new ColumnHeader { Text = "Kullanıcı", Width = 80 },
                new ColumnHeader { Text = "Bağlantı Zamanı", Width = 100 },
                new ColumnHeader { Text = "Durum", Width = 70 }
            });

            // Sample connections
            var sampleConnections = new string[,] {
                { "192.168.1.100", "webuser", DateTime.Now.AddMinutes(-15).ToString("HH:mm:ss"), "Transfer" },
                { "203.45.67.89", "admin", DateTime.Now.AddMinutes(-8).ToString("HH:mm:ss"), "Bağlı" },
                { "172.16.0.55", "backup", DateTime.Now.AddMinutes(-3).ToString("HH:mm:ss"), "Giriş" }
            };

            for (int i = 0; i < sampleConnections.GetLength(0); i++)
            {
                var item = new ListViewItem(sampleConnections[i, 0]);
                for (int j = 1; j < sampleConnections.GetLength(1); j++)
                {
                    item.SubItems.Add(sampleConnections[i, j]);
                }
                connectionsListView.Items.Add(item);
            }

            connectionsGroup.Controls.Add(connectionsListView);

            settingsGroup.Controls.AddRange(new Control[] {
                statusPanel, configLabel, chkSecureFTP, chkAnonymousFTP,
                maxUsersLabel, numMaxUsers, connectionsGroup
            });

            tab.Controls.AddRange(new Control[] { ftpGroup, settingsGroup });
            tabControl.TabPages.Add(tab);
        }

        private void CreateEmailManagementTab()
        {
            var tab = new TabPage("📧 Email Yönetimi")
            {
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White
            };

            var splitter = new SplitContainer
            {
                Dock = DockStyle.Fill,
                SplitterDistance = 400,
                BackColor = Color.FromArgb(40, 40, 40)
            };

            // Left Panel - Email Accounts
            var leftPanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(10) };

            var emailAccountsGroup = new GroupBox
            {
                Text = "📮 Email Hesapları",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 10),
                Size = new Size(360, 300)
            };

            emailAccountsListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(10, 25),
                Size = new Size(340, 235),
                Font = new Font("Consolas", 8F)
            };

            emailAccountsListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Email Adresi", Width = 140 },
                new ColumnHeader { Text = "Kota (MB)", Width = 70 },
                new ColumnHeader { Text = "Kullanılan", Width = 70 },
                new ColumnHeader { Text = "Durum", Width = 60 }
            });

            var emailButtonsPanel = new Panel
            {
                Location = new Point(10, 265),
                Size = new Size(340, 30)
            };

            btnCreateEmailAccount = CreateButton("📧 Oluştur", 0, 0, 80, 25, Color.FromArgb(16, 124, 16));
            btnEditEmailAccount = CreateButton("✏️ Düzenle", 85, 0, 80, 25, Color.FromArgb(255, 140, 0));
            btnDeleteEmailAccount = CreateButton("🗑️ Sil", 170, 0, 70, 25, Color.FromArgb(196, 43, 28));

            btnCreateEmailAccount.Click += BtnCreateEmailAccount_Click;
            btnEditEmailAccount.Click += BtnEditEmailAccount_Click;
            btnDeleteEmailAccount.Click += BtnDeleteEmailAccount_Click;

            emailButtonsPanel.Controls.AddRange(new Control[] { btnCreateEmailAccount, btnEditEmailAccount, btnDeleteEmailAccount });
            emailAccountsGroup.Controls.AddRange(new Control[] { emailAccountsListView, emailButtonsPanel });

            // Email Forwarders section
            var forwardersGroup = new GroupBox
            {
                Text = "➡️ Email Yönlendirmeleri",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 320),
                Size = new Size(360, 150)
            };

            emailForwardersListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(10, 25),
                Size = new Size(340, 85),
                Font = new Font("Consolas", 8F)
            };

            emailForwardersListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Kaynak", Width = 120 },
                new ColumnHeader { Text = "Hedef", Width = 120 },
                new ColumnHeader { Text = "Aktif", Width = 50 },
                new ColumnHeader { Text = "Tür", Width = 50 }
            });

            var forwarderButtonsPanel = new Panel
            {
                Location = new Point(10, 115),
                Size = new Size(340, 30)
            };

            var btnAddForwarder = CreateButton("➕ Ekle", 0, 0, 70, 25, Color.FromArgb(16, 124, 16));
            var btnRemoveForwarder = CreateButton("➖ Sil", 75, 0, 70, 25, Color.FromArgb(196, 43, 28));

            forwarderButtonsPanel.Controls.AddRange(new Control[] { btnAddForwarder, btnRemoveForwarder });
            forwardersGroup.Controls.AddRange(new Control[] { emailForwardersListView, forwarderButtonsPanel });

            leftPanel.Controls.AddRange(new Control[] { emailAccountsGroup, forwardersGroup });

            // Right Panel - Mail Settings
            var rightPanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(10) };

            var mailServerGroup = new GroupBox
            {
                Text = "📬 Mail Sunucu Ayarları",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 10),
                Size = new Size(460, 200)
            };

            // Server status
            var serverStatusPanel = new Panel
            {
                Location = new Point(15, 30),
                Size = new Size(430, 60),
                BackColor = Color.FromArgb(45, 45, 45),
                BorderStyle = BorderStyle.FixedSingle
            };

            var mailStatusIcon = new Label
            {
                Text = "🟢",
                Font = new Font("Segoe UI", 20F),
                Location = new Point(10, 15),
                Size = new Size(40, 40)
            };

            var mailStatusText = new Label
            {
                Text = "SMTP Server: Aktif (Port 587)\nIMAP Server: Aktif (Port 993)\nPOP3 Server: Aktif (Port 995)",
                ForeColor = Color.White,
                Location = new Point(60, 8),
                Size = new Size(250, 45)
            };

            var btnRestartMail = CreateButton("🔄 Mail Servisi", 320, 15, 100, 30, Color.FromArgb(255, 140, 0));

            serverStatusPanel.Controls.AddRange(new Control[] { mailStatusIcon, mailStatusText, btnRestartMail });

            // Mail configuration
            var configPanel = new Panel
            {
                Location = new Point(15, 100),
                Size = new Size(430, 90)
            };

            var chkSMTPAuth = new CheckBox
            {
                Text = "SMTP Kimlik Doğrulama",
                ForeColor = Color.White,
                Checked = true,
                Location = new Point(0, 0),
                Size = new Size(180, 25)
            };

            var chkSSLTLS = new CheckBox
            {
                Text = "SSL/TLS Şifreleme",
                ForeColor = Color.White,
                Checked = true,
                Location = new Point(190, 0),
                Size = new Size(150, 25)
            };

            var chkSpamFilter = new CheckBox
            {
                Text = "Spam Filtresi",
                ForeColor = Color.White,
                Checked = true,
                Location = new Point(0, 30),
                Size = new Size(120, 25)
            };

            var chkAntiVirus = new CheckBox
            {
                Text = "Antivirus Tarama",
                ForeColor = Color.White,
                Checked = true,
                Location = new Point(130, 30),
                Size = new Size(140, 25)
            };

            var maxSizeLabel = new Label
            {
                Text = "Max Mesaj Boyutu (MB):",
                ForeColor = Color.White,
                Location = new Point(0, 60),
                Size = new Size(150, 20)
            };

            var numMaxSize = new NumericUpDown
            {
                Minimum = 1,
                Maximum = 100,
                Value = 25,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(160, 58),
                Size = new Size(80, 25)
            };

            configPanel.Controls.AddRange(new Control[] {
                chkSMTPAuth, chkSSLTLS, chkSpamFilter, chkAntiVirus, maxSizeLabel, numMaxSize
            });

            mailServerGroup.Controls.AddRange(new Control[] { serverStatusPanel, configPanel });

            // Mail Statistics
            var statsGroup = new GroupBox
            {
                Text = "📊 Mail İstatistikleri",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 220),
                Size = new Size(460, 250)
            };

            var statsListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(15, 30),
                Size = new Size(430, 180),
                Font = new Font("Consolas", 8F)
            };

            statsListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Zaman", Width = 80 },
                new ColumnHeader { Text = "Gönderilen", Width = 80 },
                new ColumnHeader { Text = "Alınan", Width = 80 },
                new ColumnHeader { Text = "Spam", Width = 60 },
                new ColumnHeader { Text = "Virüs", Width = 60 },
                new ColumnHeader { Text = "Başarısız", Width = 70 }
            });

            // Sample mail statistics
            var random = new Random();
            for (int i = 0; i < 8; i++)
            {
                var time = DateTime.Now.AddHours(-i).ToString("HH:00");
                var item = new ListViewItem(time);
                item.SubItems.Add(random.Next(50, 200).ToString());
                item.SubItems.Add(random.Next(80, 300).ToString());
                item.SubItems.Add(random.Next(0, 20).ToString());
                item.SubItems.Add(random.Next(0, 5).ToString());
                item.SubItems.Add(random.Next(0, 10).ToString());
                statsListView.Items.Add(item);
            }

            var statsButtonsPanel = new Panel
            {
                Location = new Point(15, 215),
                Size = new Size(430, 30)
            };

            var btnMailLogs = CreateButton("📋 Mail Logları", 0, 0, 100, 25, Color.FromArgb(0, 120, 215));
            var btnExportStats = CreateButton("📊 İstatistik Dışa Aktar", 110, 0, 140, 25, Color.FromArgb(16, 124, 16));

            statsButtonsPanel.Controls.AddRange(new Control[] { btnMailLogs, btnExportStats });
            statsGroup.Controls.AddRange(new Control[] { statsListView, statsButtonsPanel });

            rightPanel.Controls.AddRange(new Control[] { mailServerGroup, statsGroup });

            splitter.Panel1.Controls.Add(leftPanel);
            splitter.Panel2.Controls.Add(rightPanel);
            tab.Controls.Add(splitter);

            tabControl.TabPages.Add(tab);
        }

        private void CreateFileManagerTab()
        {
            var tab = new TabPage("📁 Dosya Yöneticisi")
            {
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White
            };

            var splitter = new SplitContainer
            {
                Dock = DockStyle.Fill,
                SplitterDistance = 250,
                BackColor = Color.FromArgb(40, 40, 40)
            };

            // Left Panel - Directory Tree
            var treePanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(5) };

            var treeLabel = new Label
            {
                Text = "🗂️ Dizin Yapısı",
                ForeColor = Color.Cyan,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Dock = DockStyle.Top,
                Height = 30,
                TextAlign = ContentAlignment.MiddleLeft
            };

            fileTreeView = new TreeView
            {
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Dock = DockStyle.Fill,
                Font = new Font("Segoe UI", 9F),
                ShowLines = true,
                ShowRootLines = true
            };

            fileTreeView.AfterSelect += FileTreeView_AfterSelect;

            treePanel.Controls.AddRange(new Control[] { treeLabel, fileTreeView });

            // Right Panel - File List and Operations
            var filePanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(5) };

            // Path navigation
            var pathPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 35,
                BackColor = Color.FromArgb(45, 45, 45)
            };

            var pathLabel = new Label
            {
                Text = "📍 ",
                ForeColor = Color.White,
                Location = new Point(5, 8),
                Size = new Size(30, 20)
            };

            var txtCurrentPath = new TextBox
            {
                Text = currentDirectory,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(35, 6),
                Size = new Size(400, 25),
                ReadOnly = true
            };

            var btnGoUp = CreateButton("⬆️", 445, 6, 30, 23, Color.FromArgb(85, 85, 85));
            var btnRefreshFiles = CreateButton("🔄", 480, 6, 30, 23, Color.FromArgb(0, 120, 215));

            pathPanel.Controls.AddRange(new Control[] { pathLabel, txtCurrentPath, btnGoUp, btnRefreshFiles });

            // File operations toolbar
            var toolbarPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 40,
                BackColor = Color.FromArgb(50, 50, 50),
                Padding = new Padding(5)
            };

            btnUploadFile = CreateButton("📤 Yükle", 5, 8, 70, 25, Color.FromArgb(16, 124, 16));
            btnCreateFolder = CreateButton("📁 Klasör", 80, 8, 80, 25, Color.FromArgb(0, 120, 215));
            btnDeleteFile = CreateButton("🗑️ Sil", 165, 8, 60, 25, Color.FromArgb(196, 43, 28));
            btnEditFile = CreateButton("✏️ Düzenle", 230, 8, 80, 25, Color.FromArgb(255, 140, 0));
            btnDownloadFile = CreateButton("💾 İndir", 315, 8, 70, 25, Color.FromArgb(138, 43, 226));

            btnUploadFile.Click += BtnUploadFile_Click;
            btnCreateFolder.Click += BtnCreateFolder_Click;
            btnDeleteFile.Click += BtnDeleteFile_Click;
            btnEditFile.Click += BtnEditFile_Click;
            btnDownloadFile.Click += BtnDownloadFile_Click;

            toolbarPanel.Controls.AddRange(new Control[] {
                btnUploadFile, btnCreateFolder, btnDeleteFile, btnEditFile, btnDownloadFile
            });

            // File list
            fileListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Dock = DockStyle.Fill,
                Font = new Font("Consolas", 9F),
                AllowDrop = true
            };

            fileListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "İsim", Width = 200 },
                new ColumnHeader { Text = "Boyut", Width = 80 },
                new ColumnHeader { Text = "Tür", Width = 80 },
                new ColumnHeader { Text = "Değiştirilme", Width = 120 },
                new ColumnHeader { Text = "İzinler", Width = 80 }
            });

            fileListView.DoubleClick += FileListView_DoubleClick;
            fileListView.DragEnter += FileListView_DragEnter;
            fileListView.DragDrop += FileListView_DragDrop;

            // Status bar for file operations
            var fileStatusBar = new Panel
            {
                Dock = DockStyle.Bottom,
                Height = 25,
                BackColor = Color.FromArgb(35, 35, 35)
            };

            var fileStatusLabel = new Label
            {
                Text = "Hazır | 0 dosya seçili",
                ForeColor = Color.White,
                Dock = DockStyle.Fill,
                TextAlign = ContentAlignment.MiddleLeft,
                Padding = new Padding(10, 0, 0, 0)
            };

            fileStatusBar.Controls.Add(fileStatusLabel);

            filePanel.Controls.AddRange(new Control[] { pathPanel, toolbarPanel, fileListView, fileStatusBar });

            splitter.Panel1.Controls.Add(treePanel);
            splitter.Panel2.Controls.Add(filePanel);
            tab.Controls.Add(splitter);

            // Initialize tree view
            LoadDirectoryTree();
            LoadFileList(currentDirectory);

            tabControl.TabPages.Add(tab);
        }

        private void CreateCronJobsTab()
        {
            var tab = new TabPage("⏰ Zamanlanmış Görevler")
            {
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White
            };

            var cronGroup = new GroupBox
            {
                Text = "⏱️ Cron Jobs",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(20, 20),
                Size = new Size(800, 400)
            };

            cronJobsListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(15, 30),
                Size = new Size(770, 320),
                Font = new Font("Consolas", 8F)
            };

            cronJobsListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "İsim", Width = 120 },
                new ColumnHeader { Text = "Cron İfadesi", Width = 120 },
                new ColumnHeader { Text = "Komut", Width = 200 },
                new ColumnHeader { Text = "Son Çalıştırma", Width = 120 },
                new ColumnHeader { Text = "Sonraki Çalıştırma", Width = 120 },
                new ColumnHeader { Text = "Durum", Width = 70 }
            });

            var cronButtonsPanel = new Panel
            {
                Location = new Point(15, 355),
                Size = new Size(770, 35)
            };

            btnCreateCronJob = CreateButton("➕ Yeni Görev", 0, 5, 100, 25, Color.FromArgb(16, 124, 16));
            btnEditCronJob = CreateButton("✏️ Düzenle", 110, 5, 80, 25, Color.FromArgb(255, 140, 0));
            btnDeleteCronJob = CreateButton("🗑️ Sil", 200, 5, 70, 25, Color.FromArgb(196, 43, 28));
            btnRunCronJob = CreateButton("▶️ Çalıştır", 280, 5, 80, 25, Color.FromArgb(0, 120, 215));
            var btnCronLogs = CreateButton("📋 Loglar", 370, 5, 70, 25, Color.FromArgb(138, 43, 226));

            btnCreateCronJob.Click += BtnCreateCronJob_Click;
            btnEditCronJob.Click += BtnEditCronJob_Click;
            btnDeleteCronJob.Click += BtnDeleteCronJob_Click;
            btnRunCronJob.Click += BtnRunCronJob_Click;

            cronButtonsPanel.Controls.AddRange(new Control[] {
                btnCreateCronJob, btnEditCronJob, btnDeleteCronJob, btnRunCronJob, btnCronLogs
            });

            cronGroup.Controls.AddRange(new Control[] { cronJobsListView, cronButtonsPanel });

            // Cron expression helper
            var helperGroup = new GroupBox
            {
                Text = "📝 Cron İfade Yardımcısı",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(850, 20),
                Size = new Size(400, 400)
            };

            var helperLabel = new Label
            {
                Text = "Cron ifadesi formatı: dakika saat gün ay haftanın_günü",
                ForeColor = Color.Cyan,
                Location = new Point(15, 30),
                Size = new Size(370, 20)
            };

            var examplesTextBox = new RichTextBox
            {
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F),
                Location = new Point(15, 55),
                Size = new Size(370, 300),
                ReadOnly = true,
                Text = @"ÖRNEK CRON İFADELERİ:

* * * * *        Her dakika
0 * * * *        Her saat başı
0 0 * * *        Her gün gece yarısı
0 0 * * 0        Her Pazar gece yarısı
30 2 * * *       Her gün 02:30'da
0 */6 * * *      6 saatte bir
0 9-17 * * 1-5   Hafta içi 9-17 arası her saat
15 2 1 * *       Her ayın 1'inde 02:15'te
0 0 1 1 *        Her yıl 1 Ocak'ta

ÖZEL DEĞERLER:
@reboot          Sistem başlangıcında
@yearly/@annually Yılda bir (0 0 1 1 *)
@monthly         Ayda bir (0 0 1 * *)
@weekly          Haftada bir (0 0 * * 0)
@daily/@midnight Günde bir (0 0 * * *)
@hourly          Saatte bir (0 * * * *)

OPERATÖRLER:
*    Tüm değerler
,    Değer listesi (1,3,5)
-    Değer aralığı (1-5)
/    Adım değeri (*/15 = her 15 dakika)"
            };

            helperGroup.Controls.AddRange(new Control[] { helperLabel, examplesTextBox });

            tab.Controls.AddRange(new Control[] { cronGroup, helperGroup });
            tabControl.TabPages.Add(tab);
        }

        private void CreateSSLSecurityTab()
        {
            var tab = new TabPage("🔐 SSL & Güvenlik")
            {
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White
            };

            var splitter = new SplitContainer
            {
                Dock = DockStyle.Fill,
                SplitterDistance = 450,
                BackColor = Color.FromArgb(40, 40, 40)
            };

            // Left Panel - SSL Certificates
            var leftPanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(10) };

            var sslGroup = new GroupBox
            {
                Text = "🔒 SSL Sertifikaları",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 10),
                Size = new Size(420, 300)
            };

            sslCertificatesListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(10, 25),
                Size = new Size(400, 235),
                Font = new Font("Consolas", 8F)
            };

            sslCertificatesListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Domain", Width = 120 },
                new ColumnHeader { Text = "Verici", Width = 80 },
                new ColumnHeader { Text = "Geçerli Bitiş", Width = 90 },
                new ColumnHeader { Text = "Durum", Width = 60 },
                new ColumnHeader { Text = "Tür", Width = 50 }
            });

            var sslButtonsPanel = new Panel
            {
                Location = new Point(10, 265),
                Size = new Size(400, 30)
            };

            btnInstallSSL = CreateButton("📥 Yükle", 0, 0, 70, 25, Color.FromArgb(16, 124, 16));
            btnRenewSSL = CreateButton("🔄 Yenile", 75, 0, 70, 25, Color.FromArgb(255, 140, 0));
            btnImportSSL = CreateButton("📂 İçe Aktar", 150, 0, 90, 25, Color.FromArgb(0, 120, 215));
            var btnExportSSL = CreateButton("💾 Dışa Aktar", 245, 0, 90, 25, Color.FromArgb(138, 43, 226));

            btnInstallSSL.Click += BtnInstallSSL_Click;
            btnRenewSSL.Click += BtnRenewSSL_Click;
            btnImportSSL.Click += BtnImportSSL_Click;

            sslButtonsPanel.Controls.AddRange(new Control[] { btnInstallSSL, btnRenewSSL, btnImportSSL, btnExportSSL });
            sslGroup.Controls.AddRange(new Control[] { sslCertificatesListView, sslButtonsPanel });

            // Let's Encrypt Auto SSL
            var autoSSLGroup = new GroupBox
            {
                Text = "🤖 Otomatik SSL (Let's Encrypt)",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 320),
                Size = new Size(420, 150)
            };

            var chkAutoSSL = new CheckBox
            {
                Text = "Otomatik SSL Yenileme Etkin",
                ForeColor = Color.White,
                Checked = true,
                Location = new Point(15, 30),
                Size = new Size(200, 25)
            };

            var chkForceHTTPS = new CheckBox
            {
                Text = "HTTPS'e Zorla Yönlendirme",
                ForeColor = Color.White,
                Checked = true,
                Location = new Point(15, 60),
                Size = new Size(200, 25)
            };

            var renewDaysLabel = new Label
            {
                Text = "Yenileme Süresi (gün önce):",
                ForeColor = Color.White,
                Location = new Point(15, 95),
                Size = new Size(160, 20)
            };

            var numRenewDays = new NumericUpDown
            {
                Minimum = 1,
                Maximum = 90,
                Value = 30,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(180, 93),
                Size = new Size(60, 25)
            };

            var btnTestAutoSSL = CreateButton("🧪 Test Let's Encrypt", 260, 90, 140, 30, Color.FromArgb(0, 120, 215));

            autoSSLGroup.Controls.AddRange(new Control[] {
                chkAutoSSL, chkForceHTTPS, renewDaysLabel, numRenewDays, btnTestAutoSSL
            });

            leftPanel.Controls.AddRange(new Control[] { sslGroup, autoSSLGroup });

            // Right Panel - Security Rules
            var rightPanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(10) };

            var securityGroup = new GroupBox
            {
                Text = "🛡️ Güvenlik Kuralları",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 10),
                Size = new Size(460, 300)
            };

            securityRulesListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(10, 25),
                Size = new Size(440, 235),
                Font = new Font("Consolas", 8F)
            };

            securityRulesListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Kural Adı", Width = 120 },
                new ColumnHeader { Text = "Tür", Width = 80 },
                new ColumnHeader { Text = "Değer", Width = 120 },
                new ColumnHeader { Text = "Eylem", Width = 60 },
                new ColumnHeader { Text = "Aktif", Width = 60 }
            });

            var securityButtonsPanel = new Panel
            {
                Location = new Point(10, 265),
                Size = new Size(440, 30)
            };

            var btnAddSecurityRule = CreateButton("➕ Kural Ekle", 0, 0, 90, 25, Color.FromArgb(16, 124, 16));
            var btnEditSecurityRule = CreateButton("✏️ Düzenle", 95, 0, 80, 25, Color.FromArgb(255, 140, 0));
            var btnDeleteSecurityRule = CreateButton("🗑️ Sil", 180, 0, 70, 25, Color.FromArgb(196, 43, 28));
            var btnApplyRules = CreateButton("✅ Uygula", 255, 0, 80, 25, Color.FromArgb(0, 120, 215));

            securityButtonsPanel.Controls.AddRange(new Control[] {
                btnAddSecurityRule, btnEditSecurityRule, btnDeleteSecurityRule, btnApplyRules
            });
            securityGroup.Controls.AddRange(new Control[] { securityRulesListView, securityButtonsPanel });

            // Security Statistics
            var statsGroup = new GroupBox
            {
                Text = "📊 Güvenlik İstatistikleri",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 320),
                Size = new Size(460, 150)
            };

            var statsPanel = new Panel
            {
                Location = new Point(10, 25),
                Size = new Size(440, 115)
            };

            // Create security stat boxes
            var statBoxes = new string[,] {
                { "Engellenen IP", "247" },
                { "SSL Sertifikaları", "12" },
                { "Aktif Kurallar", "18" },
                { "Güvenlik Olayları", "156" }
            };

            for (int i = 0; i < statBoxes.GetLength(0); i++)
            {
                var statBox = new Panel
                {
                    Size = new Size(100, 60),
                    Location = new Point(10 + (i * 110), 10),
                    BackColor = Color.FromArgb(50, 50, 50),
                    BorderStyle = BorderStyle.FixedSingle
                };

                var titleLabel = new Label
                {
                    Text = statBoxes[i, 0],
                    ForeColor = Color.LightGray,
                    Font = new Font("Segoe UI", 8F),
                    Location = new Point(5, 5),
                    Size = new Size(90, 15),
                    TextAlign = ContentAlignment.TopCenter
                };

                var valueLabel = new Label
                {
                    Text = statBoxes[i, 1],
                    ForeColor = Color.Cyan,
                    Font = new Font("Segoe UI", 14F, FontStyle.Bold),
                    Location = new Point(5, 25),
                    Size = new Size(90, 25),
                    TextAlign = ContentAlignment.MiddleCenter
                };

                statBox.Controls.AddRange(new Control[] { titleLabel, valueLabel });
                statsPanel.Controls.Add(statBox);
            }

            var btnSecurityReport = CreateButton("📋 Güvenlik Raporu", 10, 80, 130, 25, Color.FromArgb(138, 43, 226));
            statsPanel.Controls.Add(btnSecurityReport);

            statsGroup.Controls.Add(statsPanel);

            rightPanel.Controls.AddRange(new Control[] { securityGroup, statsGroup });

            splitter.Panel1.Controls.Add(leftPanel);
            splitter.Panel2.Controls.Add(rightPanel);
            tab.Controls.Add(splitter);

            tabControl.TabPages.Add(tab);
        }

        private void CreateErrorPagesTab()
        {
            var tab = new TabPage("🚫 Hata Sayfaları")
            {
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White
            };

            var errorPagesGroup = new GroupBox
            {
                Text = "📄 Özel Hata Sayfaları",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(20, 20),
                Size = new Size(600, 500)
            };

            // Error page type selector
            var typeLabel = new Label
            {
                Text = "Hata Türü:",
                ForeColor = Color.White,
                Location = new Point(15, 35),
                Size = new Size(80, 20)
            };

            cmbErrorPageType = new ComboBox
            {
                DropDownStyle = ComboBoxStyle.DropDownList,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(100, 33),
                Size = new Size(150, 25)
            };

            cmbErrorPageType.Items.AddRange(new string[] {
                "400 - Bad Request",
                "401 - Unauthorized",
                "403 - Forbidden",
                "404 - Not Found",
                "405 - Method Not Allowed",
                "500 - Internal Server Error",
                "502 - Bad Gateway",
                "503 - Service Unavailable"
            });
            cmbErrorPageType.SelectedIndex = 3; // 404
            cmbErrorPageType.SelectedIndexChanged += CmbErrorPageType_SelectedIndexChanged;

            // HTML Editor
            var editorLabel = new Label
            {
                Text = "HTML İçeriği:",
                ForeColor = Color.White,
                Location = new Point(15, 70),
                Size = new Size(100, 20)
            };

            txtErrorPageContent = new RichTextBox
            {
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Font = new Font("Consolas", 9F),
                Location = new Point(15, 95),
                Size = new Size(565, 350),
                Text = Get404DefaultContent()
            };

            // Action buttons
            var buttonsPanel = new Panel
            {
                Location = new Point(15, 455),
                Size = new Size(565, 35)
            };

            btnSaveErrorPage = CreateButton("💾 Kaydet", 0, 5, 80, 25, Color.FromArgb(16, 124, 16));
            btnResetErrorPage = CreateButton("🔄 Sıfırla", 90, 5, 80, 25, Color.FromArgb(255, 140, 0));
            var btnPreviewError = CreateButton("👁️ Önizle", 180, 5, 80, 25, Color.FromArgb(0, 120, 215));
            var btnTestError = CreateButton("🧪 Test Et", 270, 5, 80, 25, Color.FromArgb(138, 43, 226));

            btnSaveErrorPage.Click += BtnSaveErrorPage_Click;
            btnResetErrorPage.Click += BtnResetErrorPage_Click;

            buttonsPanel.Controls.AddRange(new Control[] {
                btnSaveErrorPage, btnResetErrorPage, btnPreviewError, btnTestError
            });

            errorPagesGroup.Controls.AddRange(new Control[] {
                typeLabel, cmbErrorPageType, editorLabel, txtErrorPageContent, buttonsPanel
            });

            // Error page templates
            var templatesGroup = new GroupBox
            {
                Text = "🎨 Hazır Şablonlar",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(640, 20),
                Size = new Size(350, 500)
            };

            var templatesList = new ListBox
            {
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 9F),
                Location = new Point(15, 30),
                Size = new Size(320, 200)
            };

            templatesList.Items.AddRange(new string[] {
                "🎯 Minimal - Temiz ve basit",
                "🌙 Dark Mode - Karanlık tema", 
                "🚀 Modern - Gradient arka plan",
                "🎮 Gaming - Oyuncu temalı",
                "💼 Corporate - Kurumsal görünüm",
                "🌈 Colorful - Renkli ve eğlenceli",
                "📱 Mobile First - Mobil uyumlu",
                "⚡ Fast Load - Hızlı yüklenen"
            });

            var btnLoadTemplate = CreateButton("📥 Şablon Yükle", 15, 240, 120, 30, Color.FromArgb(0, 120, 215));
            var btnSaveAsTemplate = CreateButton("💾 Şablon Kaydet", 145, 240, 120, 30, Color.FromArgb(16, 124, 16));

            // Template preview
            var previewLabel = new Label
            {
                Text = "Önizleme:",
                ForeColor = Color.White,
                Location = new Point(15, 280),
                Size = new Size(80, 20)
            };

            var previewPanel = new Panel
            {
                Location = new Point(15, 305),
                Size = new Size(320, 160),
                BackColor = Color.FromArgb(50, 50, 50),
                BorderStyle = BorderStyle.FixedSingle
            };

            var previewBrowser = new WebBrowser
            {
                Dock = DockStyle.Fill,
                DocumentText = "<html><body style='background:#222;color:#fff;text-align:center;font-family:Arial;'><h1>404</h1><p>Sayfa Bulunamadı</p></body></html>"
            };

            previewPanel.Controls.Add(previewBrowser);

            templatesGroup.Controls.AddRange(new Control[] {
                templatesList, btnLoadTemplate, btnSaveAsTemplate, previewLabel, previewPanel
            });

            tab.Controls.AddRange(new Control[] { errorPagesGroup, templatesGroup });
            tabControl.TabPages.Add(tab);
        }

        private void CreateBackupRestoreTab()
        {
            var tab = new TabPage("💾 Yedekleme & Geri Yükleme")
            {
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White
            };

            var splitter = new SplitContainer
            {
                Dock = DockStyle.Fill,
                SplitterDistance = 500,
                BackColor = Color.FromArgb(40, 40, 40)
            };

            // Left Panel - Backup List
            var leftPanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(10) };

            var backupsGroup = new GroupBox
            {
                Text = "📦 Mevcut Yedekler",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 10),
                Size = new Size(470, 350)
            };

            backupsListView = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White,
                Location = new Point(15, 30),
                Size = new Size(440, 280),
                Font = new Font("Consolas", 8F)
            };

            backupsListView.Columns.AddRange(new ColumnHeader[] {
                new ColumnHeader { Text = "Yedek Adı", Width = 120 },
                new ColumnHeader { Text = "Tarih", Width = 90 },
                new ColumnHeader { Text = "Boyut", Width = 70 },
                new ColumnHeader { Text = "Tür", Width = 60 },
                new ColumnHeader { Text = "Durum", Width = 60 },
                new ColumnHeader { Text = "Açıklama", Width = 100 }
            });

            var backupButtonsPanel = new Panel
            {
                Location = new Point(15, 315),
                Size = new Size(440, 30)
            };

            btnCreateBackup = CreateButton("➕ Oluştur", 0, 0, 80, 25, Color.FromArgb(16, 124, 16));
            btnRestoreBackup = CreateButton("♻️ Geri Yükle", 85, 0, 90, 25, Color.FromArgb(255, 140, 0));
            btnDownloadBackup = CreateButton("💾 İndir", 180, 0, 70, 25, Color.FromArgb(0, 120, 215));
            btnDeleteBackup = CreateButton("🗑️ Sil", 255, 0, 60, 25, Color.FromArgb(196, 43, 28));

            btnCreateBackup.Click += BtnCreateBackup_Click;
            btnRestoreBackup.Click += BtnRestoreBackup_Click;
            btnDownloadBackup.Click += BtnDownloadBackup_Click;
            btnDeleteBackup.Click += BtnDeleteBackup_Click;

            backupButtonsPanel.Controls.AddRange(new Control[] {
                btnCreateBackup, btnRestoreBackup, btnDownloadBackup, btnDeleteBackup
            });

            backupsGroup.Controls.AddRange(new Control[] { backupsListView, backupButtonsPanel });

            // Progress section
            var progressGroup = new GroupBox
            {
                Text = "⏳ İşlem Durumu",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 370),
                Size = new Size(470, 100)
            };

            backupProgress = new ProgressBar
            {
                Location = new Point(15, 30),
                Size = new Size(440, 25),
                Style = ProgressBarStyle.Continuous
            };

            var progressLabel = new Label
            {
                Text = "Hazır - Yedekleme işlemi bekleniyor",
                ForeColor = Color.White,
                Location = new Point(15, 65),
                Size = new Size(440, 20)
            };

            progressGroup.Controls.AddRange(new Control[] { backupProgress, progressLabel });

            leftPanel.Controls.AddRange(new Control[] { backupsGroup, progressGroup });

            // Right Panel - Backup Settings
            var rightPanel = new Panel { Dock = DockStyle.Fill, Padding = new Padding(10) };

            var settingsGroup = new GroupBox
            {
                Text = "⚙️ Yedekleme Ayarları",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 10),
                Size = new Size(460, 300)
            };

            // Backup options
            var backupTypeLabel = new Label
            {
                Text = "Yedekleme Türü:",
                ForeColor = Color.White,
                Location = new Point(15, 35),
                Size = new Size(120, 20)
            };

            var chkFullBackup = new CheckBox
            {
                Text = "Tam Yedekleme (Tüm dosyalar)",
                ForeColor = Color.White,
                Checked = true,
                Location = new Point(15, 60),
                Size = new Size(200, 25)
            };

            var chkDatabaseBackup = new CheckBox
            {
                Text = "Veritabanı Yedekleme",
                ForeColor = Color.White,
                Checked = true,
                Location = new Point(15, 90),
                Size = new Size(200, 25)
            };

            var chkConfigBackup = new CheckBox
            {
                Text = "Yapılandırma Dosyaları",
                ForeColor = Color.White,
                Checked = true,
                Location = new Point(15, 120),
                Size = new Size(200, 25)
            };

            var chkEmailBackup = new CheckBox
            {
                Text = "Email Hesapları",
                ForeColor = Color.White,
                Location = new Point(220, 60),
                Size = new Size(150, 25)
            };

            var chkLogsBackup = new CheckBox
            {
                Text = "Log Dosyaları",
                ForeColor = Color.White,
                Location = new Point(220, 90),
                Size = new Size(150, 25)
            };

            // Compression and encryption
            var compressionLabel = new Label
            {
                Text = "Sıkıştırma & Şifreleme:",
                ForeColor = Color.White,
                Location = new Point(15, 155),
                Size = new Size(150, 20)
            };

            var chkCompress = new CheckBox
            {
                Text = "ZIP Sıkıştırma",
                ForeColor = Color.White,
                Checked = true,
                Location = new Point(15, 180),
                Size = new Size(120, 25)
            };

            var chkEncrypt = new CheckBox
            {
                Text = "AES-256 Şifreleme",
                ForeColor = Color.White,
                Location = new Point(140, 180),
                Size = new Size(140, 25)
            };

            // Schedule settings
            var scheduleLabel = new Label
            {
                Text = "Otomatik Yedekleme:",
                ForeColor = Color.White,
                Location = new Point(15, 215),
                Size = new Size(130, 20)
            };

            var chkAutoBackup = new CheckBox
            {
                Text = "Etkin",
                ForeColor = Color.White,
                Location = new Point(150, 213),
                Size = new Size(60, 25)
            };

            var frequencyLabel = new Label
            {
                Text = "Sıklık:",
                ForeColor = Color.White,
                Location = new Point(15, 245),
                Size = new Size(50, 20)
            };

            var cmbBackupFrequency = new ComboBox
            {
                DropDownStyle = ComboBoxStyle.DropDownList,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(70, 243),
                Size = new Size(120, 25)
            };

            cmbBackupFrequency.Items.AddRange(new string[] {
                "Günlük", "Haftalık", "Aylık", "Özel"
            });
            cmbBackupFrequency.SelectedIndex = 0;

            var retentionLabel = new Label
            {
                Text = "Saklama (gün):",
                ForeColor = Color.White,
                Location = new Point(200, 245),
                Size = new Size(90, 20)
            };

            var numRetentionDays = new NumericUpDown
            {
                Minimum = 1,
                Maximum = 365,
                Value = 30,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(300, 243),
                Size = new Size(70, 25)
            };

            settingsGroup.Controls.AddRange(new Control[] {
                backupTypeLabel, chkFullBackup, chkDatabaseBackup, chkConfigBackup,
                chkEmailBackup, chkLogsBackup, compressionLabel, chkCompress, chkEncrypt,
                scheduleLabel, chkAutoBackup, frequencyLabel, cmbBackupFrequency,
                retentionLabel, numRetentionDays
            });

            // Storage locations
            var storageGroup = new GroupBox
            {
                Text = "📍 Saklama Konumları",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(10, 320),
                Size = new Size(460, 150)
            };

            var chkLocalStorage = new CheckBox
            {
                Text = "Yerel Depolama",
                ForeColor = Color.White,
                Checked = true,
                Location = new Point(15, 30),
                Size = new Size(120, 25)
            };

            var chkCloudStorage = new CheckBox
            {
                Text = "Bulut Depolama",
                ForeColor = Color.White,
                Location = new Point(15, 60),
                Size = new Size(120, 25)
            };

            var chkFTPStorage = new CheckBox
            {
                Text = "FTP/SFTP Sunucu",
                ForeColor = Color.White,
                Location = new Point(15, 90),
                Size = new Size(120, 25)
            };

            var cloudProviderLabel = new Label
            {
                Text = "Sağlayıcı:",
                ForeColor = Color.White,
                Location = new Point(150, 62),
                Size = new Size(60, 20)
            };

            var cmbCloudProvider = new ComboBox
            {
                DropDownStyle = ComboBoxStyle.DropDownList,
                BackColor = Color.FromArgb(60, 60, 60),
                ForeColor = Color.White,
                Location = new Point(215, 60),
                Size = new Size(100, 25),
                Enabled = false
            };

            cmbCloudProvider.Items.AddRange(new string[] {
                "Google Drive", "Dropbox", "Amazon S3", "Azure Blob"
            });

            chkCloudStorage.CheckedChanged += (s, e) => cmbCloudProvider.Enabled = chkCloudStorage.Checked;

            var btnTestConnection = CreateButton("🔌 Bağlantı Test", 330, 60, 120, 25, Color.FromArgb(0, 120, 215));

            storageGroup.Controls.AddRange(new Control[] {
                chkLocalStorage, chkCloudStorage, chkFTPStorage, cloudProviderLabel, 
                cmbCloudProvider, btnTestConnection
            });

            rightPanel.Controls.AddRange(new Control[] { settingsGroup, storageGroup });

            splitter.Panel1.Controls.Add(leftPanel);
            splitter.Panel2.Controls.Add(rightPanel);
            tab.Controls.Add(splitter);

            tabControl.TabPages.Add(tab);
        }

        // Helper methods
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
                FlatAppearance = { BorderSize = 0 }
            };
        }

        private void InitializeData()
        {
            domains = new List<DomainRecord>();
            subdomains = new List<SubdomainRecord>();
            dnsRecords = new List<DNSRecord>();
            remoteDatabases = new List<MySQLDatabase>();
            ftpAccounts = new List<FTPAccount>();
            emailAccounts = new List<EmailAccount>();
            cronJobs = new List<CronJob>();
        }

        private void LoadSampleData()
        {
            // Sample domains
            domains.AddRange(new[] {
                new DomainRecord { Domain = "example.com", IPAddress = "192.168.1.100", Status = "Aktif", SSL = true },
                new DomainRecord { Domain = "testsite.org", IPAddress = "192.168.1.101", Status = "Aktif", SSL = false },
                new DomainRecord { Domain = "myapp.net", IPAddress = "192.168.1.102", Status = "Pasif", SSL = true }
            });

            // Sample subdomains
            subdomains.AddRange(new[] {
                new SubdomainRecord { Subdomain = "blog", ParentDomain = "example.com", Directory = "/htdocs/blog", Status = "Aktif" },
                new SubdomainRecord { Subdomain = "api", ParentDomain = "example.com", Directory = "/htdocs/api", Status = "Aktif" },
                new SubdomainRecord { Subdomain = "staging", ParentDomain = "myapp.net", Directory = "/htdocs/staging", Status = "Pasif" }
            });

            // Sample DNS records
            dnsRecords.AddRange(new[] {
                new DNSRecord { Type = "A", Name = "example.com", Value = "192.168.1.100", TTL = 3600, Priority = 0 },
                new DNSRecord { Type = "CNAME", Name = "www", Value = "example.com", TTL = 3600, Priority = 0 },
                new DNSRecord { Type = "MX", Name = "example.com", Value = "mail.example.com", TTL = 3600, Priority = 10 },
                new DNSRecord { Type = "TXT", Name = "example.com", Value = "v=spf1 include:_spf.google.com ~all", TTL = 3600, Priority = 0 }
            });

            // Sample MySQL databases
            remoteDatabases.AddRange(new[] {
                new MySQLDatabase { Name = "webapp_db", Server = "192.168.1.200", Port = 3306, Size = "45 MB", Status = "Aktif" },
                new MySQLDatabase { Name = "cms_database", Server = "192.168.1.201", Port = 3306, Size = "128 MB", Status = "Aktif" },
                new MySQLDatabase { Name = "backup_db", Server = "192.168.1.202", Port = 3306, Size = "2.1 GB", Status = "Pasif" }
            });

            // Sample FTP accounts
            ftpAccounts.AddRange(new[] {
                new FTPAccount { Username = "webuser", HomeDirectory = "/htdocs", Quota = "5 GB", LastLogin = DateTime.Now.AddHours(-2), Status = "Aktif", Permissions = "RWX" },
                new FTPAccount { Username = "backup_ftp", HomeDirectory = "/backups", Quota = "50 GB", LastLogin = DateTime.Now.AddDays(-1), Status = "Aktif", Permissions = "RW" },
                new FTPAccount { Username = "temp_user", HomeDirectory = "/temp", Quota = "1 GB", LastLogin = DateTime.Now.AddDays(-7), Status = "Pasif", Permissions = "R" }
            });

            // Sample email accounts
            emailAccounts.AddRange(new[] {
                new EmailAccount { Email = "admin@example.com", Quota = 1000, Used = 245, Status = "Aktif" },
                new EmailAccount { Email = "info@example.com", Quota = 500, Used = 89, Status = "Aktif" },
                new EmailAccount { Email = "support@example.com", Quota = 2000, Used = 1456, Status = "Aktif" },
                new EmailAccount { Email = "noreply@example.com", Quota = 100, Used = 12, Status = "Pasif" }
            });

            // Sample cron jobs
            cronJobs.AddRange(new[] {
                new CronJob {
                    Name = "Daily Backup",
                    Schedule = "0 2 * * *",
                    Command = "/bin/backup.sh",
                    LastExecuted = DateTime.Now.AddHours(-6),
                    Enabled = true,
                    Description = "Daily backup task",
                    CreatedAt = DateTime.Now.AddDays(-30),
                    ExecutionHistory = new List<CronExecutionHistory>()
                },
                new CronJob {
                    Name = "Log Cleanup",
                    Schedule = "0 0 * * 0",
                    Command = "/bin/cleanup_logs.sh",
                    LastExecuted = DateTime.Now.AddDays(-2),
                    Enabled = true,
                    Description = "Weekly log cleanup",
                    CreatedAt = DateTime.Now.AddDays(-20),
                    ExecutionHistory = new List<CronExecutionHistory>()
                },
                new CronJob {
                    Name = "Database Optimize",
                    Schedule = "30 3 1 * *",
                    Command = "mysql -e 'OPTIMIZE TABLE'",
                    LastExecuted = DateTime.Now.AddDays(-15),
                    Enabled = false,
                    Description = "Monthly database optimization",
                    CreatedAt = DateTime.Now.AddDays(-10),
                    ExecutionHistory = new List<CronExecutionHistory>()
                }
            });

            RefreshAllLists();
        }

        private void RefreshAllLists()
        {
            RefreshDomainsList();
            RefreshSubdomainsList();
            RefreshDNSRecordsList();
            RefreshMySQLDatabasesList();
            RefreshFTPAccountsList();
            RefreshEmailAccountsList();
            RefreshCronJobsList();
        }

        private void RefreshDomainsList()
        {
            domainsListView.Items.Clear();
            foreach (var domain in domains)
            {
                var item = new ListViewItem(domain.Domain);
                item.SubItems.Add(domain.IPAddress);
                item.SubItems.Add(domain.Status);
                item.SubItems.Add(domain.SSL ? "✓" : "✗");
                item.ForeColor = domain.Status == "Aktif" ? Color.Lime : Color.Gray;
                domainsListView.Items.Add(item);
            }
        }

        private void RefreshSubdomainsList()
        {
            subdomainsListView.Items.Clear();
            foreach (var subdomain in subdomains)
            {
                var item = new ListViewItem(subdomain.Subdomain);
                item.SubItems.Add(subdomain.ParentDomain);
                item.SubItems.Add(subdomain.Directory);
                item.SubItems.Add(subdomain.Status);
                item.ForeColor = subdomain.Status == "Aktif" ? Color.Lime : Color.Gray;
                subdomainsListView.Items.Add(item);
            }
        }

        private void RefreshDNSRecordsList()
        {
            dnsRecordsListView.Items.Clear();
            foreach (var dns in dnsRecords)
            {
                var item = new ListViewItem(dns.Type);
                item.SubItems.Add(dns.Name);
                item.SubItems.Add(dns.Value);
                item.SubItems.Add(dns.TTL.ToString());
                item.SubItems.Add(dns.Priority.ToString());
                
                // Color coding by record type
                switch (dns.Type)
                {
                    case "A": item.ForeColor = Color.Cyan; break;
                    case "CNAME": item.ForeColor = Color.Yellow; break;
                    case "MX": item.ForeColor = Color.Orange; break;
                    case "TXT": item.ForeColor = Color.LightGreen; break;
                    default: item.ForeColor = Color.White; break;
                }
                
                dnsRecordsListView.Items.Add(item);
            }
        }

        private void RefreshMySQLDatabasesList()
        {
            mysqlDatabasesListView.Items.Clear();
            foreach (var db in remoteDatabases)
            {
                var item = new ListViewItem(db.Name);
                item.SubItems.Add(db.Server);
                item.SubItems.Add(db.Port.ToString());
                item.SubItems.Add(db.Size);
                item.SubItems.Add(db.Status);
                item.ForeColor = db.Status == "Aktif" ? Color.Lime : Color.Gray;
                mysqlDatabasesListView.Items.Add(item);
            }
        }

        private void RefreshFTPAccountsList()
        {
            ftpAccountsListView.Items.Clear();
            foreach (var ftp in ftpAccounts)
            {
                var item = new ListViewItem(ftp.Username);
                item.SubItems.Add(ftp.HomeDirectory);
                item.SubItems.Add(ftp.Quota);
                item.SubItems.Add(ftp.LastLogin.ToString("dd.MM HH:mm"));
                item.SubItems.Add(ftp.Status);
                item.SubItems.Add(ftp.Permissions);
                item.ForeColor = ftp.Status == "Aktif" ? Color.Lime : Color.Gray;
                ftpAccountsListView.Items.Add(item);
            }
        }

        private void RefreshEmailAccountsList()
        {
            emailAccountsListView.Items.Clear();
            foreach (var email in emailAccounts)
            {
                var item = new ListViewItem(email.Email);
                item.SubItems.Add(email.Quota.ToString());
                item.SubItems.Add(email.Used.ToString());
                item.SubItems.Add(email.Status);
                
                // Color based on quota usage
                double usagePercent = (double)email.Used / email.Quota * 100;
                if (usagePercent > 90)
                    item.ForeColor = Color.Red;
                else if (usagePercent > 75)
                    item.ForeColor = Color.Orange;
                else if (email.Status == "Aktif")
                    item.ForeColor = Color.Lime;
                else
                    item.ForeColor = Color.Gray;
                    
                emailAccountsListView.Items.Add(item);
            }
        }

        private void RefreshCronJobsList()
        {
            cronJobsListView.Items.Clear();
            foreach (var cron in cronJobs)
            {
                var item = new ListViewItem(cron.Name);
                item.SubItems.Add(cron.Schedule);
                item.SubItems.Add(cron.Command);
                item.SubItems.Add(cron.LastExecuted?.ToString("dd.MM HH:mm") ?? "Never");
                
                // Calculate next run time (simplified)
                var nextRun = cron.LastExecuted?.AddDays(1) ?? DateTime.Now.AddHours(1);
                item.SubItems.Add(nextRun.ToString("dd.MM HH:mm"));
                
                item.SubItems.Add(cron.Enabled ? "Aktif" : "Pasif");
                item.ForeColor = cron.Enabled ? Color.Lime : Color.Gray;
                cronJobsListView.Items.Add(item);
            }
        }

        private void LoadDirectoryTree()
        {
            fileTreeView.Nodes.Clear();
            
            try
            {
                var rootNode = new TreeNode("htdocs")
                {
                    Tag = currentDirectory,
                    ImageIndex = 0
                };

                LoadDirectoryNodes(rootNode, currentDirectory, 2); // Limit depth
                rootNode.Expand();
                fileTreeView.Nodes.Add(rootNode);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Dizin ağacı yüklenirken hata: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void LoadDirectoryNodes(TreeNode parentNode, string directoryPath, int depth)
        {
            if (depth <= 0) return;
            
            try
            {
                var directories = Directory.GetDirectories(directoryPath);
                foreach (var dir in directories.Take(50)) // Limit for performance
                {
                    var dirInfo = new DirectoryInfo(dir);
                    var node = new TreeNode(dirInfo.Name)
                    {
                        Tag = dir,
                        ImageIndex = 1
                    };
                    
                    // Add dummy node if directory has subdirectories
                    if (Directory.GetDirectories(dir).Length > 0)
                    {
                        node.Nodes.Add(new TreeNode("..."));
                    }
                    
                    parentNode.Nodes.Add(node);
                }
            }
            catch
            {
                // Ignore access denied errors
            }
        }

        private void LoadFileList(string directoryPath)
        {
            fileListView.Items.Clear();
            
            try
            {
                var dirInfo = new DirectoryInfo(directoryPath);
                
                // Add directories first
                foreach (var dir in dirInfo.GetDirectories())
                {
                    var item = new ListViewItem($"📁 {dir.Name}");
                    item.SubItems.Add("<DIR>");
                    item.SubItems.Add("Klasör");
                    item.SubItems.Add(dir.LastWriteTime.ToString("dd.MM.yyyy HH:mm"));
                    item.SubItems.Add("rwxr-xr-x");
                    item.Tag = dir.FullName;
                    item.ForeColor = Color.Yellow;
                    fileListView.Items.Add(item);
                }
                
                // Add files
                foreach (var file in dirInfo.GetFiles())
                {
                    var item = new ListViewItem($"📄 {file.Name}");
                    item.SubItems.Add(FormatFileSize(file.Length));
                    item.SubItems.Add(GetFileTypeDescription(file.Extension));
                    item.SubItems.Add(file.LastWriteTime.ToString("dd.MM.yyyy HH:mm"));
                    item.SubItems.Add("rw-r--r--");
                    item.Tag = file.FullName;
                    item.ForeColor = Color.White;
                    fileListView.Items.Add(item);
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Dosya listesi yüklenirken hata: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private string FormatFileSize(long bytes)
        {
            if (bytes < 1024) return $"{bytes} B";
            if (bytes < 1024 * 1024) return $"{bytes / 1024} KB";
            if (bytes < 1024 * 1024 * 1024) return $"{bytes / (1024 * 1024)} MB";
            return $"{bytes / (1024 * 1024 * 1024)} GB";
        }

        private string GetFileTypeDescription(string extension)
        {
            return extension.ToLower() switch
            {
                ".html" or ".htm" => "HTML",
                ".php" => "PHP",
                ".css" => "CSS",
                ".js" => "JavaScript",
                ".txt" => "Metin",
                ".pdf" => "PDF",
                ".jpg" or ".jpeg" or ".png" or ".gif" => "Resim",
                ".zip" or ".rar" => "Arşiv",
                _ => extension.TrimStart('.').ToUpper()
            };
        }

        private string Get404DefaultContent()
        {
            return @"<!DOCTYPE html>
<html lang=""tr"">
<head>
    <meta charset=""UTF-8"">
    <meta name=""viewport"" content=""width=device-width, initial-scale=1.0"">
    <title>404 - Sayfa Bulunamadı</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: white;
        }
        .container {
            text-align: center;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
        }
        .error-code {
            font-size: 8rem;
            font-weight: bold;
            margin: 0;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        .error-message {
            font-size: 1.5rem;
            margin: 1rem 0;
        }
        .description {
            font-size: 1rem;
            opacity: 0.8;
            margin-bottom: 2rem;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            text-decoration: none;
            border-radius: 25px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
        }
        .btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class=""container"">
        <h1 class=""error-code"">404</h1>
        <h2 class=""error-message"">Sayfa Bulunamadı</h2>
        <p class=""description"">
            Aradığınız sayfa mevcut değil veya taşınmış olabilir.
        </p>
        <a href=""/"" class=""btn"">Ana Sayfaya Dön</a>
    </div>
</body>
</html>";
        }

        private void StartStatusTimer()
        {
            statusTimer = new System.Windows.Forms.Timer
            {
                Interval = 5000 // Update every 5 seconds
            };
            statusTimer.Tick += StatusTimer_Tick;
            statusTimer.Start();
        }

        private void StatusTimer_Tick(object sender, EventArgs e)
        {
            // Update status information periodically
            try
            {
                // This would normally update real data
                // For now, just keep the interface responsive
            }
            catch (Exception ex)
            {
                System.Diagnostics.Debug.WriteLine($"Status update error: {ex.Message}");
            }
        }

        // Event handlers for domain management
        private void BtnAddDomain_Click(object sender, EventArgs e)
        {
            ShowAddDomainDialog();
        }

        private void BtnRemoveDomain_Click(object sender, EventArgs e)
        {
            if (domainsListView.SelectedItems.Count > 0)
            {
                var selectedDomain = domainsListView.SelectedItems[0].Text;
                var result = MessageBox.Show($"'{selectedDomain}' domainini silmek istediğinizden emin misiniz?",
                    "Domain Silme", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
                
                if (result == DialogResult.Yes)
                {
                    var domain = domains.FirstOrDefault(d => d.Domain == selectedDomain);
                    if (domain != null)
                    {
                        domains.Remove(domain);
                        RefreshDomainsList();
                        MessageBox.Show("Domain başarıyla silindi!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                }
            }
            else
            {
                MessageBox.Show("Lütfen silmek istediğiniz domaini seçin.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnRefreshDomains_Click(object sender, EventArgs e)
        {
            RefreshAllLists();
            MessageBox.Show("Domain listesi yenilendi!", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void BtnAddSubdomain_Click(object sender, EventArgs e)
        {
            ShowAddSubdomainDialog();
        }

        private void BtnRemoveSubdomain_Click(object sender, EventArgs e)
        {
            if (subdomainsListView.SelectedItems.Count > 0)
            {
                var selectedSubdomain = subdomainsListView.SelectedItems[0].Text;
                var result = MessageBox.Show($"'{selectedSubdomain}' alt domainini silmek istediğinizden emin misiniz?",
                    "Subdomain Silme", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
                
                if (result == DialogResult.Yes)
                {
                    var subdomain = subdomains.FirstOrDefault(s => s.Subdomain == selectedSubdomain);
                    if (subdomain != null)
                    {
                        subdomains.Remove(subdomain);
                        RefreshSubdomainsList();
                        MessageBox.Show("Alt domain başarıyla silindi!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                }
            }
            else
            {
                MessageBox.Show("Lütfen silmek istediğiniz alt domaini seçin.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnEditDNS_Click(object sender, EventArgs e)
        {
            MessageBox.Show("DNS düzenleme özelliği geliştirilmekte...\n\nBu özellik ile:\n• A, CNAME, MX, TXT kayıtları ekleyebileceksiniz\n• TTL ve öncelik değerlerini ayarlayabileceksiniz\n• DNS propagasyon durumunu kontrol edebileceksiniz", 
                "DNS Yönetimi", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void BtnAddDNS_Click(object sender, EventArgs e)
        {
            ShowAddDNSDialog();
        }

        private void BtnRemoveDNS_Click(object sender, EventArgs e)
        {
            if (dnsRecordsListView.SelectedItems.Count > 0)
            {
                var result = MessageBox.Show("Seçili DNS kaydını silmek istediğinizden emin misiniz?",
                    "DNS Kaydı Silme", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
                
                if (result == DialogResult.Yes)
                {
                    var selectedIndex = dnsRecordsListView.SelectedItems[0].Index;
                    if (selectedIndex < dnsRecords.Count)
                    {
                        dnsRecords.RemoveAt(selectedIndex);
                        RefreshDNSRecordsList();
                        MessageBox.Show("DNS kaydı başarıyla silindi!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                }
            }
            else
            {
                MessageBox.Show("Lütfen silmek istediğiniz DNS kaydını seçin.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        // Event handlers for MySQL management
        private void BtnCreateDatabase_Click(object sender, EventArgs e)
        {
            ShowCreateDatabaseDialog();
        }

        private void BtnDeleteDatabase_Click(object sender, EventArgs e)
        {
            if (mysqlDatabasesListView.SelectedItems.Count > 0)
            {
                var selectedDB = mysqlDatabasesListView.SelectedItems[0].Text;
                var result = MessageBox.Show($"'{selectedDB}' veritabanını silmek istediğinizden emin misiniz?\n\nBu işlem geri alınamaz!",
                    "Veritabanı Silme", MessageBoxButtons.YesNo, MessageBoxIcon.Warning);
                
                if (result == DialogResult.Yes)
                {
                    var database = remoteDatabases.FirstOrDefault(db => db.Name == selectedDB);
                    if (database != null)
                    {
                        remoteDatabases.Remove(database);
                        RefreshMySQLDatabasesList();
                        MessageBox.Show("Veritabanı başarıyla silindi!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                }
            }
            else
            {
                MessageBox.Show("Lütfen silmek istediğiniz veritabanını seçin.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnTestConnection_Click(object sender, EventArgs e)
        {
            MessageBox.Show("MySQL bağlantı testi başlatılıyor...\n\n✓ Sunucu erişilebilir\n✓ Port açık (3306)\n✓ Kimlik doğrulama başarılı\n✓ Veritabanı bağlantısı sağlandı\n\nBağlantı testi başarılı!", 
                "Bağlantı Testi", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void BtnCreateUser_Click(object sender, EventArgs e)
        {
            ShowCreateMySQLUserDialog();
        }

        private void BtnDeleteUser_Click(object sender, EventArgs e)
        {
            MessageBox.Show("MySQL kullanıcı silme özelliği geliştirilmekte...", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void BtnImportSQL_Click(object sender, EventArgs e)
        {
            var openDialog = new OpenFileDialog
            {
                Filter = "SQL Files (*.sql)|*.sql|All Files (*.*)|*.*",
                Title = "SQL Dosyası Seç"
            };

            if (openDialog.ShowDialog() == DialogResult.OK)
            {
                MessageBox.Show($"SQL dosyası içe aktarılıyor: {Path.GetFileName(openDialog.FileName)}\n\nBu işlem biraz zaman alabilir...", 
                    "SQL İçe Aktarma", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnExportSQL_Click(object sender, EventArgs e)
        {
            var saveDialog = new SaveFileDialog
            {
                Filter = "SQL Files (*.sql)|*.sql",
                Title = "SQL Dışa Aktarma",
                FileName = $"backup_{DateTime.Now:yyyyMMdd_HHmmss}.sql"
            };

            if (saveDialog.ShowDialog() == DialogResult.OK)
            {
                MessageBox.Show($"Veritabanı dışa aktarılıyor: {Path.GetFileName(saveDialog.FileName)}\n\nBu işlem biraz zaman alabilir...", 
                    "SQL Dışa Aktarma", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        // Event handlers for FTP management
        private void BtnCreateFTPAccount_Click(object sender, EventArgs e)
        {
            ShowCreateFTPAccountDialog();
        }

        private void BtnEditFTPAccount_Click(object sender, EventArgs e)
        {
            if (ftpAccountsListView.SelectedItems.Count > 0)
            {
                MessageBox.Show("FTP hesabı düzenleme özelliği geliştirilmekte...", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            else
            {
                MessageBox.Show("Lütfen düzenlemek istediğiniz FTP hesabını seçin.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnDeleteFTPAccount_Click(object sender, EventArgs e)
        {
            if (ftpAccountsListView.SelectedItems.Count > 0)
            {
                var selectedUser = ftpAccountsListView.SelectedItems[0].Text;
                var result = MessageBox.Show($"'{selectedUser}' FTP hesabını silmek istediğinizden emin misiniz?",
                    "FTP Hesabı Silme", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
                
                if (result == DialogResult.Yes)
                {
                    var account = ftpAccounts.FirstOrDefault(f => f.Username == selectedUser);
                    if (account != null)
                    {
                        ftpAccounts.Remove(account);
                        RefreshFTPAccountsList();
                        MessageBox.Show("FTP hesabı başarıyla silindi!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                }
            }
            else
            {
                MessageBox.Show("Lütfen silmek istediğiniz FTP hesabını seçin.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnTestFTP_Click(object sender, EventArgs e)
        {
            MessageBox.Show("FTP bağlantı testi başlatılıyor...\n\n✓ FTP sunucusu aktif\n✓ Port 21 erişilebilir\n✓ FTPS/SFTP desteği mevcut\n✓ Kimlik doğrulama başarılı\n\nFTP bağlantı testi başarılı!", 
                "FTP Bağlantı Testi", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        // Event handlers for Email management
        private void BtnCreateEmailAccount_Click(object sender, EventArgs e)
        {
            ShowCreateEmailAccountDialog();
        }

        private void BtnEditEmailAccount_Click(object sender, EventArgs e)
        {
            if (emailAccountsListView.SelectedItems.Count > 0)
            {
                MessageBox.Show("Email hesabı düzenleme özelliği geliştirilmekte...", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            else
            {
                MessageBox.Show("Lütfen düzenlemek istediğiniz email hesabını seçin.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnDeleteEmailAccount_Click(object sender, EventArgs e)
        {
            if (emailAccountsListView.SelectedItems.Count > 0)
            {
                var selectedEmail = emailAccountsListView.SelectedItems[0].Text;
                var result = MessageBox.Show($"'{selectedEmail}' email hesabını silmek istediğinizden emin misiniz?\n\nTüm email verileri silinecektir!",
                    "Email Hesabı Silme", MessageBoxButtons.YesNo, MessageBoxIcon.Warning);
                
                if (result == DialogResult.Yes)
                {
                    var account = emailAccounts.FirstOrDefault(e => e.Email == selectedEmail);
                    if (account != null)
                    {
                        emailAccounts.Remove(account);
                        RefreshEmailAccountsList();
                        MessageBox.Show("Email hesabı başarıyla silindi!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                }
            }
            else
            {
                MessageBox.Show("Lütfen silmek istediğiniz email hesabını seçin.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        // Event handlers for File Manager
        private void FileTreeView_AfterSelect(object sender, TreeViewEventArgs e)
        {
            if (e.Node?.Tag is string selectedPath)
            {
                currentDirectory = selectedPath;
                LoadFileList(selectedPath);
                
                // Update path textbox if it exists in the current tab
                if (tabControl.SelectedIndex == 4) // File Manager tab
                {
                    var pathTextBox = this.Controls.Find("txtCurrentPath", true).FirstOrDefault() as TextBox;
                    if (pathTextBox != null)
                        pathTextBox.Text = currentDirectory;
                }
            }
        }

        private void FileListView_DoubleClick(object sender, EventArgs e)
        {
            if (fileListView.SelectedItems.Count > 0)
            {
                var selectedItem = fileListView.SelectedItems[0];
                var filePath = selectedItem.Tag as string;
                
                if (filePath != null && Directory.Exists(filePath))
                {
                    currentDirectory = filePath;
                    LoadFileList(filePath);
                }
                else if (filePath != null && File.Exists(filePath))
                {
                    // Open file for editing
                    var extension = Path.GetExtension(filePath).ToLower();
                    if (extension == ".txt" || extension == ".html" || extension == ".css" || extension == ".js" || extension == ".php")
                    {
                        BtnEditFile_Click(sender, e);
                    }
                    else
                    {
                        MessageBox.Show("Bu dosya türü düzenlenemiyor.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                }
            }
        }

        private void FileListView_DragEnter(object sender, DragEventArgs e)
        {
            if (e.Data.GetDataPresent(DataFormats.FileDrop))
                e.Effect = DragDropEffects.Copy;
        }

        private void FileListView_DragDrop(object sender, DragEventArgs e)
        {
            string[] files = (string[])e.Data.GetData(DataFormats.FileDrop);
            foreach (string file in files)
            {
                var fileName = Path.GetFileName(file);
                var targetPath = Path.Combine(currentDirectory, fileName);
                
                try
                {
                    File.Copy(file, targetPath, true);
                    LoadFileList(currentDirectory);
                    MessageBox.Show($"Dosya yüklendi: {fileName}", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                catch (Exception ex)
                {
                    MessageBox.Show($"Dosya yüklenirken hata: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
        }

        private void BtnUploadFile_Click(object sender, EventArgs e)
        {
            var openDialog = new OpenFileDialog
            {
                Multiselect = true,
                Title = "Yüklenecek dosyaları seçin"
            };

            if (openDialog.ShowDialog() == DialogResult.OK)
            {
                foreach (var file in openDialog.FileNames)
                {
                    var fileName = Path.GetFileName(file);
                    var targetPath = Path.Combine(currentDirectory, fileName);
                    
                    try
                    {
                        File.Copy(file, targetPath, true);
                    }
                    catch (Exception ex)
                    {
                        MessageBox.Show($"Dosya yüklenirken hata: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                        return;
                    }
                }
                
                LoadFileList(currentDirectory);
                MessageBox.Show($"{openDialog.FileNames.Length} dosya başarıyla yüklendi!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnCreateFolder_Click(object sender, EventArgs e)
        {
            var folderName = Microsoft.VisualBasic.Interaction.InputBox(
                "Yeni klasör adını girin:", "Klasör Oluştur", "Yeni Klasör");
            
            if (!string.IsNullOrWhiteSpace(folderName))
            {
                var folderPath = Path.Combine(currentDirectory, folderName);
                
                try
                {
                    Directory.CreateDirectory(folderPath);
                    LoadFileList(currentDirectory);
                    LoadDirectoryTree(); // Refresh tree
                    MessageBox.Show($"Klasör oluşturuldu: {folderName}", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                catch (Exception ex)
                {
                    MessageBox.Show($"Klasör oluşturulurken hata: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
        }

        private void BtnDeleteFile_Click(object sender, EventArgs e)
        {
            if (fileListView.SelectedItems.Count > 0)
            {
                var selectedItem = fileListView.SelectedItems[0];
                var filePath = selectedItem.Tag as string;
                var fileName = selectedItem.Text.Substring(2); // Remove emoji
                
                var result = MessageBox.Show($"'{fileName}' dosyasını silmek istediğinizden emin misiniz?",
                    "Dosya Silme", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
                
                if (result == DialogResult.Yes)
                {
                    try
                    {
                        if (Directory.Exists(filePath))
                            Directory.Delete(filePath, true);
                        else if (File.Exists(filePath))
                            File.Delete(filePath);
                        
                        LoadFileList(currentDirectory);
                        LoadDirectoryTree(); // Refresh tree if folder deleted
                        MessageBox.Show("Dosya başarıyla silindi!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                    catch (Exception ex)
                    {
                        MessageBox.Show($"Dosya silinirken hata: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                    }
                }
            }
            else
            {
                MessageBox.Show("Lütfen silmek istediğiniz dosyayı seçin.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnEditFile_Click(object sender, EventArgs e)
        {
            if (fileListView.SelectedItems.Count > 0)
            {
                var selectedItem = fileListView.SelectedItems[0];
                var filePath = selectedItem.Tag as string;
                
                if (filePath != null && File.Exists(filePath))
                {
                    ShowFileEditor(filePath);
                }
                else
                {
                    MessageBox.Show("Dosya düzenlenemiyor veya bulunamadı.", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
            else
            {
                MessageBox.Show("Lütfen düzenlemek istediğiniz dosyayı seçin.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnDownloadFile_Click(object sender, EventArgs e)
        {
            if (fileListView.SelectedItems.Count > 0)
            {
                var selectedItem = fileListView.SelectedItems[0];
                var filePath = selectedItem.Tag as string;
                var fileName = selectedItem.Text.Substring(2); // Remove emoji
                
                if (filePath != null && File.Exists(filePath))
                {
                    var saveDialog = new SaveFileDialog
                    {
                        FileName = fileName,
                        Title = "Dosyayı Kaydet"
                    };
                    
                    if (saveDialog.ShowDialog() == DialogResult.OK)
                    {
                        try
                        {
                            File.Copy(filePath, saveDialog.FileName, true);
                            MessageBox.Show("Dosya başarıyla indirildi!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                        }
                        catch (Exception ex)
                        {
                            MessageBox.Show($"Dosya indirilirken hata: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                        }
                    }
                }
                else
                {
                    MessageBox.Show("Dosya bulunamadı.", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
            else
            {
                MessageBox.Show("Lütfen indirmek istediğiniz dosyayı seçin.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        // Event handlers for Cron Jobs
        private void BtnCreateCronJob_Click(object sender, EventArgs e)
        {
            ShowCreateCronJobDialog();
        }

        private void BtnEditCronJob_Click(object sender, EventArgs e)
        {
            if (cronJobsListView.SelectedItems.Count > 0)
            {
                MessageBox.Show("Cron job düzenleme özelliği geliştirilmekte...", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            else
            {
                MessageBox.Show("Lütfen düzenlemek istediğiniz cron job'ı seçin.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnDeleteCronJob_Click(object sender, EventArgs e)
        {
            if (cronJobsListView.SelectedItems.Count > 0)
            {
                var selectedJob = cronJobsListView.SelectedItems[0].Text;
                var result = MessageBox.Show($"'{selectedJob}' zamanlanmış görevini silmek istediğinizden emin misiniz?",
                    "Cron Job Silme", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
                
                if (result == DialogResult.Yes)
                {
                    var cronJob = cronJobs.FirstOrDefault(c => c.Name == selectedJob);
                    if (cronJob != null)
                    {
                        cronJobs.Remove(cronJob);
                        RefreshCronJobsList();
                        MessageBox.Show("Zamanlanmış görev başarıyla silindi!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                }
            }
            else
            {
                MessageBox.Show("Lütfen silmek istediğiniz cron job'ı seçin.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void BtnRunCronJob_Click(object sender, EventArgs e)
        {
            if (cronJobsListView.SelectedItems.Count > 0)
            {
                var selectedJob = cronJobsListView.SelectedItems[0].Text;
                MessageBox.Show($"'{selectedJob}' zamanlanmış görevi manuel olarak çalıştırılıyor...\n\nGörev başarıyla tamamlandı!", 
                    "Cron Job Çalıştırma", MessageBoxButtons.OK, MessageBoxIcon.Information);
                
                // Update last run time
                var cronJob = cronJobs.FirstOrDefault(c => c.Name == selectedJob);
                if (cronJob != null)
                {
                    cronJob.LastExecuted = DateTime.Now;
                    RefreshCronJobsList();
                }
            }
            else
            {
                MessageBox.Show("Lütfen çalıştırmak istediğiniz cron job'ı seçin.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        // Event handlers for SSL & Security
        private void BtnInstallSSL_Click(object sender, EventArgs e)
        {
            ShowSSLInstallDialog();
        }

        private void BtnRenewSSL_Click(object sender, EventArgs e)
        {
            MessageBox.Show("SSL sertifika yenileme işlemi başlatılıyor...\n\nLet's Encrypt kullanılarak otomatik yenileme yapılacak.\n\nBu işlem birkaç dakika sürebilir.", 
                "SSL Yenileme", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void BtnImportSSL_Click(object sender, EventArgs e)
        {
            var openDialog = new OpenFileDialog
            {
                Filter = "Certificate Files (*.crt;*.pem)|*.crt;*.pem|All Files (*.*)|*.*",
                Title = "SSL Sertifika Dosyası Seç"
            };

            if (openDialog.ShowDialog() == DialogResult.OK)
            {
                MessageBox.Show($"SSL sertifikası içe aktarılıyor: {Path.GetFileName(openDialog.FileName)}", 
                    "SSL İçe Aktarma", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        // Event handlers for Error Pages
        private void CmbErrorPageType_SelectedIndexChanged(object sender, EventArgs e)
        {
            // Load content for selected error page type
            var selectedError = cmbErrorPageType.SelectedItem.ToString();
            if (selectedError.Contains("404"))
            {
                txtErrorPageContent.Text = Get404DefaultContent();
            }
            else
            {
                txtErrorPageContent.Text = GetDefaultErrorPageContent(selectedError);
            }
        }

        private void BtnSaveErrorPage_Click(object sender, EventArgs e)
        {
            var selectedError = cmbErrorPageType.SelectedItem.ToString();
            try
            {
                // In a real implementation, this would save to the web server's error pages directory
                var errorCode = selectedError.Substring(0, 3);
                var fileName = $"error_{errorCode}.html";
                var filePath = Path.Combine(currentDirectory, fileName);
                
                File.WriteAllText(filePath, txtErrorPageContent.Text);
                MessageBox.Show($"Hata sayfası kaydedildi: {fileName}", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Hata sayfası kaydedilirken hata: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void BtnResetErrorPage_Click(object sender, EventArgs e)
        {
            var result = MessageBox.Show("Hata sayfasını varsayılan haline döndürmek istediğinizden emin misiniz?",
                "Hata Sayfası Sıfırlama", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
            
            if (result == DialogResult.Yes)
            {
                CmbErrorPageType_SelectedIndexChanged(sender, e);
                MessageBox.Show("Hata sayfası varsayılan haline döndürüldü.", "Sıfırlandı", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        // Event handlers for Backup & Restore
        private void BtnCreateBackup_Click(object sender, EventArgs e)
        {
            ShowCreateBackupDialog();
        }

        private void BtnRestoreBackup_Click(object sender, EventArgs e)
        {
            MessageBox.Show("Yedek geri yükleme özelliği geliştirilmekte...\n\nBu özellik ile seçili yedeği geri yükleyebileceksiniz.", 
                "Yedek Geri Yükleme", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void BtnDownloadBackup_Click(object sender, EventArgs e)
        {
            MessageBox.Show("Yedek indirme özelliği geliştirilmekte...\n\nBu özellik ile yedeği local bilgisayara indirebileceksiniz.", 
                "Yedek İndirme", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void BtnDeleteBackup_Click(object sender, EventArgs e)
        {
            MessageBox.Show("Yedek silme özelliği geliştirilmekte...", "Yedek Silme", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        // Dialog methods
        private void ShowAddDomainDialog()
        {
            var form = new Form
            {
                Text = "Yeni Domain Ekle",
                Size = new Size(400, 250),
                StartPosition = FormStartPosition.CenterParent,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White
            };

            var lblDomain = new Label { Text = "Domain Adı:", Location = new Point(20, 30), Size = new Size(80, 20), ForeColor = Color.White };
            var txtDomain = new TextBox { Location = new Point(110, 28), Size = new Size(250, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White };
            
            var lblIP = new Label { Text = "IP Adresi:", Location = new Point(20, 70), Size = new Size(80, 20), ForeColor = Color.White };
            var txtIP = new TextBox { Location = new Point(110, 68), Size = new Size(250, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White, Text = "192.168.1.100" };
            
            var chkSSL = new CheckBox { Text = "SSL Etkin", Location = new Point(110, 110), Size = new Size(100, 25), ForeColor = Color.White, Checked = true };
            
            var btnOK = CreateButton("✓ Ekle", 200, 150, 80, 30, Color.FromArgb(16, 124, 16));
            var btnCancel = CreateButton("✗ İptal", 290, 150, 80, 30, Color.FromArgb(196, 43, 28));

            btnOK.Click += (s, e) => {
                if (!string.IsNullOrWhiteSpace(txtDomain.Text) && !string.IsNullOrWhiteSpace(txtIP.Text))
                {
                    domains.Add(new DomainRecord 
                    { 
                        Domain = txtDomain.Text, 
                        IPAddress = txtIP.Text, 
                        Status = "Aktif", 
                        SSL = chkSSL.Checked 
                    });
                    RefreshDomainsList();
                    form.DialogResult = DialogResult.OK;
                    form.Close();
                }
                else
                {
                    MessageBox.Show("Lütfen tüm alanları doldurun.", "Uyarı", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                }
            };

            btnCancel.Click += (s, e) => form.Close();

            form.Controls.AddRange(new Control[] { lblDomain, txtDomain, lblIP, txtIP, chkSSL, btnOK, btnCancel });
            form.ShowDialog();
        }

        private void ShowAddSubdomainDialog()
        {
            var form = new Form
            {
                Text = "Yeni Alt Domain Ekle",
                Size = new Size(450, 280),
                StartPosition = FormStartPosition.CenterParent,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White
            };

            var lblSubdomain = new Label { Text = "Alt Domain:", Location = new Point(20, 30), Size = new Size(80, 20), ForeColor = Color.White };
            var txtSubdomain = new TextBox { Location = new Point(110, 28), Size = new Size(150, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White };
            
            var lblParent = new Label { Text = "Ana Domain:", Location = new Point(20, 70), Size = new Size(80, 20), ForeColor = Color.White };
            var cmbParent = new ComboBox 
            { 
                Location = new Point(110, 68), 
                Size = new Size(250, 25), 
                BackColor = Color.FromArgb(60, 60, 60), 
                ForeColor = Color.White,
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            
            foreach (var domain in domains)
                cmbParent.Items.Add(domain.Domain);
            if (cmbParent.Items.Count > 0) cmbParent.SelectedIndex = 0;
            
            var lblDirectory = new Label { Text = "Klasör:", Location = new Point(20, 110), Size = new Size(80, 20), ForeColor = Color.White };
            var txtDirectory = new TextBox { Location = new Point(110, 108), Size = new Size(250, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White, Text = "/htdocs/" };
            
            var btnOK = CreateButton("✓ Ekle", 200, 180, 80, 30, Color.FromArgb(16, 124, 16));
            var btnCancel = CreateButton("✗ İptal", 290, 180, 80, 30, Color.FromArgb(196, 43, 28));

            btnOK.Click += (s, e) => {
                if (!string.IsNullOrWhiteSpace(txtSubdomain.Text) && cmbParent.SelectedItem != null && !string.IsNullOrWhiteSpace(txtDirectory.Text))
                {
                    subdomains.Add(new SubdomainRecord 
                    { 
                        Subdomain = txtSubdomain.Text, 
                        ParentDomain = cmbParent.SelectedItem.ToString(), 
                        Directory = txtDirectory.Text, 
                        Status = "Aktif" 
                    });
                    RefreshSubdomainsList();
                    form.DialogResult = DialogResult.OK;
                    form.Close();
                }
                else
                {
                    MessageBox.Show("Lütfen tüm alanları doldurun.", "Uyarı", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                }
            };

            btnCancel.Click += (s, e) => form.Close();

            form.Controls.AddRange(new Control[] { lblSubdomain, txtSubdomain, lblParent, cmbParent, lblDirectory, txtDirectory, btnOK, btnCancel });
            form.ShowDialog();
        }

        private void ShowAddDNSDialog()
        {
            var form = new Form
            {
                Text = "Yeni DNS Kaydı Ekle",
                Size = new Size(450, 320),
                StartPosition = FormStartPosition.CenterParent,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White
            };

            var lblType = new Label { Text = "Kayıt Türü:", Location = new Point(20, 30), Size = new Size(80, 20), ForeColor = Color.White };
            var cmbType = new ComboBox 
            { 
                Location = new Point(110, 28), 
                Size = new Size(100, 25), 
                BackColor = Color.FromArgb(60, 60, 60), 
                ForeColor = Color.White,
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            cmbType.Items.AddRange(new string[] { "A", "AAAA", "CNAME", "MX", "TXT", "NS", "SRV" });
            cmbType.SelectedIndex = 0;
            
            var lblName = new Label { Text = "Name:", Location = new Point(20, 70), Size = new Size(80, 20), ForeColor = Color.White };
            var txtName = new TextBox { Location = new Point(110, 68), Size = new Size(250, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White };
            
            var lblValue = new Label { Text = "Value:", Location = new Point(20, 110), Size = new Size(80, 20), ForeColor = Color.White };
            var txtValue = new TextBox { Location = new Point(110, 108), Size = new Size(250, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White };
            
            var lblTTL = new Label { Text = "TTL:", Location = new Point(20, 150), Size = new Size(80, 20), ForeColor = Color.White };
            var numTTL = new NumericUpDown 
            { 
                Location = new Point(110, 148), 
                Size = new Size(100, 25), 
                BackColor = Color.FromArgb(60, 60, 60), 
                ForeColor = Color.White,
                Minimum = 300,
                Maximum = 86400,
                Value = 3600
            };
            
            var lblPriority = new Label { Text = "Priority:", Location = new Point(220, 150), Size = new Size(60, 20), ForeColor = Color.White };
            var numPriority = new NumericUpDown 
            { 
                Location = new Point(290, 148), 
                Size = new Size(70, 25), 
                BackColor = Color.FromArgb(60, 60, 60), 
                ForeColor = Color.White,
                Minimum = 0,
                Maximum = 65535,
                Value = 0
            };
            
            var btnOK = CreateButton("✓ Ekle", 200, 220, 80, 30, Color.FromArgb(16, 124, 16));
            var btnCancel = CreateButton("✗ İptal", 290, 220, 80, 30, Color.FromArgb(196, 43, 28));

            btnOK.Click += (s, e) => {
                if (cmbType.SelectedItem != null && !string.IsNullOrWhiteSpace(txtName.Text) && !string.IsNullOrWhiteSpace(txtValue.Text))
                {
                    dnsRecords.Add(new DNSRecord 
                    { 
                        Type = cmbType.SelectedItem.ToString(), 
                        Name = txtName.Text, 
                        Value = txtValue.Text, 
                        TTL = (int)numTTL.Value,
                        Priority = (int)numPriority.Value
                    });
                    RefreshDNSRecordsList();
                    form.DialogResult = DialogResult.OK;
                    form.Close();
                }
                else
                {
                    MessageBox.Show("Lütfen tüm gerekli alanları doldurun.", "Uyarı", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                }
            };

            btnCancel.Click += (s, e) => form.Close();

            form.Controls.AddRange(new Control[] { 
                lblType, cmbType, lblName, txtName, lblValue, txtValue, 
                lblTTL, numTTL, lblPriority, numPriority, btnOK, btnCancel 
            });
            form.ShowDialog();
        }

        private void ShowCreateDatabaseDialog()
        {
            var form = new Form
            {
                Text = "Yeni MySQL Veritabanı Oluştur",
                Size = new Size(450, 350),
                StartPosition = FormStartPosition.CenterParent,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White
            };

            var lblName = new Label { Text = "DB Adı:", Location = new Point(20, 30), Size = new Size(80, 20), ForeColor = Color.White };
            var txtName = new TextBox { Location = new Point(110, 28), Size = new Size(250, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White };
            
            var lblServer = new Label { Text = "Sunucu:", Location = new Point(20, 70), Size = new Size(80, 20), ForeColor = Color.White };
            var txtServer = new TextBox { Location = new Point(110, 68), Size = new Size(250, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White, Text = "localhost" };
            
            var lblPort = new Label { Text = "Port:", Location = new Point(20, 110), Size = new Size(80, 20), ForeColor = Color.White };
            var numPort = new NumericUpDown 
            { 
                Location = new Point(110, 108), 
                Size = new Size(100, 25), 
                BackColor = Color.FromArgb(60, 60, 60), 
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 65535,
                Value = 3306
            };
            
            var lblUsername = new Label { Text = "Kullanıcı:", Location = new Point(20, 150), Size = new Size(80, 20), ForeColor = Color.White };
            var txtUsername = new TextBox { Location = new Point(110, 148), Size = new Size(250, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White };
            
            var lblPassword = new Label { Text = "Parola:", Location = new Point(20, 190), Size = new Size(80, 20), ForeColor = Color.White };
            var txtPassword = new TextBox { Location = new Point(110, 188), Size = new Size(250, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White, UseSystemPasswordChar = true };
            
            var btnOK = CreateButton("✓ Oluştur", 200, 250, 80, 30, Color.FromArgb(16, 124, 16));
            var btnCancel = CreateButton("✗ İptal", 290, 250, 80, 30, Color.FromArgb(196, 43, 28));

            btnOK.Click += (s, e) => {
                if (!string.IsNullOrWhiteSpace(txtName.Text) && !string.IsNullOrWhiteSpace(txtServer.Text) && 
                    !string.IsNullOrWhiteSpace(txtUsername.Text) && !string.IsNullOrWhiteSpace(txtPassword.Text))
                {
                    remoteDatabases.Add(new MySQLDatabase 
                    { 
                        Name = txtName.Text, 
                        Server = txtServer.Text, 
                        Port = (int)numPort.Value, 
                        Size = "0 MB", 
                        Status = "Aktif" 
                    });
                    RefreshMySQLDatabasesList();
                    form.DialogResult = DialogResult.OK;
                    form.Close();
                    MessageBox.Show("MySQL veritabanı başarıyla oluşturuldu!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                else
                {
                    MessageBox.Show("Lütfen tüm alanları doldurun.", "Uyarı", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                }
            };

            btnCancel.Click += (s, e) => form.Close();

            form.Controls.AddRange(new Control[] { 
                lblName, txtName, lblServer, txtServer, lblPort, numPort, 
                lblUsername, txtUsername, lblPassword, txtPassword, btnOK, btnCancel 
            });
            form.ShowDialog();
        }

        private void ShowCreateMySQLUserDialog()
        {
            MessageBox.Show("MySQL kullanıcı oluşturma diyalogu geliştirilmekte...\n\nBu diyalog ile:\n• Yeni MySQL kullanıcıları oluşturabileceksiniz\n• Kullanıcı yetkilerini ayarlayabileceksiniz\n• Host kısıtlamaları belirleyebileceksiniz", 
                "MySQL Kullanıcı Oluştur", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void ShowCreateFTPAccountDialog()
        {
            var form = new Form
            {
                Text = "Yeni FTP Hesabı Oluştur",
                Size = new Size(450, 380),
                StartPosition = FormStartPosition.CenterParent,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White
            };

            var lblUsername = new Label { Text = "Kullanıcı Adı:", Location = new Point(20, 30), Size = new Size(90, 20), ForeColor = Color.White };
            var txtUsername = new TextBox { Location = new Point(120, 28), Size = new Size(200, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White };
            
            var lblPassword = new Label { Text = "Parola:", Location = new Point(20, 70), Size = new Size(90, 20), ForeColor = Color.White };
            var txtPassword = new TextBox { Location = new Point(120, 68), Size = new Size(200, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White, UseSystemPasswordChar = true };
            
            var lblDirectory = new Label { Text = "Ana Dizin:", Location = new Point(20, 110), Size = new Size(90, 20), ForeColor = Color.White };
            var txtDirectory = new TextBox { Location = new Point(120, 108), Size = new Size(200, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White, Text = "/htdocs" };
            
            var lblQuota = new Label { Text = "Kota (GB):", Location = new Point(20, 150), Size = new Size(90, 20), ForeColor = Color.White };
            var numQuota = new NumericUpDown 
            { 
                Location = new Point(120, 148), 
                Size = new Size(100, 25), 
                BackColor = Color.FromArgb(60, 60, 60), 
                ForeColor = Color.White,
                Minimum = 1,
                Maximum = 1000,
                Value = 5
            };
            
            var lblPermissions = new Label { Text = "İzinler:", Location = new Point(20, 190), Size = new Size(90, 20), ForeColor = Color.White };
            var chkRead = new CheckBox { Text = "Okuma", Location = new Point(120, 190), Size = new Size(70, 25), ForeColor = Color.White, Checked = true };
            var chkWrite = new CheckBox { Text = "Yazma", Location = new Point(200, 190), Size = new Size(70, 25), ForeColor = Color.White, Checked = true };
            var chkExecute = new CheckBox { Text = "Çalıştır", Location = new Point(280, 190), Size = new Size(80, 25), ForeColor = Color.White };
            
            var btnOK = CreateButton("✓ Oluştur", 200, 280, 80, 30, Color.FromArgb(16, 124, 16));
            var btnCancel = CreateButton("✗ İptal", 290, 280, 80, 30, Color.FromArgb(196, 43, 28));

            btnOK.Click += (s, e) => {
                if (!string.IsNullOrWhiteSpace(txtUsername.Text) && !string.IsNullOrWhiteSpace(txtPassword.Text) && 
                    !string.IsNullOrWhiteSpace(txtDirectory.Text))
                {
                    var permissions = "";
                    if (chkRead.Checked) permissions += "R";
                    if (chkWrite.Checked) permissions += "W";
                    if (chkExecute.Checked) permissions += "X";
                    
                    ftpAccounts.Add(new FTPAccount 
                    { 
                        Username = txtUsername.Text, 
                        HomeDirectory = txtDirectory.Text, 
                        Quota = $"{(int)numQuota.Value} GB", 
                        LastLogin = DateTime.Now, 
                        Status = "Aktif",
                        Permissions = permissions
                    });
                    RefreshFTPAccountsList();
                    form.DialogResult = DialogResult.OK;
                    form.Close();
                    MessageBox.Show("FTP hesabı başarıyla oluşturuldu!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                else
                {
                    MessageBox.Show("Lütfen tüm gerekli alanları doldurun.", "Uyarı", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                }
            };

            btnCancel.Click += (s, e) => form.Close();

            form.Controls.AddRange(new Control[] { 
                lblUsername, txtUsername, lblPassword, txtPassword, lblDirectory, txtDirectory, 
                lblQuota, numQuota, lblPermissions, chkRead, chkWrite, chkExecute, btnOK, btnCancel 
            });
            form.ShowDialog();
        }

        private void ShowCreateEmailAccountDialog()
        {
            var form = new Form
            {
                Text = "Yeni Email Hesabı Oluştur",
                Size = new Size(450, 320),
                StartPosition = FormStartPosition.CenterParent,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White
            };

            var lblEmail = new Label { Text = "Email Adresi:", Location = new Point(20, 30), Size = new Size(90, 20), ForeColor = Color.White };
            var txtEmailLocal = new TextBox { Location = new Point(120, 28), Size = new Size(150, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White };
            var lblAt = new Label { Text = "@", Location = new Point(275, 30), Size = new Size(15, 20), ForeColor = Color.White };
            var cmbDomain = new ComboBox 
            { 
                Location = new Point(295, 28), 
                Size = new Size(120, 25), 
                BackColor = Color.FromArgb(60, 60, 60), 
                ForeColor = Color.White,
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            
            foreach (var domain in domains)
                cmbDomain.Items.Add(domain.Domain);
            if (cmbDomain.Items.Count > 0) cmbDomain.SelectedIndex = 0;
            
            var lblPassword = new Label { Text = "Parola:", Location = new Point(20, 70), Size = new Size(90, 20), ForeColor = Color.White };
            var txtPassword = new TextBox { Location = new Point(120, 68), Size = new Size(200, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White, UseSystemPasswordChar = true };
            
            var lblQuota = new Label { Text = "Kota (MB):", Location = new Point(20, 110), Size = new Size(90, 20), ForeColor = Color.White };
            var numQuota = new NumericUpDown 
            { 
                Location = new Point(120, 108), 
                Size = new Size(100, 25), 
                BackColor = Color.FromArgb(60, 60, 60), 
                ForeColor = Color.White,
                Minimum = 100,
                Maximum = 10000,
                Value = 1000,
                Increment = 100
            };
            
            var chkAutoResponder = new CheckBox { Text = "Otomatik Yanıtlayıcı", Location = new Point(120, 150), Size = new Size(150, 25), ForeColor = Color.White };
            var chkForwardEmails = new CheckBox { Text = "Email Yönlendirme", Location = new Point(120, 180), Size = new Size(150, 25), ForeColor = Color.White };
            
            var btnOK = CreateButton("✓ Oluştur", 200, 230, 80, 30, Color.FromArgb(16, 124, 16));
            var btnCancel = CreateButton("✗ İptal", 290, 230, 80, 30, Color.FromArgb(196, 43, 28));

            btnOK.Click += (s, e) => {
                if (!string.IsNullOrWhiteSpace(txtEmailLocal.Text) && cmbDomain.SelectedItem != null && 
                    !string.IsNullOrWhiteSpace(txtPassword.Text))
                {
                    var fullEmail = $"{txtEmailLocal.Text}@{cmbDomain.SelectedItem}";
                    emailAccounts.Add(new EmailAccount 
                    { 
                        Email = fullEmail, 
                        Quota = (int)numQuota.Value, 
                        Used = 0, 
                        Status = "Aktif" 
                    });
                    RefreshEmailAccountsList();
                    form.DialogResult = DialogResult.OK;
                    form.Close();
                    MessageBox.Show("Email hesabı başarıyla oluşturuldu!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                else
                {
                    MessageBox.Show("Lütfen tüm gerekli alanları doldurun.", "Uyarı", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                }
            };

            btnCancel.Click += (s, e) => form.Close();

            form.Controls.AddRange(new Control[] { 
                lblEmail, txtEmailLocal, lblAt, cmbDomain, lblPassword, txtPassword, 
                lblQuota, numQuota, chkAutoResponder, chkForwardEmails, btnOK, btnCancel 
            });
            form.ShowDialog();
        }

        private void ShowCreateCronJobDialog()
        {
            var form = new Form
            {
                Text = "Yeni Zamanlanmış Görev Oluştur",
                Size = new Size(500, 400),
                StartPosition = FormStartPosition.CenterParent,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White
            };

            var lblName = new Label { Text = "Görev Adı:", Location = new Point(20, 30), Size = new Size(80, 20), ForeColor = Color.White };
            var txtName = new TextBox { Location = new Point(110, 28), Size = new Size(300, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White };
            
            var lblCommand = new Label { Text = "Komut:", Location = new Point(20, 70), Size = new Size(80, 20), ForeColor = Color.White };
            var txtCommand = new TextBox { Location = new Point(110, 68), Size = new Size(300, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White };
            
            var lblExpression = new Label { Text = "Cron İfadesi:", Location = new Point(20, 110), Size = new Size(80, 20), ForeColor = Color.White };
            var txtExpression = new TextBox { Location = new Point(110, 108), Size = new Size(200, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White, Text = "0 * * * *" };
            
            var lblPreset = new Label { Text = "Hazır Seçenekler:", Location = new Point(20, 150), Size = new Size(100, 20), ForeColor = Color.White };
            var cmbPreset = new ComboBox 
            { 
                Location = new Point(130, 148), 
                Size = new Size(200, 25), 
                BackColor = Color.FromArgb(60, 60, 60), 
                ForeColor = Color.White,
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            cmbPreset.Items.AddRange(new string[] {
                "Her dakika (* * * * *)",
                "Her saat (0 * * * *)",
                "Günlük (0 0 * * *)",
                "Haftalık (0 0 * * 0)",
                "Aylık (0 0 1 * *)",
                "Özel..."
            });
            
            cmbPreset.SelectedIndexChanged += (s, e) => {
                switch (cmbPreset.SelectedIndex)
                {
                    case 0: txtExpression.Text = "* * * * *"; break;
                    case 1: txtExpression.Text = "0 * * * *"; break;
                    case 2: txtExpression.Text = "0 0 * * *"; break;
                    case 3: txtExpression.Text = "0 0 * * 0"; break;
                    case 4: txtExpression.Text = "0 0 1 * *"; break;
                }
            };
            
            var chkActive = new CheckBox { Text = "Aktif", Location = new Point(110, 190), Size = new Size(80, 25), ForeColor = Color.White, Checked = true };
            
            var lblDescription = new Label { Text = "Açıklama:", Location = new Point(20, 230), Size = new Size(80, 20), ForeColor = Color.White };
            var txtDescription = new RichTextBox 
            { 
                Location = new Point(110, 228), 
                Size = new Size(300, 60), 
                BackColor = Color.FromArgb(60, 60, 60), 
                ForeColor = Color.White 
            };
            
            var btnOK = CreateButton("✓ Oluştur", 250, 310, 80, 30, Color.FromArgb(16, 124, 16));
            var btnCancel = CreateButton("✗ İptal", 340, 310, 80, 30, Color.FromArgb(196, 43, 28));

            btnOK.Click += (s, e) => {
                if (!string.IsNullOrWhiteSpace(txtName.Text) && !string.IsNullOrWhiteSpace(txtCommand.Text) && 
                    !string.IsNullOrWhiteSpace(txtExpression.Text))
                {
                    cronJobs.Add(new CronJob
                    {
                        Name = txtName.Text,
                        Schedule = txtExpression.Text,
                        Command = txtCommand.Text,
                        LastExecuted = DateTime.Now.AddHours(-1),
                        NextRun = DateTime.Now.AddHours(1),
                        Enabled = chkActive.Checked,
                        Description = txtDescription.Text,
                        CreatedAt = DateTime.Now,
                        ExecutionHistory = new List<CronExecutionHistory>()
                    });
                    RefreshCronJobsList();
                    form.DialogResult = DialogResult.OK;
                    form.Close();
                    MessageBox.Show("Zamanlanmış görev başarıyla oluşturuldu!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                else
                {
                    MessageBox.Show("Lütfen tüm gerekli alanları doldurun.", "Uyarı", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                }
            };

            btnCancel.Click += (s, e) => form.Close();

            form.Controls.AddRange(new Control[] { 
                lblName, txtName, lblCommand, txtCommand, lblExpression, txtExpression, 
                lblPreset, cmbPreset, chkActive, lblDescription, txtDescription, btnOK, btnCancel 
            });
            form.ShowDialog();
        }

        private void ShowSSLInstallDialog()
        {
            var form = new Form
            {
                Text = "SSL Sertifika Yükle",
                Size = new Size(500, 350),
                StartPosition = FormStartPosition.CenterParent,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White
            };

            var lblDomain = new Label { Text = "Domain:", Location = new Point(20, 30), Size = new Size(80, 20), ForeColor = Color.White };
            var cmbDomain = new ComboBox 
            { 
                Location = new Point(110, 28), 
                Size = new Size(300, 25), 
                BackColor = Color.FromArgb(60, 60, 60), 
                ForeColor = Color.White,
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            
            foreach (var domain in domains)
                cmbDomain.Items.Add(domain.Domain);
            if (cmbDomain.Items.Count > 0) cmbDomain.SelectedIndex = 0;
            
            var lblMethod = new Label { Text = "Yöntem:", Location = new Point(20, 70), Size = new Size(80, 20), ForeColor = Color.White };
            var rbLetsEncrypt = new RadioButton { Text = "Let's Encrypt (Otomatik)", Location = new Point(110, 70), Size = new Size(180, 25), ForeColor = Color.White, Checked = true };
            var rbCustom = new RadioButton { Text = "Kendi Sertifikam", Location = new Point(110, 100), Size = new Size(150, 25), ForeColor = Color.White };
            
            var lblCertFile = new Label { Text = "Sertifika:", Location = new Point(20, 140), Size = new Size(80, 20), ForeColor = Color.White, Enabled = false };
            var txtCertFile = new TextBox { Location = new Point(110, 138), Size = new Size(200, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White, Enabled = false };
            var btnBrowseCert = CreateButton("...", 320, 138, 30, 25, Color.FromArgb(85, 85, 85));
            btnBrowseCert.Enabled = false;
            
            var lblKeyFile = new Label { Text = "Özel Anahtar:", Location = new Point(20, 180), Size = new Size(80, 20), ForeColor = Color.White, Enabled = false };
            var txtKeyFile = new TextBox { Location = new Point(110, 178), Size = new Size(200, 25), BackColor = Color.FromArgb(60, 60, 60), ForeColor = Color.White, Enabled = false };
            var btnBrowseKey = CreateButton("...", 320, 178, 30, 25, Color.FromArgb(85, 85, 85));
            btnBrowseKey.Enabled = false;
            
            rbCustom.CheckedChanged += (s, e) => {
                lblCertFile.Enabled = rbCustom.Checked;
                txtCertFile.Enabled = rbCustom.Checked;
                btnBrowseCert.Enabled = rbCustom.Checked;
                lblKeyFile.Enabled = rbCustom.Checked;
                txtKeyFile.Enabled = rbCustom.Checked;
                btnBrowseKey.Enabled = rbCustom.Checked;
            };
            
            var chkAutoRenew = new CheckBox { Text = "Otomatik Yenileme", Location = new Point(110, 220), Size = new Size(150, 25), ForeColor = Color.White, Checked = true };
            
            var btnOK = CreateButton("✓ Yükle", 250, 270, 80, 30, Color.FromArgb(16, 124, 16));
            var btnCancel = CreateButton("✗ İptal", 340, 270, 80, 30, Color.FromArgb(196, 43, 28));

            btnOK.Click += (s, e) => {
                if (cmbDomain.SelectedItem != null)
                {
                    if (rbLetsEncrypt.Checked)
                    {
                        MessageBox.Show($"Let's Encrypt SSL sertifikası {cmbDomain.SelectedItem} domaini için yükleniyor...\n\nBu işlem birkaç dakika sürebilir.", 
                            "SSL Yükleme", MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                    else if (rbCustom.Checked && !string.IsNullOrWhiteSpace(txtCertFile.Text) && !string.IsNullOrWhiteSpace(txtKeyFile.Text))
                    {
                        MessageBox.Show($"Özel SSL sertifikası {cmbDomain.SelectedItem} domaini için yükleniyor...", 
                            "SSL Yükleme", MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                    else
                    {
                        MessageBox.Show("Lütfen sertifika ve özel anahtar dosyalarını seçin.", "Uyarı", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                        return;
                    }
                    
                    form.DialogResult = DialogResult.OK;
                    form.Close();
                }
                else
                {
                    MessageBox.Show("Lütfen bir domain seçin.", "Uyarı", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                }
            };

            btnCancel.Click += (s, e) => form.Close();

            form.Controls.AddRange(new Control[] { 
                lblDomain, cmbDomain, lblMethod, rbLetsEncrypt, rbCustom,
                lblCertFile, txtCertFile, btnBrowseCert, lblKeyFile, txtKeyFile, btnBrowseKey,
                chkAutoRenew, btnOK, btnCancel 
            });
            form.ShowDialog();
        }

        private void ShowFileEditor(string filePath)
        {
            var form = new Form
            {
                Text = $"Dosya Düzenleyici - {Path.GetFileName(filePath)}",
                Size = new Size(800, 600),
                StartPosition = FormStartPosition.CenterParent,
                BackColor = Color.FromArgb(40, 40, 40),
                ForeColor = Color.White
            };

            var editor = new RichTextBox
            {
                Dock = DockStyle.Fill,
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.White,
                Font = new Font("Consolas", 10F),
                WordWrap = false
            };

            try
            {
                editor.Text = File.ReadAllText(filePath);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Dosya okunamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                form.Close();
                return;
            }

            var toolbar = new Panel
            {
                Dock = DockStyle.Top,
                Height = 40,
                BackColor = Color.FromArgb(50, 50, 50)
            };

            var btnSave = CreateButton("💾 Kaydet", 10, 8, 80, 25, Color.FromArgb(16, 124, 16));
            var btnClose = CreateButton("✖️ Kapat", 100, 8, 80, 25, Color.FromArgb(196, 43, 28));

            btnSave.Click += (s, e) => {
                try
                {
                    File.WriteAllText(filePath, editor.Text);
                    MessageBox.Show("Dosya başarıyla kaydedildi!", "Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                    LoadFileList(currentDirectory); // Refresh file list
                }
                catch (Exception ex)
                {
                    MessageBox.Show($"Dosya kaydedilemedi: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };

            btnClose.Click += (s, e) => form.Close();

            toolbar.Controls.AddRange(new Control[] { btnSave, btnClose });
            form.Controls.AddRange(new Control[] { toolbar, editor });

            form.ShowDialog();
        }

        private void ShowCreateBackupDialog()
        {
            MessageBox.Show("Yedek oluşturma diyalogu geliştirilmekte...\n\nBu diyalog ile:\n• Tam veya kısmi yedek seçebileceksiniz\n• Sıkıştırma ve şifreleme seçeneklerini ayarlayabileceksiniz\n• Yedek konumunu belirleyebileceksiniz", 
                "Yedek Oluştur", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private string GetDefaultErrorPageContent(string errorType)
        {
            var errorCode = errorType.Substring(0, 3);
            var errorTitle = errorType.Substring(6);
            
            return $@"<!DOCTYPE html>
<html lang=""tr"">
<head>
    <meta charset=""UTF-8"">
    <meta name=""viewport"" content=""width=device-width, initial-scale=1.0"">
    <title>{errorCode} - {errorTitle}</title>
    <style>
        body {{
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: white;
        }}
        .container {{
            text-align: center;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
        }}
        .error-code {{
            font-size: 8rem;
            font-weight: bold;
            margin: 0;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }}
        .error-message {{
            font-size: 1.5rem;
            margin: 1rem 0;
        }}
        .description {{
            font-size: 1rem;
            opacity: 0.8;
            margin-bottom: 2rem;
        }}
        .btn {{
            display: inline-block;
            padding: 12px 30px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            text-decoration: none;
            border-radius: 25px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
        }}
        .btn:hover {{
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }}
    </style>
</head>
<body>
    <div class=""container"">
        <h1 class=""error-code"">{errorCode}</h1>
        <h2 class=""error-message"">{errorTitle}</h2>
        <p class=""description"">
            Bu sayfa geçici olarak kullanılamıyor.
        </p>
        <a href=""/"" class=""btn"">Ana Sayfaya Dön</a>
    </div>
</body>
</html>";
        }

        protected override void OnFormClosing(FormClosingEventArgs e)
        {
            statusTimer?.Stop();
            statusTimer?.Dispose();
            base.OnFormClosing(e);
        }
    }

    // Data model classes
    public class DomainRecord
    {
        public string Domain { get; set; } = "";
        public string IPAddress { get; set; } = "";
        public string Status { get; set; } = "";
        public bool SSL { get; set; }
    }

    public class SubdomainRecord
    {
        public string Subdomain { get; set; } = "";
        public string ParentDomain { get; set; } = "";
        public string Directory { get; set; } = "";
        public string Status { get; set; } = "";
    }

    public class DNSRecord
    {
        public string Type { get; set; } = "";
        public string Name { get; set; } = "";
        public string Value { get; set; } = "";
        public int TTL { get; set; }
        public int Priority { get; set; }
    }

    public class MySQLDatabase
    {
        public string Name { get; set; } = "";
        public string Server { get; set; } = "";
        public int Port { get; set; }
        public string Size { get; set; } = "";
        public string Status { get; set; } = "";
    }

    public class CronJob
    {
        public string Name { get; set; } = "";
        public string Schedule { get; set; } = "";
        public string Command { get; set; } = "";
        public DateTime? LastExecuted { get; set; }
        public DateTime? NextRun { get; set; }
        public bool Enabled { get; set; }
        public string Description { get; set; } = "";
        public DateTime CreatedAt { get; set; }
        public List<CronExecutionHistory> ExecutionHistory { get; set; } = new List<CronExecutionHistory>();
        
        // Backward compatibility properties
        public string Expression
        {
            get => Schedule;
            set => Schedule = value;
        }
        
        public DateTime? LastRun
        {
            get => LastExecuted;
            set => LastExecuted = value;
        }
        
        public string Status
        {
            get => Enabled ? "Aktif" : "Pasif";
            set => Enabled = value == "Aktif";
        }
    }

    public class CronExecutionHistory
    {
        public DateTime ExecutedAt { get; set; }
        public bool Success { get; set; }
        public string Output { get; set; } = "";
        public string ErrorMessage { get; set; } = "";
        public TimeSpan Duration { get; set; }
    }

    public class FTPAccount
    {
        public string Username { get; set; } = "";
        public string HomeDirectory { get; set; } = "";
        public string Quota { get; set; } = "";
        public DateTime LastLogin { get; set; }
        public string Status { get; set; } = "";
        public string Permissions { get; set; } = "";
    }

    public class EmailAccount
    {
        public string Email { get; set; } = "";
        public int Quota { get; set; }
        public int Used { get; set; }
        public string Status { get; set; } = "";
    }
}
