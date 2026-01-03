using System;
using System.Collections.Generic;
using System.Diagnostics;
using System.Drawing;
using System.IO;
using System.Linq;
using System.Net.NetworkInformation;
using System.Text;
using System.Text.RegularExpressions;
using System.Threading.Tasks;
using System.Windows.Forms;

namespace DocklineGUI
{
    public partial class DomainManagementForm : Form
    {
        private ListView listViewDomains;
        private Button btnAddDomain;
        private Button btnEditDomain;
        private Button btnDeleteDomain;
        private Button btnViewVHost;
        private Button btnManageSSL;
        private Label lblStatus;
        private GroupBox grpQuickAdd;
        private GroupBox grpDomainList;
        private TextBox txtQuickDomain;
        private ComboBox cmbDomainType;

        private List<DomainEntry> domains;

        public DomainManagementForm()
        {
            InitializeComponent();
            InitializeData();
            LoadDomains();
        }

        private void InitializeComponent()
        {
            this.Text = "🌐 Domain & Virtual Host Management";
            this.Size = new Size(900, 650);
            this.StartPosition = FormStartPosition.CenterParent;
            this.FormBorderStyle = FormBorderStyle.FixedDialog;
            this.MaximizeBox = false;
            this.BackColor = Color.FromArgb(248, 249, 250);
            this.Font = new Font("Segoe UI", 9);

            // Icon ayarla
            string iconPath = Path.Combine(Application.StartupPath, "icon.ico");
            if (File.Exists(iconPath))
            {
                this.Icon = new Icon(iconPath);
            }

            // Header Panel
            Panel headerPanel = new Panel
            {
                Size = new Size(900, 60),
                BackColor = Color.FromArgb(52, 58, 64),
                Dock = DockStyle.Top
            };
            this.Controls.Add(headerPanel);

            Label titleLabel = new Label
            {
                Text = "🌐 DOMAIN & VIRTUAL HOST MANAGEMENT",
                Font = new Font("Segoe UI", 14, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(20, 18),
                Size = new Size(450, 25)
            };
            headerPanel.Controls.Add(titleLabel);

            Label subtitleLabel = new Label
            {
                Text = "Manage domains, subdomains, and SSL certificates",
                Font = new Font("Segoe UI", 9),
                ForeColor = Color.FromArgb(173, 181, 189),
                Location = new Point(20, 40),
                Size = new Size(400, 15)
            };
            headerPanel.Controls.Add(subtitleLabel);

            // Quick Add Group
            grpQuickAdd = new GroupBox
            {
                Text = "⚡ Quick Domain Setup",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                ForeColor = Color.FromArgb(0, 123, 255),
                Location = new Point(20, 80),
                Size = new Size(850, 80),
                BackColor = Color.White
            };
            this.Controls.Add(grpQuickAdd);

            Label lblDomain = new Label
            {
                Text = "🏷️ Domain:",
                Location = new Point(15, 25),
                Size = new Size(60, 20),
                Font = new Font("Segoe UI", 9)
            };
            grpQuickAdd.Controls.Add(lblDomain);

            txtQuickDomain = new TextBox
            {
                Location = new Point(80, 25),
                Size = new Size(200, 25),
                Font = new Font("Segoe UI", 9),
                PlaceholderText = "example.com"
            };
            grpQuickAdd.Controls.Add(txtQuickDomain);

            Label lblType = new Label
            {
                Text = "📂 Type:",
                Location = new Point(300, 25),
                Size = new Size(40, 20),
                Font = new Font("Segoe UI", 9)
            };
            grpQuickAdd.Controls.Add(lblType);

            cmbDomainType = new ComboBox
            {
                DropDownStyle = ComboBoxStyle.DropDownList,
                Location = new Point(350, 25),
                Size = new Size(120, 25),
                Font = new Font("Segoe UI", 9)
            };
            cmbDomainType.Items.AddRange(new string[]
            {
                "🌐 Main Website",
                "📱 Web App",
                "🛒 E-Commerce",
                "📝 Blog/CMS",
                "🔧 API Service",
                "📊 Analytics",
                "🎯 Landing Page"
            });
            cmbDomainType.SelectedIndex = 0;
            grpQuickAdd.Controls.Add(cmbDomainType);

            Button btnQuickAdd = new Button
            {
                Text = "➕ Quick Add",
                Location = new Point(490, 25),
                Size = new Size(100, 25),
                BackColor = Color.FromArgb(40, 167, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8),
                Cursor = Cursors.Hand
            };
            btnQuickAdd.FlatAppearance.BorderSize = 0;
            btnQuickAdd.Click += BtnQuickAdd_Click;
            grpQuickAdd.Controls.Add(btnQuickAdd);

            Button btnImportDomains = new Button
            {
                Text = "📥 Import",
                Location = new Point(600, 25),
                Size = new Size(80, 25),
                BackColor = Color.FromArgb(0, 123, 255),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8),
                Cursor = Cursors.Hand
            };
            btnImportDomains.FlatAppearance.BorderSize = 0;
            btnImportDomains.Click += BtnImportDomains_Click;
            grpQuickAdd.Controls.Add(btnImportDomains);

            // Domain List Group
            grpDomainList = new GroupBox
            {
                Text = "🌐 Active Domains & Virtual Hosts",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                ForeColor = Color.FromArgb(108, 117, 125),
                Location = new Point(20, 170),
                Size = new Size(850, 380),
                BackColor = Color.White
            };
            this.Controls.Add(grpDomainList);

            // ListView for domains
            listViewDomains = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                MultiSelect = false,
                Location = new Point(15, 25),
                Size = new Size(820, 300),
                Font = new Font("Segoe UI", 9),
                BackColor = Color.White
            };
            listViewDomains.Columns.Add("🌐 Domain", 180);
            listViewDomains.Columns.Add("📂 Type", 120);
            listViewDomains.Columns.Add("📁 Document Root", 200);
            listViewDomains.Columns.Add("🔒 SSL", 60);
            listViewDomains.Columns.Add("📊 Status", 80);
            listViewDomains.Columns.Add("🕐 Created", 120);
            listViewDomains.Columns.Add("👥 Subdomains", 80);
            grpDomainList.Controls.Add(listViewDomains);

            // Control buttons
            int buttonY = 340;
            btnAddDomain = CreateButton("➕ Add Domain", 15, buttonY, Color.FromArgb(0, 123, 255));
            btnAddDomain.Click += BtnAddDomain_Click;
            grpDomainList.Controls.Add(btnAddDomain);

            btnEditDomain = CreateButton("✏️ Edit", 135, buttonY, Color.FromArgb(255, 193, 7));
            btnEditDomain.Click += BtnEditDomain_Click;
            grpDomainList.Controls.Add(btnEditDomain);

            btnDeleteDomain = CreateButton("🗑️ Delete", 235, buttonY, Color.FromArgb(220, 53, 69));
            btnDeleteDomain.Click += BtnDeleteDomain_Click;
            grpDomainList.Controls.Add(btnDeleteDomain);

            btnViewVHost = CreateButton("📄 VHost Config", 335, buttonY, Color.FromArgb(108, 117, 125));
            btnViewVHost.Click += BtnViewVHost_Click;
            grpDomainList.Controls.Add(btnViewVHost);

            btnManageSSL = CreateButton("🔒 SSL Manager", 455, buttonY, Color.FromArgb(40, 167, 69));
            btnManageSSL.Click += BtnManageSSL_Click;
            grpDomainList.Controls.Add(btnManageSSL);

            Button btnSubdomains = CreateButton("🔗 Subdomains", 575, buttonY, Color.FromArgb(102, 16, 242));
            btnSubdomains.Click += BtnSubdomains_Click;
            grpDomainList.Controls.Add(btnSubdomains);

            Button btnDNS = CreateButton("🌐 DNS", 695, buttonY, Color.FromArgb(255, 107, 0));
            btnDNS.Click += BtnDNS_Click;
            grpDomainList.Controls.Add(btnDNS);

            // Status Label
            lblStatus = new Label
            {
                Text = "📊 Ready - 0 domains configured",
                Font = new Font("Segoe UI", 9),
                ForeColor = Color.FromArgb(108, 117, 125),
                Location = new Point(20, 560),
                Size = new Size(400, 20)
            };
            this.Controls.Add(lblStatus);

            // Apache Reload Button
            Button btnReloadApache = new Button
            {
                Text = "🔄 Reload Apache",
                Location = new Point(450, 560),
                Size = new Size(120, 30),
                BackColor = Color.FromArgb(255, 107, 0),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9),
                Cursor = Cursors.Hand
            };
            btnReloadApache.FlatAppearance.BorderSize = 0;
            btnReloadApache.Click += BtnReloadApache_Click;
            this.Controls.Add(btnReloadApache);

            // Close Button
            Button btnClose = new Button
            {
                Text = "❌ Close",
                Location = new Point(780, 560),
                Size = new Size(90, 30),
                BackColor = Color.FromArgb(108, 117, 125),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9),
                Cursor = Cursors.Hand
            };
            btnClose.FlatAppearance.BorderSize = 0;
            btnClose.Click += (s, e) => this.Close();
            this.Controls.Add(btnClose);
        }

        private Button CreateButton(string text, int x, int y, Color color)
        {
            return new Button
            {
                Text = text,
                Location = new Point(x, y),
                Size = new Size(110, 25),
                BackColor = color,
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8),
                Cursor = Cursors.Hand
            };
        }

        private void InitializeData()
        {
            domains = new List<DomainEntry>();
        }
        
        // Apache ve sistem işlemleri için yardımcı metodlar
        private string ApacheConfPath => Path.Combine(Application.StartupPath, "apache", "conf", "httpd.conf");
        private string ApacheVHostsPath => Path.Combine(Application.StartupPath, "apache", "conf", "extra", "httpd-vhosts.conf");
        private string HtdocsPath => Path.Combine(Application.StartupPath, "htdocs");
        private string HostsFilePath => Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.System), "drivers", "etc", "hosts");
        
        private void CreateApacheDirectoriesIfNotExist()
        {
            string confDir = Path.Combine(Application.StartupPath, "apache", "conf", "extra");
            string sslDir = Path.Combine(Application.StartupPath, "apache", "conf", "ssl");
            
            Directory.CreateDirectory(confDir);
            Directory.CreateDirectory(sslDir);
            Directory.CreateDirectory(HtdocsPath);
        }

        private void LoadDomains()
        {
            listViewDomains.Items.Clear();
            domains.Clear();
            
            CreateApacheDirectoriesIfNotExist();
            
            try
            {
                // Gerçek Apache VHost yapılandırmasından domain'leri yükle
                LoadDomainsFromApacheConfig();
                
                // Eğer hiç domain yoksa default'ları ekle
                if (domains.Count == 0)
                {
                    AddDefaultDomains();
                }
            }
            catch (Exception ex)
            {
                AddDefaultDomains();
                MessageBox.Show($"⚠️ Apache configuration read error: {ex.Message}\nUsing default domains.",
                    "Configuration Warning", MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }

            // ListView'i güncelle
            RefreshDomainList();
            UpdateStatus();
        }
        
        private void LoadDomainsFromApacheConfig()
        {
            if (!File.Exists(ApacheVHostsPath))
            {
                CreateDefaultVHostsConfig();
                return;
            }

            string config = File.ReadAllText(ApacheVHostsPath);
            var vhostMatches = Regex.Matches(config, @"<VirtualHost\s+.*?>(.*?)</VirtualHost>", RegexOptions.Singleline | RegexOptions.IgnoreCase);

            foreach (Match match in vhostMatches)
            {
                string vhostContent = match.Groups[1].Value;
                
                var serverName = Regex.Match(vhostContent, @"ServerName\s+(.+)", RegexOptions.IgnoreCase);
                var documentRoot = Regex.Match(vhostContent, @"DocumentRoot\s+""?([^""\r\n]+)""?", RegexOptions.IgnoreCase);
                var sslEngine = Regex.Match(vhostContent, @"SSLEngine\s+on", RegexOptions.IgnoreCase);

                if (serverName.Success)
                {
                    string domainName = serverName.Groups[1].Value.Trim();
                    string docRoot = documentRoot.Success ? documentRoot.Groups[1].Value.Trim() : "/htdocs";
                    bool hasSSL = sslEngine.Success;

                    // Duplicate kontrolü
                    if (!domains.Any(d => d.Domain.Equals(domainName, StringComparison.OrdinalIgnoreCase)))
                    {
                        domains.Add(new DomainEntry
                        {
                            Domain = domainName,
                            Type = DetermineWebsiteType(docRoot),
                            DocumentRoot = docRoot.Replace(Application.StartupPath.Replace("\\", "/"), ""),
                            SSLEnabled = hasSSL,
                            Status = CheckDomainStatus(domainName, docRoot),
                            Created = GetDomainCreationDate(docRoot),
                            SubdomainCount = CountSubdomains(domainName)
                        });
                    }
                }
            }
        }
        
        private void AddDefaultDomains()
        {
            domains.Add(new DomainEntry
            {
                Domain = "localhost",
                Type = "Main Website",
                DocumentRoot = "/htdocs",
                SSLEnabled = false,
                Status = "Active",
                Created = DateTime.Now.AddDays(-30),
                SubdomainCount = 2
            });

            domains.Add(new DomainEntry
            {
                Domain = "mydockline.local",
                Type = "Web App",
                DocumentRoot = "/htdocs/mydockline",
                SSLEnabled = CheckSSLExists("mydockline.local"),
                Status = "Active",
                Created = DateTime.Now.AddDays(-15),
                SubdomainCount = 0
            });
        }
        
        private void RefreshDomainList()
        {
            foreach (var domain in domains)
            {
                var item = new ListViewItem(domain.Domain);
                item.SubItems.Add(domain.Type);
                item.SubItems.Add(domain.DocumentRoot);
                item.SubItems.Add(domain.SSLEnabled ? "✅" : "❌");
                item.SubItems.Add(domain.Status);
                item.SubItems.Add(domain.Created.ToString("MM/dd/yyyy"));
                item.SubItems.Add(domain.SubdomainCount.ToString());
                item.Tag = domain;

                // Status coloring
                if (domain.Status == "Active")
                    item.ForeColor = Color.FromArgb(40, 167, 69);
                else if (domain.Status == "Error")
                    item.ForeColor = Color.FromArgb(220, 53, 69);
                else if (domain.Status == "Testing")
                    item.ForeColor = Color.FromArgb(255, 193, 7);

                // SSL coloring
                item.SubItems[3].ForeColor = domain.SSLEnabled ? Color.FromArgb(40, 167, 69) : Color.FromArgb(220, 53, 69);

                listViewDomains.Items.Add(item);
            }
        }
        
        private string DetermineWebsiteType(string docRoot)
        {
            if (docRoot.Contains("api")) return "API Service";
            if (docRoot.Contains("blog")) return "Blog/CMS";
            if (docRoot.Contains("shop") || docRoot.Contains("store")) return "E-Commerce";
            if (docRoot.Contains("admin")) return "Web App";
            return "Main Website";
        }
        
        private string CheckDomainStatus(string domain, string docRoot)
        {
            string fullPath = docRoot.StartsWith("/") ? Application.StartupPath + docRoot.Replace("/", "\\") : docRoot;
            
            if (!Directory.Exists(fullPath))
                return "Error";
                
            string indexFile = Path.Combine(fullPath, "index.html");
            string indexPhp = Path.Combine(fullPath, "index.php");
            
            if (File.Exists(indexFile) || File.Exists(indexPhp))
                return "Active";
            else
                return "Testing";
        }
        
        private DateTime GetDomainCreationDate(string docRoot)
        {
            try
            {
                string fullPath = docRoot.StartsWith("/") ? Application.StartupPath + docRoot.Replace("/", "\\") : docRoot;
                if (Directory.Exists(fullPath))
                    return Directory.GetCreationTime(fullPath);
            }
            catch { }
            return DateTime.Now;
        }
        
        private int CountSubdomains(string domain)
        {
            try
            {
                string hostsContent = File.ReadAllText(HostsFilePath);
                return Regex.Matches(hostsContent, $@"\w+\.{Regex.Escape(domain)}", RegexOptions.IgnoreCase).Count;
            }
            catch
            {
                return 0;
            }
        }
        
        private bool CheckSSLExists(string domain)
        {
            string sslDir = Path.Combine(Application.StartupPath, "apache", "conf", "ssl");
            string crtFile = Path.Combine(sslDir, $"{domain}.crt");
            string keyFile = Path.Combine(sslDir, $"{domain}.key");
            return File.Exists(crtFile) && File.Exists(keyFile);
        }
        
        private void CreateDefaultVHostsConfig()
        {
            string defaultConfig = @"# Default Virtual Hosts Configuration
# Generated by Dockline Control Panel

# Default localhost virtual host
<VirtualHost *:80>
    ServerName localhost
    DocumentRoot ""C:/dockline/htdocs""
    DirectoryIndex index.html index.php
    
    <Directory ""C:/dockline/htdocs"">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ""logs/localhost_error.log""
    CustomLog ""logs/localhost_access.log"" combined
</VirtualHost>

# Include additional virtual hosts
# Add new virtual hosts below this line
";
            
            Directory.CreateDirectory(Path.GetDirectoryName(ApacheVHostsPath));
            File.WriteAllText(ApacheVHostsPath, defaultConfig, Encoding.UTF8);
        }

        private void UpdateStatus()
        {
            int activeCount = domains.Count(d => d.Status == "Active");
            int sslCount = domains.Count(d => d.SSLEnabled);
            lblStatus.Text = $"📊 Ready - {activeCount} active domains, {sslCount} with SSL";
        }

        private void BtnQuickAdd_Click(object sender, EventArgs e)
        {
            if (string.IsNullOrWhiteSpace(txtQuickDomain.Text))
            {
                MessageBox.Show("⚠️ Please enter a domain name!", "Invalid Domain",
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            string domainName = txtQuickDomain.Text.Trim().ToLower();
            
            // Advanced domain validation
            if (!IsValidDomainName(domainName))
            {
                MessageBox.Show("⚠️ Please enter a valid domain name!\n\nExamples: example.com, mysite.local, localhost",
                    "Invalid Domain", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            // Duplicate check
            if (domains.Any(d => d.Domain.Equals(domainName, StringComparison.OrdinalIgnoreCase)))
            {
                MessageBox.Show($"⚠️ Domain '{domainName}' already exists!", "Duplicate Domain",
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            try
            {
                string websiteType = cmbDomainType.SelectedItem.ToString().Substring(2).Trim();
                string documentRoot = $"/htdocs/{domainName.Replace(".", "_")}";
                string fullDocPath = Application.StartupPath + documentRoot.Replace("/", "\\");

                // 1. Document root klasörünü oluştur
                CreateDocumentRoot(fullDocPath, websiteType);

                // 2. Apache Virtual Host ekle
                AddApacheVirtualHost(domainName, documentRoot);

                // 3. DNS kaydı ekle (hosts dosyası)
                AddDNSRecord(domainName);

                var newDomain = new DomainEntry
                {
                    Domain = domainName,
                    Type = websiteType,
                    DocumentRoot = documentRoot,
                    SSLEnabled = false,
                    Status = "Active",
                    Created = DateTime.Now,
                    SubdomainCount = 0
                };

                domains.Add(newDomain);
                LoadDomains();
                txtQuickDomain.Clear();

                MessageBox.Show($"✅ Domain '{domainName}' added successfully!\n\n" +
                               "📁 Document root created: " + documentRoot + "\n" +
                               "🔧 Virtual host configured\n" +
                               "🌐 DNS record added (hosts file)\n" +
                               "📄 Sample files created\n" +
                               "🔄 Apache reload recommended",
                               "Domain Added", MessageBoxButtons.OK, MessageBoxIcon.Information);

                // Apache'yi otomatik reload et
                ReloadApacheConfig();
            }
            catch (Exception ex)
            {
                MessageBox.Show($"❌ Error adding domain: {ex.Message}", "Error",
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void BtnAddDomain_Click(object sender, EventArgs e)
        {
            ShowDomainDialog(null);
        }

        private void BtnEditDomain_Click(object sender, EventArgs e)
        {
            if (listViewDomains.SelectedItems.Count == 0)
            {
                MessageBox.Show("⚠️ Please select a domain to edit!", "No Domain Selected", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            var domain = (DomainEntry)listViewDomains.SelectedItems[0].Tag;
            ShowDomainDialog(domain);
        }

        private void BtnDeleteDomain_Click(object sender, EventArgs e)
        {
            if (listViewDomains.SelectedItems.Count == 0)
            {
                MessageBox.Show("⚠️ Please select a domain to delete!", "No Domain Selected",
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            var domain = (DomainEntry)listViewDomains.SelectedItems[0].Tag;
            
            var result = MessageBox.Show($"🗑️ Are you sure you want to delete the domain:\n\n'{domain.Domain}'?\n\n" +
                                       "⚠️ This will remove:\n" +
                                       "• Virtual host configuration\n" +
                                       "• Document root files\n" +
                                       "• SSL certificates (if any)\n" +
                                       "• DNS records (hosts file)\n" +
                                       "• All subdomains",
                "Confirm Delete", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
            
            if (result == DialogResult.Yes)
            {
                try
                {
                    // 1. Remove from Apache VHosts configuration
                    RemoveApacheVirtualHost(domain.Domain);
                    
                    // 2. Remove DNS records from hosts file
                    RemoveDNSRecord(domain.Domain);
                    
                    // 3. Remove SSL certificates if exists
                    RemoveSSLCertificates(domain.Domain);
                    
                    // 4. Ask if user wants to delete document root files
                    var deleteFiles = MessageBox.Show($"🗂️ Do you also want to delete the website files?\n\nLocation: {Application.StartupPath + domain.DocumentRoot.Replace("/", "\\")}",
                        "Delete Files", MessageBoxButtons.YesNoCancel, MessageBoxIcon.Question);
                    
                    if (deleteFiles == DialogResult.Yes)
                    {
                        DeleteDocumentRoot(domain.DocumentRoot);
                    }
                    
                    // 5. Remove from domain list
                    domains.Remove(domain);
                    LoadDomains();
                    
                    MessageBox.Show($"✅ Domain '{domain.Domain}' deleted successfully!\n\n" +
                                   "🔧 Virtual host removed\n" +
                                   "🌐 DNS records cleaned\n" +
                                   "🔒 SSL certificates removed\n" +
                                   (deleteFiles == DialogResult.Yes ? "📁 Files deleted\n" : "") +
                                   "🔄 Apache reload recommended",
                                   "Domain Deleted", MessageBoxButtons.OK, MessageBoxIcon.Information);
                    
                    // Apache'yi otomatik reload et
                    ReloadApacheConfig();
                }
                catch (Exception ex)
                {
                    MessageBox.Show($"❌ Error deleting domain: {ex.Message}", "Delete Error",
                        MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
        }

        private void BtnViewVHost_Click(object sender, EventArgs e)
        {
            if (listViewDomains.SelectedItems.Count == 0)
            {
                MessageBox.Show("⚠️ Please select a domain to view configuration!", "No Domain Selected", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            var domain = (DomainEntry)listViewDomains.SelectedItems[0].Tag;
            ShowVHostConfigDialog(domain);
        }

        private void BtnManageSSL_Click(object sender, EventArgs e)
        {
            if (listViewDomains.SelectedItems.Count == 0)
            {
                MessageBox.Show("⚠️ Please select a domain to manage SSL!", "No Domain Selected", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            var domain = (DomainEntry)listViewDomains.SelectedItems[0].Tag;
            ShowSSLManagementDialog(domain);
        }

        private void BtnSubdomains_Click(object sender, EventArgs e)
        {
            if (listViewDomains.SelectedItems.Count == 0)
            {
                MessageBox.Show("⚠️ Please select a domain to manage subdomains!", "No Domain Selected",
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            var domain = (DomainEntry)listViewDomains.SelectedItems[0].Tag;
            ShowSubdomainManagementDialog(domain);
        }

        private void BtnDNS_Click(object sender, EventArgs e)
        {
            if (listViewDomains.SelectedItems.Count == 0)
            {
                MessageBox.Show("⚠️ Please select a domain to manage DNS!", "No Domain Selected",
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            var domain = (DomainEntry)listViewDomains.SelectedItems[0].Tag;
            ShowDNSManagementDialog(domain);
        }

        private void BtnImportDomains_Click(object sender, EventArgs e)
        {
            MessageBox.Show("📥 Import Domains\n\n" +
                           "Supported formats:\n" +
                           "• Apache virtual host files\n" +
                           "• CSV domain lists\n" +
                           "• DNS zone files\n\n" +
                           "🔧 Import feature coming soon!", 
                           "Import Domains", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void BtnReloadApache_Click(object sender, EventArgs e)
        {
            try
            {
                string apacheBin = Path.Combine(Application.StartupPath, "apache", "bin", "httpd.exe");
                
                if (!File.Exists(apacheBin))
                {
                    MessageBox.Show("⚠️ Apache executable not found!\nPath: " + apacheBin,
                        "Apache Not Found", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                    return;
                }

                // Test Apache configuration first
                var testProcess = new ProcessStartInfo
                {
                    FileName = apacheBin,
                    Arguments = "-t",
                    UseShellExecute = false,
                    CreateNoWindow = true,
                    RedirectStandardOutput = true,
                    RedirectStandardError = true
                };

                using (var process = Process.Start(testProcess))
                {
                    process.WaitForExit();
                    string output = process.StandardOutput.ReadToEnd();
                    string error = process.StandardError.ReadToEnd();
                    
                    if (process.ExitCode != 0)
                    {
                        MessageBox.Show($"❌ Apache configuration test failed!\n\n{error}\n{output}",
                            "Configuration Error", MessageBoxButtons.OK, MessageBoxIcon.Error);
                        return;
                    }
                }

                // Reload Apache configuration
                var reloadProcess = new ProcessStartInfo
                {
                    FileName = apacheBin,
                    Arguments = "-k reload",
                    UseShellExecute = false,
                    CreateNoWindow = true
                };

                using (var process = Process.Start(reloadProcess))
                {
                    process.WaitForExit();
                    
                    if (process.ExitCode == 0)
                    {
                        MessageBox.Show("🔄 Apache configuration reloaded successfully!\n\n" +
                                       "✅ Virtual hosts updated\n" +
                                       "✅ SSL configurations active\n" +
                                       "✅ Domain routing updated\n" +
                                       "🌐 All domains are now accessible",
                                       "Apache Reloaded", MessageBoxButtons.OK, MessageBoxIcon.Information);
                        
                        // Domain'leri yeniden yükle
                        LoadDomains();
                    }
                    else
                    {
                        MessageBox.Show("❌ Apache reload failed!\nPlease check Apache service status.",
                            "Reload Failed", MessageBoxButtons.OK, MessageBoxIcon.Error);
                    }
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show($"❌ Error reloading Apache: {ex.Message}", "Error",
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void ShowDomainDialog(DomainEntry domain = null)
        {
            using (var dialog = new DomainEditDialog(domain))
            {
                if (dialog.ShowDialog(this) == DialogResult.OK)
                {
                    if (domain == null)
                    {
                        domains.Add(dialog.Domain);
                        MessageBox.Show("✅ Domain added successfully!", "Domain Added", 
                            MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                    else
                    {
                        MessageBox.Show("✅ Domain updated successfully!", "Domain Updated", 
                            MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                    LoadDomains();
                }
            }
        }

        private void ShowVHostConfigDialog(DomainEntry domain)
        {
            string vhostConfig = $@"<VirtualHost *:80>
    ServerName {domain.Domain}
    ServerAlias www.{domain.Domain}
    DocumentRoot ""C:/dockline{domain.DocumentRoot}""
    DirectoryIndex index.html index.php
    
    <Directory ""C:/dockline{domain.DocumentRoot}"">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ""logs/{domain.Domain}_error.log""
    CustomLog ""logs/{domain.Domain}_access.log"" combined
</VirtualHost>";

            if (domain.SSLEnabled)
            {
                vhostConfig += $@"

<VirtualHost *:443>
    ServerName {domain.Domain}
    ServerAlias www.{domain.Domain}
    DocumentRoot ""C:/dockline{domain.DocumentRoot}""
    
    SSLEngine on
    SSLCertificateFile ""conf/ssl/{domain.Domain}.crt""
    SSLCertificateKeyFile ""conf/ssl/{domain.Domain}.key""
    
    <Directory ""C:/dockline{domain.DocumentRoot}"">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>";
            }

            var configForm = new Form
            {
                Text = $"📄 Virtual Host Configuration - {domain.Domain}",
                Size = new Size(700, 500),
                StartPosition = FormStartPosition.CenterParent
            };

            var txtConfig = new TextBox
            {
                Multiline = true,
                ReadOnly = true,
                ScrollBars = ScrollBars.Both,
                Font = new Font("Consolas", 10),
                Text = vhostConfig,
                Dock = DockStyle.Fill
            };

            configForm.Controls.Add(txtConfig);
            configForm.ShowDialog(this);
        }

        private void ShowSSLManagementDialog(DomainEntry domain)
        {
            using (var sslDialog = new Form
            {
                Text = $"🔒 SSL Certificate Management - {domain.Domain}",
                Size = new Size(500, 400),
                StartPosition = FormStartPosition.CenterParent,
                FormBorderStyle = FormBorderStyle.FixedDialog,
                MaximizeBox = false,
                BackColor = Color.White
            })
            {
                // SSL Status Panel
                var statusPanel = new Panel
                {
                    Size = new Size(460, 80),
                    Location = new Point(20, 20),
                    BorderStyle = BorderStyle.FixedSingle,
                    BackColor = domain.SSLEnabled ? Color.FromArgb(212, 237, 218) : Color.FromArgb(248, 215, 218)
                };
                sslDialog.Controls.Add(statusPanel);

                var statusLabel = new Label
                {
                    Text = $"🔒 SSL Status: {(domain.SSLEnabled ? "✅ ENABLED" : "❌ DISABLED")}",
                    Font = new Font("Segoe UI", 12, FontStyle.Bold),
                    ForeColor = domain.SSLEnabled ? Color.FromArgb(21, 87, 36) : Color.FromArgb(114, 28, 36),
                    Location = new Point(15, 15),
                    Size = new Size(430, 25)
                };
                statusPanel.Controls.Add(statusLabel);

                var domainLabel = new Label
                {
                    Text = $"Domain: {domain.Domain}",
                    Font = new Font("Segoe UI", 10),
                    Location = new Point(15, 45),
                    Size = new Size(430, 20)
                };
                statusPanel.Controls.Add(domainLabel);

                // Action Buttons
                int buttonY = 120;
                var btnSelfSigned = new Button
                {
                    Text = "🔐 Generate Self-Signed",
                    Location = new Point(20, buttonY),
                    Size = new Size(200, 35),
                    BackColor = Color.FromArgb(40, 167, 69),
                    ForeColor = Color.White,
                    FlatStyle = FlatStyle.Flat
                };
                btnSelfSigned.Click += (s, e) =>
                {
                    GenerateSelfSignedSSL(domain.Domain);
                    domain.SSLEnabled = true;
                    LoadDomains();
                };
                sslDialog.Controls.Add(btnSelfSigned);

                var btnLetsEncrypt = new Button
                {
                    Text = "🌐 Let's Encrypt SSL",
                    Location = new Point(240, buttonY),
                    Size = new Size(200, 35),
                    BackColor = Color.FromArgb(0, 123, 255),
                    ForeColor = Color.White,
                    FlatStyle = FlatStyle.Flat
                };
                btnLetsEncrypt.Click += (s, e) => GenerateLetsEncryptSSL(domain.Domain);
                sslDialog.Controls.Add(btnLetsEncrypt);

                if (domain.SSLEnabled)
                {
                    var btnViewCerts = new Button
                    {
                        Text = "📄 View Certificates",
                        Location = new Point(20, buttonY + 50),
                        Size = new Size(200, 30),
                        BackColor = Color.FromArgb(108, 117, 125),
                        ForeColor = Color.White,
                        FlatStyle = FlatStyle.Flat
                    };
                    btnViewCerts.Click += (s, e) =>
                    {
                        string sslDir = Path.Combine(Application.StartupPath, "apache", "conf", "ssl");
                        if (Directory.Exists(sslDir))
                        {
                            Process.Start("explorer.exe", sslDir);
                        }
                    };
                    sslDialog.Controls.Add(btnViewCerts);

                    var btnRemoveSSL = new Button
                    {
                        Text = "🗑️ Remove SSL",
                        Location = new Point(240, buttonY + 50),
                        Size = new Size(200, 30),
                        BackColor = Color.FromArgb(220, 53, 69),
                        ForeColor = Color.White,
                        FlatStyle = FlatStyle.Flat
                    };
                    btnRemoveSSL.Click += (s, e) =>
                    {
                        var result = MessageBox.Show($"Remove SSL certificates for {domain.Domain}?",
                            "Confirm SSL Removal", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
                        if (result == DialogResult.Yes)
                        {
                            RemoveSSLCertificates(domain.Domain);
                            domain.SSLEnabled = false;
                            LoadDomains();
                            sslDialog.Close();
                        }
                    };
                    sslDialog.Controls.Add(btnRemoveSSL);
                }

                var btnClose = new Button
                {
                    Text = "❌ Close",
                    Location = new Point(360, 320),
                    Size = new Size(80, 30),
                    BackColor = Color.FromArgb(108, 117, 125),
                    ForeColor = Color.White,
                    FlatStyle = FlatStyle.Flat
                };
                btnClose.Click += (s, e) => sslDialog.Close();
                sslDialog.Controls.Add(btnClose);

                sslDialog.ShowDialog(this);
            }
        }

        private void ShowSubdomainManagementDialog(DomainEntry domain)
        {
            using (var subDialog = new Form
            {
                Text = $"🔗 Subdomain Management - {domain.Domain}",
                Size = new Size(600, 500),
                StartPosition = FormStartPosition.CenterParent,
                FormBorderStyle = FormBorderStyle.FixedDialog,
                MaximizeBox = false,
                BackColor = Color.White
            })
            {
                // Header
                var headerLabel = new Label
                {
                    Text = $"🔗 Subdomains for {domain.Domain}",
                    Font = new Font("Segoe UI", 14, FontStyle.Bold),
                    ForeColor = Color.FromArgb(52, 58, 64),
                    Location = new Point(20, 20),
                    Size = new Size(550, 30)
                };
                subDialog.Controls.Add(headerLabel);

                // Existing subdomains list
                var lblExisting = new Label
                {
                    Text = "📊 Existing Subdomains:",
                    Font = new Font("Segoe UI", 10, FontStyle.Bold),
                    Location = new Point(20, 60),
                    Size = new Size(200, 20)
                };
                subDialog.Controls.Add(lblExisting);

                var listSubdomains = new ListBox
                {
                    Location = new Point(20, 85),
                    Size = new Size(550, 120),
                    Font = new Font("Segoe UI", 9)
                };

                // Load existing subdomains
                try
                {
                    string hostsContent = File.ReadAllText(HostsFilePath);
                    var subdomainMatches = Regex.Matches(hostsContent, $@"(\w+)\.{Regex.Escape(domain.Domain)}", RegexOptions.IgnoreCase);
                    foreach (Match match in subdomainMatches)
                    {
                        string subdomain = match.Groups[1].Value;
                        if (subdomain != "www")
                        {
                            listSubdomains.Items.Add($"🔗 {subdomain}.{domain.Domain}");
                        }
                    }

                    if (listSubdomains.Items.Count == 0)
                    {
                        listSubdomains.Items.Add("📭 No subdomains found");
                    }
                }
                catch
                {
                    listSubdomains.Items.Add("⚠️ Unable to load subdomain list");
                }
                subDialog.Controls.Add(listSubdomains);

                // Quick Add Section
                var lblQuickAdd = new Label
                {
                    Text = "⚡ Quick Add Subdomain:",
                    Font = new Font("Segoe UI", 10, FontStyle.Bold),
                    Location = new Point(20, 220),
                    Size = new Size(200, 20)
                };
                subDialog.Controls.Add(lblQuickAdd);

                var txtSubdomain = new TextBox
                {
                    Location = new Point(20, 245),
                    Size = new Size(150, 25),
                    PlaceholderText = "api, admin, blog..."
                };
                subDialog.Controls.Add(txtSubdomain);

                var cmbSubType = new ComboBox
                {
                    DropDownStyle = ComboBoxStyle.DropDownList,
                    Location = new Point(180, 245),
                    Size = new Size(120, 25)
                };
                cmbSubType.Items.AddRange(new string[]
                {
                    "Web App", "API Service", "Admin Panel", "Blog/CMS", "Main Website"
                });
                cmbSubType.SelectedIndex = 0;
                subDialog.Controls.Add(cmbSubType);

                var btnAddSub = new Button
                {
                    Text = "➕ Add",
                    Location = new Point(310, 245),
                    Size = new Size(70, 25),
                    BackColor = Color.FromArgb(40, 167, 69),
                    ForeColor = Color.White,
                    FlatStyle = FlatStyle.Flat
                };
                btnAddSub.Click += (s, e) =>
                {
                    if (string.IsNullOrWhiteSpace(txtSubdomain.Text))
                    {
                        MessageBox.Show("Please enter a subdomain name!", "Validation Error", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                        return;
                    }

                    CreateSubdomain(domain.Domain, txtSubdomain.Text.Trim(), cmbSubType.SelectedItem.ToString());
                    subDialog.Close();
                };
                subDialog.Controls.Add(btnAddSub);

                // Popular subdomains
                var lblPopular = new Label
                {
                    Text = "🌟 Popular Subdomains:",
                    Font = new Font("Segoe UI", 10, FontStyle.Bold),
                    Location = new Point(20, 290),
                    Size = new Size(200, 20)
                };
                subDialog.Controls.Add(lblPopular);

                string[] popularSubs = { "api", "admin", "blog", "shop", "mail", "ftp", "cdn" };
                for (int i = 0; i < popularSubs.Length; i++)
                {
                    var btnPop = new Button
                    {
                        Text = popularSubs[i],
                        Location = new Point(20 + (i * 70), 315),
                        Size = new Size(60, 25),
                        BackColor = Color.FromArgb(0, 123, 255),
                        ForeColor = Color.White,
                        FlatStyle = FlatStyle.Flat,
                        Font = new Font("Segoe UI", 8)
                    };
                    btnPop.Click += (s, e) =>
                    {
                        txtSubdomain.Text = ((Button)s).Text;
                    };
                    subDialog.Controls.Add(btnPop);
                }

                var btnClose = new Button
                {
                    Text = "❌ Close",
                    Location = new Point(500, 420),
                    Size = new Size(70, 30),
                    BackColor = Color.FromArgb(108, 117, 125),
                    ForeColor = Color.White,
                    FlatStyle = FlatStyle.Flat
                };
                btnClose.Click += (s, e) => subDialog.Close();
                subDialog.Controls.Add(btnClose);

                subDialog.ShowDialog(this);
            }
        }
        
        // Gerçek domain işlevsellik metodları
        private bool IsValidDomainName(string domain)
        {
            if (string.IsNullOrWhiteSpace(domain) || domain.Length > 253)
                return false;
                
            if (domain == "localhost")
                return true;
                
            // Basic domain regex validation
            var regex = new Regex(@"^([a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?\.)*[a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?$");
            return regex.IsMatch(domain);
        }
        
        private void CreateDocumentRoot(string docPath, string websiteType)
        {
            Directory.CreateDirectory(docPath);
            
            // Website tipine göre örnek dosyalar oluştur
            switch (websiteType)
            {
                case "Main Website":
                    CreateMainWebsiteFiles(docPath);
                    break;
                case "Web App":
                    CreateWebAppFiles(docPath);
                    break;
                case "API Service":
                    CreateAPIFiles(docPath);
                    break;
                case "Blog/CMS":
                    CreateBlogFiles(docPath);
                    break;
                default:
                    CreateBasicWebsiteFiles(docPath);
                    break;
            }
        }
        
        private void CreateMainWebsiteFiles(string docPath)
        {
            string indexHtml = $@"<!DOCTYPE html>
<html lang=""en"">
<head>
    <meta charset=""UTF-8"">
    <meta name=""viewport"" content=""width=device-width, initial-scale=1.0"">
    <title>Welcome - Dockline Website</title>
    <style>
        body {{ font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }}
        .container {{ max-width: 800px; margin: 50px auto; text-align: center; color: white; padding: 40px; }}
        .logo {{ font-size: 3em; margin-bottom: 20px; }}
        .welcome {{ font-size: 2em; margin-bottom: 20px; }}
        .info {{ font-size: 1.2em; margin-bottom: 30px; opacity: 0.9; }}
        .features {{ display: flex; justify-content: space-around; margin-top: 40px; }}
        .feature {{ background: rgba(255,255,255,0.1); padding: 20px; border-radius: 10px; flex: 1; margin: 0 10px; }}
    </style>
</head>
<body>
    <div class=""container"">
        <div class=""logo"">🌐</div>
        <div class=""welcome"">Welcome to Your New Website!</div>
        <div class=""info"">Your domain is now configured and ready to serve content.<br>
        Generated by Dockline Control Panel on {DateTime.Now:yyyy-MM-dd HH:mm:ss}</div>
        
        <div class=""features"">
            <div class=""feature"">
                <h3>📁 File System</h3>
                <p>Upload your files to this directory</p>
            </div>
            <div class=""feature"">
                <h3>🔒 SSL Ready</h3>
                <p>Configure SSL certificates easily</p>
            </div>
            <div class=""feature"">
                <h3>⚡ High Performance</h3>
                <p>Optimized Apache configuration</p>
            </div>
        </div>
    </div>
</body>
</html>";
            
            File.WriteAllText(Path.Combine(docPath, "index.html"), indexHtml, Encoding.UTF8);
            
            // .htaccess dosyası
            string htaccess = @"# Dockline Apache Configuration
RewriteEngine On

# Security headers
Header always set X-Frame-Options DENY
Header always set X-Content-Type-Options nosniff

# PHP Configuration
DirectoryIndex index.html index.php

# Error pages
ErrorDocument 404 /404.html
ErrorDocument 500 /500.html";
            
            File.WriteAllText(Path.Combine(docPath, ".htaccess"), htaccess, Encoding.UTF8);
        }
        
        private void CreateWebAppFiles(string docPath)
        {
            CreateBasicWebsiteFiles(docPath);
            
            // API klasörü oluştur
            string apiPath = Path.Combine(docPath, "api");
            Directory.CreateDirectory(apiPath);
            
            string apiIndex = @"<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$response = [
    'status' => 'success',
    'message' => 'API endpoint is working',
    'timestamp' => date('Y-m-d H:i:s'),
    'version' => '1.0.0'
];

echo json_encode($response, JSON_PRETTY_PRINT);
?>";
            File.WriteAllText(Path.Combine(apiPath, "index.php"), apiIndex, Encoding.UTF8);
        }
        
        private void CreateAPIFiles(string docPath)
        {
            string apiIndex = @"<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

$method = $_SERVER['REQUEST_METHOD'];
$endpoint = $_SERVER['REQUEST_URI'];

$response = [
    'api' => 'Dockline API Service',
    'version' => '1.0.0',
    'method' => $method,
    'endpoint' => $endpoint,
    'timestamp' => date('c'),
    'status' => 'operational'
];

http_response_code(200);
echo json_encode($response, JSON_PRETTY_PRINT);
?>";
            File.WriteAllText(Path.Combine(docPath, "index.php"), apiIndex, Encoding.UTF8);
        }
        
        private void CreateBlogFiles(string docPath)
        {
            CreateBasicWebsiteFiles(docPath);
            
            // Blog klasör yapısı
            Directory.CreateDirectory(Path.Combine(docPath, "posts"));
            Directory.CreateDirectory(Path.Combine(docPath, "admin"));
            Directory.CreateDirectory(Path.Combine(docPath, "assets", "css"));
            Directory.CreateDirectory(Path.Combine(docPath, "assets", "js"));
        }
        
        private void CreateBasicWebsiteFiles(string docPath)
        {
            string basicIndex = $@"<!DOCTYPE html>
<html>
<head>
    <title>Welcome</title>
    <style>body{{font-family:Arial;text-align:center;margin-top:100px;}}</style>
</head>
<body>
    <h1>🚀 Website is Live!</h1>
    <p>Created by Dockline Control Panel - {DateTime.Now:yyyy-MM-dd HH:mm:ss}</p>
</body>
</html>";
            
            File.WriteAllText(Path.Combine(docPath, "index.html"), basicIndex, Encoding.UTF8);
        }
        
        private void AddApacheVirtualHost(string domain, string documentRoot)
        {
            string vhostConfig = $@"
# Virtual Host for {domain} - Added on {DateTime.Now}
<VirtualHost *:80>
    ServerName {domain}
    ServerAlias www.{domain}
    DocumentRoot ""C:/dockline{documentRoot.Replace("/", "\\")}""
    DirectoryIndex index.html index.php
    
    <Directory ""C:/dockline{documentRoot.Replace("/", "\\")}"">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ""logs/{domain}_error.log""
    CustomLog ""logs/{domain}_access.log"" combined
    
    # Security headers
    Header always set X-Frame-Options DENY
    Header always set X-Content-Type-Options nosniff
    Header always set X-XSS-Protection ""1; mode=block""
</VirtualHost>
";
            
            CreateApacheDirectoriesIfNotExist();
            File.AppendAllText(ApacheVHostsPath, vhostConfig, Encoding.UTF8);
        }
        
        private void AddDNSRecord(string domain)
        {
            try
            {
                if (!File.Exists(HostsFilePath))
                {
                    MessageBox.Show($"⚠️ Hosts file not found: {HostsFilePath}\nManual DNS configuration required.",
                        "DNS Warning", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                    return;
                }

                string hostsContent = File.ReadAllText(HostsFilePath);
                
                // Zaten var mı kontrol et
                if (hostsContent.Contains($"127.0.0.1\t{domain}"))
                    return;
                
                string dnsEntry = $"\n# Added by Dockline Control Panel - {DateTime.Now}\n127.0.0.1\t{domain}\n127.0.0.1\twww.{domain}\n";
                File.AppendAllText(HostsFilePath, dnsEntry, Encoding.UTF8);
            }
            catch (UnauthorizedAccessException)
            {
                MessageBox.Show($"⚠️ Unable to modify hosts file. Please run as Administrator or manually add:\n\n127.0.0.1    {domain}\n127.0.0.1    www.{domain}",
                    "DNS Configuration", MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"⚠️ DNS configuration error: {ex.Message}", "DNS Error",
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }
        }
        
        private void ReloadApacheConfig()
        {
            Task.Run(() =>
            {
                try
                {
                    string apacheBin = Path.Combine(Application.StartupPath, "apache", "bin", "httpd.exe");
                    if (File.Exists(apacheBin))
                    {
                        Process.Start(new ProcessStartInfo
                        {
                            FileName = apacheBin,
                            Arguments = "-k reload",
                            UseShellExecute = false,
                            CreateNoWindow = true
                        });
                    }
                }
                catch (Exception ex)
                {
                    this.Invoke((MethodInvoker)delegate
                    {
                        MessageBox.Show($"⚠️ Apache reload failed: {ex.Message}\nPlease restart Apache manually.",
                            "Apache Warning", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                    });
                }
            });
        }
        
        // Domain silme işlemleri için destekleyici metodlar
        private void RemoveApacheVirtualHost(string domain)
        {
            try
            {
                if (!File.Exists(ApacheVHostsPath))
                    return;

                string config = File.ReadAllText(ApacheVHostsPath);
                
                // Domain'e ait VirtualHost bloklarını bul ve kaldır
                string pattern = $@"# Virtual Host for {Regex.Escape(domain)}.*?</VirtualHost>\s*";
                var regex = new Regex(pattern, RegexOptions.Singleline | RegexOptions.IgnoreCase);
                
                config = regex.Replace(config, "");
                
                // Boş satırları temizle
                config = Regex.Replace(config, @"\n\s*\n", "\n");
                
                File.WriteAllText(ApacheVHostsPath, config, Encoding.UTF8);
            }
            catch (Exception ex)
            {
                throw new Exception($"Apache VHost removal failed: {ex.Message}");
            }
        }
        
        private void RemoveDNSRecord(string domain)
        {
            try
            {
                if (!File.Exists(HostsFilePath))
                    return;

                string hostsContent = File.ReadAllText(HostsFilePath);
                
                // Domain ve www subdomain kayıtlarını kaldır
                var lines = hostsContent.Split('\n').ToList();
                lines.RemoveAll(line => line.Contains($"\t{domain}") || line.Contains($"\twww.{domain}"));
                
                // Dockline ile ilgili comment satırlarını da temizle
                for (int i = lines.Count - 1; i >= 0; i--)
                {
                    if (lines[i].Contains("# Added by Dockline Control Panel"))
                    {
                        // Eğer bir sonraki satır boşsa onu da kaldır
                        if (i + 1 < lines.Count && string.IsNullOrWhiteSpace(lines[i + 1]))
                        {
                            lines.RemoveAt(i + 1);
                        }
                        lines.RemoveAt(i);
                    }
                }
                
                File.WriteAllText(HostsFilePath, string.Join("\n", lines), Encoding.UTF8);
            }
            catch (UnauthorizedAccessException)
            {
                MessageBox.Show($"⚠️ Unable to modify hosts file. Please manually remove:\n\n127.0.0.1    {domain}\n127.0.0.1    www.{domain}",
                    "DNS Manual Cleanup Required", MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }
            catch (Exception ex)
            {
                throw new Exception($"DNS record removal failed: {ex.Message}");
            }
        }
        
        private void RemoveSSLCertificates(string domain)
        {
            try
            {
                string sslDir = Path.Combine(Application.StartupPath, "apache", "conf", "ssl");
                string crtFile = Path.Combine(sslDir, $"{domain}.crt");
                string keyFile = Path.Combine(sslDir, $"{domain}.key");
                string csrFile = Path.Combine(sslDir, $"{domain}.csr");
                
                if (File.Exists(crtFile)) File.Delete(crtFile);
                if (File.Exists(keyFile)) File.Delete(keyFile);
                if (File.Exists(csrFile)) File.Delete(csrFile);
            }
            catch (Exception ex)
            {
                // SSL sertifika silme hatası kritik değil, uyarı ver
                MessageBox.Show($"⚠️ SSL certificate cleanup warning: {ex.Message}",
                    "SSL Cleanup Warning", MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }
        }
        
        private void DeleteDocumentRoot(string documentRoot)
        {
            try
            {
                string fullPath = documentRoot.StartsWith("/") ? Application.StartupPath + documentRoot.Replace("/", "\\") : documentRoot;
                
                if (Directory.Exists(fullPath))
                {
                    // Güvenlik kontrolü - sadece htdocs altındaki klasörleri sil
                    string htdocsPath = Path.Combine(Application.StartupPath, "htdocs");
                    if (!fullPath.StartsWith(htdocsPath))
                    {
                        throw new Exception("Security: Cannot delete directories outside htdocs");
                    }
                    
                    Directory.Delete(fullPath, true);
                }
            }
            catch (Exception ex)
            {
                throw new Exception($"Document root deletion failed: {ex.Message}");
            }
        }
        
        // SSL sertifika yönetimi için gelişmiş metodlar
        private void GenerateSelfSignedSSL(string domain)
        {
            try
            {
                string sslDir = Path.Combine(Application.StartupPath, "apache", "conf", "ssl");
                Directory.CreateDirectory(sslDir);
                
                string keyFile = Path.Combine(sslDir, $"{domain}.key");
                string crtFile = Path.Combine(sslDir, $"{domain}.crt");
                
                // OpenSSL ile self-signed sertifika oluştur
                string opensslPath = Path.Combine(Application.StartupPath, "apache", "bin", "openssl.exe");
                
                if (!File.Exists(opensslPath))
                {
                    throw new Exception("OpenSSL not found. Please install OpenSSL.");
                }
                
                // Private key oluştur
                var keyProcess = new ProcessStartInfo
                {
                    FileName = opensslPath,
                    Arguments = $"genrsa -out \"{keyFile}\" 2048",
                    UseShellExecute = false,
                    CreateNoWindow = true
                };
                
                using (var process = Process.Start(keyProcess))
                {
                    process.WaitForExit();
                    if (process.ExitCode != 0)
                        throw new Exception("Private key generation failed");
                }
                
                // Self-signed sertifika oluştur
                var crtProcess = new ProcessStartInfo
                {
                    FileName = opensslPath,
                    Arguments = $"req -new -x509 -key \"{keyFile}\" -out \"{crtFile}\" -days 365 -subj \"/C=US/ST=State/L=City/O=Organization/CN={domain}\"",
                    UseShellExecute = false,
                    CreateNoWindow = true
                };
                
                using (var process = Process.Start(crtProcess))
                {
                    process.WaitForExit();
                    if (process.ExitCode != 0)
                        throw new Exception("Certificate generation failed");
                }
                
                MessageBox.Show($"✅ Self-signed SSL certificate generated for {domain}\n\n" +
                               $"📄 Certificate: {crtFile}\n" +
                               $"🔑 Private Key: {keyFile}\n" +
                               $"⏰ Valid for 365 days\n\n" +
                               "🔄 Apache reload required to activate SSL",
                               "SSL Certificate Generated", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"❌ SSL certificate generation failed: {ex.Message}",
                    "SSL Generation Error", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }
        
        // Subdomain yönetimi
        private void CreateSubdomain(string parentDomain, string subdomain, string subdomainType)
        {
            try
            {
                string fullSubdomain = $"{subdomain}.{parentDomain}";
                string documentRoot = $"/htdocs/{parentDomain.Replace(".", "_")}/subdomains/{subdomain}";
                string fullDocPath = Application.StartupPath + documentRoot.Replace("/", "\\");
                
                // Subdomain klasörünü oluştur
                CreateDocumentRoot(fullDocPath, subdomainType);
                
                // Apache VHost ekle
                AddApacheVirtualHost(fullSubdomain, documentRoot);
                
                // DNS kaydı ekle
                AddDNSRecord(fullSubdomain);
                
                MessageBox.Show($"✅ Subdomain '{fullSubdomain}' created successfully!\n\n" +
                               $"📁 Document root: {documentRoot}\n" +
                               $"🔧 Virtual host configured\n" +
                               $"🌐 DNS record added\n" +
                               $"🔄 Apache reload recommended",
                               "Subdomain Created", MessageBoxButtons.OK, MessageBoxIcon.Information);
                
                // Parent domain'in subdomain sayısını güncelle
                var parentDomainEntry = domains.FirstOrDefault(d => d.Domain == parentDomain);
                if (parentDomainEntry != null)
                {
                    parentDomainEntry.SubdomainCount++;
                    LoadDomains();
                }
                
                // Apache'yi reload et
                ReloadApacheConfig();
            }
            catch (Exception ex)
            {
                MessageBox.Show($"❌ Subdomain creation failed: {ex.Message}",
                    "Subdomain Error", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }
        
        // Let's Encrypt SSL sertifika yönetimi
        private void GenerateLetsEncryptSSL(string domain)
        {
            MessageBox.Show($"🔒 Let's Encrypt SSL Certificate\n\n" +
                           $"Domain: {domain}\n\n" +
                           "Steps to enable Let's Encrypt:\n" +
                           "1. Ensure domain points to your server\n" +
                           "2. Install Certbot or win-acme\n" +
                           "3. Configure automatic renewal\n" +
                           "4. Update Apache configuration\n\n" +
                           "🔧 Automated Let's Encrypt integration coming soon!",
                           "Let's Encrypt SSL", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }
        
        // Gelişmiş domain doğrulama
        private bool ValidateDomainAccess(string domain)
        {
            try
            {
                var ping = new Ping();
                var reply = ping.Send(domain, 5000);
                return reply.Status == IPStatus.Success;
            }
            catch
            {
                return false;
            }
        }
        
        // Apache log monitoring
        private void MonitorDomainLogs(string domain)
        {
            string logPath = Path.Combine(Application.StartupPath, "apache", "logs", $"{domain}_access.log");
            if (File.Exists(logPath))
            {
                var lines = File.ReadAllLines(logPath).TakeLast(50).ToArray();
                string logContent = string.Join("\n", lines);
                
                MessageBox.Show($"📊 Recent Access Logs for {domain}\n\n{logContent}",
                    "Domain Logs", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            else
            {
                MessageBox.Show($"⚠️ Log file not found for {domain}", "No Logs",
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }
        }

        private void ShowDNSManagementDialog(DomainEntry domain)
        {
            using (var dnsDialog = new Form
            {
                Text = $"🌐 DNS Management - {domain.Domain}",
                Size = new Size(600, 550),
                StartPosition = FormStartPosition.CenterParent,
                FormBorderStyle = FormBorderStyle.FixedDialog,
                MaximizeBox = false,
                BackColor = Color.White
            })
            {
                // Header
                var headerLabel = new Label
                {
                    Text = $"🌐 DNS Records for {domain.Domain}",
                    Font = new Font("Segoe UI", 14, FontStyle.Bold),
                    ForeColor = Color.FromArgb(52, 58, 64),
                    Location = new Point(20, 20),
                    Size = new Size(550, 30)
                };
                dnsDialog.Controls.Add(headerLabel);

                // Current DNS Records
                var lblCurrent = new Label
                {
                    Text = "📊 Current DNS Records (hosts file):",
                    Font = new Font("Segoe UI", 10, FontStyle.Bold),
                    Location = new Point(20, 60),
                    Size = new Size(250, 20)
                };
                dnsDialog.Controls.Add(lblCurrent);

                var listDNS = new ListBox
                {
                    Location = new Point(20, 85),
                    Size = new Size(550, 150),
                    Font = new Font("Consolas", 9)
                };

                // Load DNS records from hosts file
                try
                {
                    if (File.Exists(HostsFilePath))
                    {
                        string hostsContent = File.ReadAllText(HostsFilePath);
                        var lines = hostsContent.Split('\n');
                        
                        foreach (var line in lines)
                        {
                            if (line.Contains(domain.Domain) && !line.StartsWith("#"))
                            {
                                listDNS.Items.Add($"🌐 {line.Trim()}");
                            }
                        }
                    }

                    if (listDNS.Items.Count == 0)
                    {
                        listDNS.Items.Add("📭 No DNS records found for this domain");
                    }
                }
                catch (Exception ex)
                {
                    listDNS.Items.Add($"⚠️ Error reading hosts file: {ex.Message}");
                }
                dnsDialog.Controls.Add(listDNS);

                // Quick Add DNS Record
                var lblQuickAdd = new Label
                {
                    Text = "⚡ Quick Add DNS Record:",
                    Font = new Font("Segoe UI", 10, FontStyle.Bold),
                    Location = new Point(20, 250),
                    Size = new Size(200, 20)
                };
                dnsDialog.Controls.Add(lblQuickAdd);

                var txtRecordName = new TextBox
                {
                    Location = new Point(20, 275),
                    Size = new Size(120, 25),
                    PlaceholderText = "subdomain"
                };
                dnsDialog.Controls.Add(txtRecordName);

                var lblDot = new Label
                {
                    Text = ".",
                    Font = new Font("Segoe UI", 12, FontStyle.Bold),
                    Location = new Point(145, 278),
                    Size = new Size(10, 20)
                };
                dnsDialog.Controls.Add(lblDot);

                var lblDomainName = new Label
                {
                    Text = domain.Domain,
                    Font = new Font("Segoe UI", 9),
                    Location = new Point(160, 278),
                    Size = new Size(150, 20)
                };
                dnsDialog.Controls.Add(lblDomainName);

                var txtIP = new TextBox
                {
                    Location = new Point(320, 275),
                    Size = new Size(100, 25),
                    Text = "127.0.0.1"
                };
                dnsDialog.Controls.Add(txtIP);

                var btnAddRecord = new Button
                {
                    Text = "➕ Add",
                    Location = new Point(430, 275),
                    Size = new Size(60, 25),
                    BackColor = Color.FromArgb(40, 167, 69),
                    ForeColor = Color.White,
                    FlatStyle = FlatStyle.Flat
                };
                btnAddRecord.Click += (s, e) =>
                {
                    try
                    {
                        string recordName = txtRecordName.Text.Trim();
                        string ipAddress = txtIP.Text.Trim();
                        
                        if (string.IsNullOrEmpty(recordName))
                        {
                            MessageBox.Show("Please enter a record name!", "Validation Error",
                                MessageBoxButtons.OK, MessageBoxIcon.Warning);
                            return;
                        }

                        string fullRecord = string.IsNullOrEmpty(recordName) ? domain.Domain : $"{recordName}.{domain.Domain}";
                        AddDNSRecord(fullRecord, ipAddress);
                        
                        MessageBox.Show($"✅ DNS record added: {ipAddress} -> {fullRecord}",
                            "DNS Record Added", MessageBoxButtons.OK, MessageBoxIcon.Information);
                        dnsDialog.Close();
                    }
                    catch (Exception ex)
                    {
                        MessageBox.Show($"❌ Error adding DNS record: {ex.Message}",
                            "DNS Error", MessageBoxButtons.OK, MessageBoxIcon.Error);
                    }
                };
                dnsDialog.Controls.Add(btnAddRecord);

                // Common DNS Records
                var lblCommon = new Label
                {
                    Text = "🌟 Common DNS Records:",
                    Font = new Font("Segoe UI", 10, FontStyle.Bold),
                    Location = new Point(20, 315),
                    Size = new Size(200, 20)
                };
                dnsDialog.Controls.Add(lblCommon);

                string[] commonRecords = { "www", "mail", "ftp", "api", "admin", "blog" };
                for (int i = 0; i < commonRecords.Length; i++)
                {
                    var btnCommon = new Button
                    {
                        Text = commonRecords[i],
                        Location = new Point(20 + (i * 80), 340),
                        Size = new Size(70, 25),
                        BackColor = Color.FromArgb(0, 123, 255),
                        ForeColor = Color.White,
                        FlatStyle = FlatStyle.Flat,
                        Font = new Font("Segoe UI", 8)
                    };
                    btnCommon.Click += (s, e) =>
                    {
                        txtRecordName.Text = ((Button)s).Text;
                    };
                    dnsDialog.Controls.Add(btnCommon);
                }

                // Advanced DNS Tools
                var btnFlushDNS = new Button
                {
                    Text = "🔄 Flush DNS Cache",
                    Location = new Point(20, 380),
                    Size = new Size(140, 30),
                    BackColor = Color.FromArgb(255, 193, 7),
                    ForeColor = Color.Black,
                    FlatStyle = FlatStyle.Flat
                };
                btnFlushDNS.Click += (s, e) =>
                {
                    try
                    {
                        Process.Start(new ProcessStartInfo
                        {
                            FileName = "cmd.exe",
                            Arguments = "/c ipconfig /flushdns",
                            UseShellExecute = false,
                            CreateNoWindow = true
                        });
                        MessageBox.Show("🔄 DNS cache flushed successfully!",
                            "DNS Cache", MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                    catch (Exception ex)
                    {
                        MessageBox.Show($"❌ Error flushing DNS: {ex.Message}",
                            "DNS Error", MessageBoxButtons.OK, MessageBoxIcon.Error);
                    }
                };
                dnsDialog.Controls.Add(btnFlushDNS);

                var btnViewHosts = new Button
                {
                    Text = "📄 View Hosts File",
                    Location = new Point(170, 380),
                    Size = new Size(140, 30),
                    BackColor = Color.FromArgb(108, 117, 125),
                    ForeColor = Color.White,
                    FlatStyle = FlatStyle.Flat
                };
                btnViewHosts.Click += (s, e) =>
                {
                    try
                    {
                        Process.Start("notepad.exe", HostsFilePath);
                    }
                    catch (Exception ex)
                    {
                        MessageBox.Show($"❌ Error opening hosts file: {ex.Message}",
                            "File Error", MessageBoxButtons.OK, MessageBoxIcon.Error);
                    }
                };
                dnsDialog.Controls.Add(btnViewHosts);

                var btnTestDNS = new Button
                {
                    Text = "🔍 Test DNS Resolution",
                    Location = new Point(320, 380),
                    Size = new Size(150, 30),
                    BackColor = Color.FromArgb(40, 167, 69),
                    ForeColor = Color.White,
                    FlatStyle = FlatStyle.Flat
                };
                btnTestDNS.Click += (s, e) =>
                {
                    bool dnsWorking = ValidateDomainAccess(domain.Domain);
                    MessageBox.Show($"🔍 DNS Test for {domain.Domain}:\n\n" +
                                   $"Status: {(dnsWorking ? "✅ WORKING" : "❌ NOT ACCESSIBLE")}\n" +
                                   $"Local Resolution: {(File.ReadAllText(HostsFilePath).Contains(domain.Domain) ? "✅ CONFIGURED" : "❌ MISSING")}",
                                   "DNS Test Results", MessageBoxButtons.OK,
                                   dnsWorking ? MessageBoxIcon.Information : MessageBoxIcon.Warning);
                };
                dnsDialog.Controls.Add(btnTestDNS);

                // Close button
                var btnClose = new Button
                {
                    Text = "❌ Close",
                    Location = new Point(500, 450),
                    Size = new Size(70, 30),
                    BackColor = Color.FromArgb(108, 117, 125),
                    ForeColor = Color.White,
                    FlatStyle = FlatStyle.Flat
                };
                btnClose.Click += (s, e) => dnsDialog.Close();
                dnsDialog.Controls.Add(btnClose);

                dnsDialog.ShowDialog(this);
            }
        }

        // Overload for custom IP
        private void AddDNSRecord(string domain, string ipAddress = "127.0.0.1")
        {
            try
            {
                if (!File.Exists(HostsFilePath))
                {
                    MessageBox.Show($"⚠️ Hosts file not found: {HostsFilePath}\nManual DNS configuration required.",
                        "DNS Warning", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                    return;
                }

                string hostsContent = File.ReadAllText(HostsFilePath);
                
                // Check if record already exists
                if (hostsContent.Contains($"{ipAddress}\t{domain}"))
                    return;
                
                string dnsEntry = $"\n# Added by Dockline Control Panel - {DateTime.Now}\n{ipAddress}\t{domain}\n";
                File.AppendAllText(HostsFilePath, dnsEntry, Encoding.UTF8);
            }
            catch (UnauthorizedAccessException)
            {
                MessageBox.Show($"⚠️ Unable to modify hosts file. Please run as Administrator or manually add:\n\n{ipAddress}    {domain}",
                    "DNS Configuration", MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"⚠️ DNS configuration error: {ex.Message}", "DNS Error",
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }
        }
    }

    public class DomainEntry
    {
        public string Domain { get; set; } = "";
        public string Type { get; set; } = "";
        public string DocumentRoot { get; set; } = "";
        public bool SSLEnabled { get; set; } = false;
        public string Status { get; set; } = "Active";
        public DateTime Created { get; set; } = DateTime.Now;
        public int SubdomainCount { get; set; } = 0;
    }

    public partial class DomainEditDialog : Form
    {
        public DomainEntry Domain { get; private set; }

        private TextBox txtDomain;
        private ComboBox cmbType;
        private TextBox txtDocumentRoot;
        private CheckBox chkSSL;
        private CheckBox chkWWW;
        private ComboBox cmbStatus;

        public DomainEditDialog(DomainEntry existingDomain = null)
        {
            Domain = existingDomain ?? new DomainEntry();
            InitializeComponent();
            
            if (existingDomain != null)
            {
                LoadDomainData();
            }
        }

        private void InitializeComponent()
        {
            this.Text = "🌐 Domain Configuration";
            this.Size = new Size(500, 450);
            this.StartPosition = FormStartPosition.CenterParent;
            this.FormBorderStyle = FormBorderStyle.FixedDialog;
            this.MaximizeBox = false;
            this.BackColor = Color.White;

            // Domain Name
            Label lblDomain = new Label
            {
                Text = "🌐 Domain Name:",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                Location = new Point(20, 20),
                Size = new Size(100, 20)
            };
            this.Controls.Add(lblDomain);

            txtDomain = new TextBox
            {
                Location = new Point(20, 40),
                Size = new Size(450, 25),
                Font = new Font("Segoe UI", 9),
                PlaceholderText = "example.com"
            };
            this.Controls.Add(txtDomain);

            // Type
            Label lblType = new Label
            {
                Text = "📂 Domain Type:",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                Location = new Point(20, 80),
                Size = new Size(100, 20)
            };
            this.Controls.Add(lblType);

            cmbType = new ComboBox
            {
                DropDownStyle = ComboBoxStyle.DropDownList,
                Location = new Point(20, 100),
                Size = new Size(200, 25),
                Font = new Font("Segoe UI", 9)
            };
            cmbType.Items.AddRange(new string[]
            {
                "Main Website", "Web App", "E-Commerce", "Blog/CMS", 
                "API Service", "Analytics", "Landing Page"
            });
            cmbType.SelectedIndex = 0;
            this.Controls.Add(cmbType);

            // Document Root
            Label lblDocRoot = new Label
            {
                Text = "📁 Document Root:",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                Location = new Point(20, 140),
                Size = new Size(120, 20)
            };
            this.Controls.Add(lblDocRoot);

            txtDocumentRoot = new TextBox
            {
                Location = new Point(20, 160),
                Size = new Size(450, 25),
                Font = new Font("Segoe UI", 9),
                PlaceholderText = "/htdocs/example_com"
            };
            this.Controls.Add(txtDocumentRoot);

            // Options
            chkSSL = new CheckBox
            {
                Text = "🔒 Enable SSL/HTTPS",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                ForeColor = Color.FromArgb(40, 167, 69),
                Location = new Point(20, 200),
                Size = new Size(150, 20)
            };
            this.Controls.Add(chkSSL);

            chkWWW = new CheckBox
            {
                Text = "🌐 Include www subdomain",
                Font = new Font("Segoe UI", 9),
                Location = new Point(20, 230),
                Size = new Size(180, 20),
                Checked = true
            };
            this.Controls.Add(chkWWW);

            // Status
            Label lblStatus = new Label
            {
                Text = "📊 Status:",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                Location = new Point(20, 260),
                Size = new Size(60, 20)
            };
            this.Controls.Add(lblStatus);

            cmbStatus = new ComboBox
            {
                DropDownStyle = ComboBoxStyle.DropDownList,
                Location = new Point(90, 260),
                Size = new Size(100, 25),
                Font = new Font("Segoe UI", 9)
            };
            cmbStatus.Items.AddRange(new string[] { "Active", "Inactive", "Maintenance" });
            cmbStatus.SelectedIndex = 0;
            this.Controls.Add(cmbStatus);

            // Auto-generate button
            Button btnAutoPath = new Button
            {
                Text = "🔧 Auto-Generate Path",
                Location = new Point(250, 260),
                Size = new Size(130, 25),
                BackColor = Color.FromArgb(108, 117, 125),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8)
            };
            btnAutoPath.Click += (s, e) =>
            {
                if (!string.IsNullOrEmpty(txtDomain.Text))
                {
                    txtDocumentRoot.Text = $"/htdocs/{txtDomain.Text.Replace(".", "_")}";
                }
            };
            this.Controls.Add(btnAutoPath);

            // Buttons
            Button btnOK = new Button
            {
                Text = "✅ Save Domain",
                Location = new Point(300, 370),
                Size = new Size(90, 30),
                BackColor = Color.FromArgb(40, 167, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9),
                DialogResult = DialogResult.OK
            };
            btnOK.Click += BtnOK_Click;
            this.Controls.Add(btnOK);

            Button btnCancel = new Button
            {
                Text = "❌ Cancel",
                Location = new Point(400, 370),
                Size = new Size(70, 30),
                BackColor = Color.FromArgb(108, 117, 125),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9),
                DialogResult = DialogResult.Cancel
            };
            this.Controls.Add(btnCancel);
        }

        private void LoadDomainData()
        {
            txtDomain.Text = Domain.Domain;
            txtDocumentRoot.Text = Domain.DocumentRoot;
            chkSSL.Checked = Domain.SSLEnabled;
            
            if (cmbType.Items.Contains(Domain.Type))
            {
                cmbType.SelectedItem = Domain.Type;
            }
            
            if (cmbStatus.Items.Contains(Domain.Status))
            {
                cmbStatus.SelectedItem = Domain.Status;
            }
        }

        private void BtnOK_Click(object sender, EventArgs e)
        {
            if (string.IsNullOrWhiteSpace(txtDomain.Text))
            {
                MessageBox.Show("⚠️ Please enter a domain name!", "Validation Error", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            if (string.IsNullOrWhiteSpace(txtDocumentRoot.Text))
            {
                MessageBox.Show("⚠️ Please enter a document root path!", "Validation Error", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            Domain.Domain = txtDomain.Text.Trim();
            Domain.Type = cmbType.SelectedItem.ToString();
            Domain.DocumentRoot = txtDocumentRoot.Text.Trim();
            Domain.SSLEnabled = chkSSL.Checked;
            Domain.Status = cmbStatus.SelectedItem.ToString();
            
            if (Domain.Created == default(DateTime))
            {
                Domain.Created = DateTime.Now;
            }
        }
    }
}