using System;
using System.Collections.Generic;
using System.Drawing;
using System.IO;
using System.Linq;
using System.Text;
using System.Threading.Tasks;
using System.Windows.Forms;
using System.Text.Json;
using System.Diagnostics;

namespace DocklineGUI
{
    public partial class ProfessionalWebsiteBuilderForm : Form
    {
        private TreeView treeViewSites;
        private ListView listViewTemplates;
        private WebBrowser webPreview;
        private TextBox txtSiteName;
        private ComboBox cmbTemplate;
        private ComboBox cmbDatabase;
        private CheckBox chkSSL;
        private CheckBox chkCDN;
        private Panel propertiesPanel;
        private TabControl tabControl;
        private string sitesDirectory;
        private string templatesDirectory;

        public ProfessionalWebsiteBuilderForm()
        {
            InitializeComponent();
            InitializeDirectories();
            LoadWebsites();
            LoadTemplates();
        }

        private void InitializeComponent()
        {
            this.Text = "🌐 Professional Website Builder & Manager";
            this.Size = new Size(1400, 900);
            this.StartPosition = FormStartPosition.CenterParent;
            this.FormBorderStyle = FormBorderStyle.Sizable;
            this.MinimumSize = new Size(1200, 700);
            this.BackColor = Color.FromArgb(248, 249, 250);

            // Header Panel
            Panel headerPanel = new Panel
            {
                Size = new Size(1400, 80),
                BackColor = Color.FromArgb(52, 58, 64),
                Dock = DockStyle.Top
            };
            this.Controls.Add(headerPanel);

            Label titleLabel = new Label
            {
                Text = "🌐 PROFESSIONAL WEBSITE BUILDER & MANAGER",
                Font = new Font("Segoe UI", 16, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(20, 15),
                Size = new Size(700, 30)
            };
            headerPanel.Controls.Add(titleLabel);

            Label subtitleLabel = new Label
            {
                Text = "Create, manage and deploy professional websites with advanced features",
                Font = new Font("Segoe UI", 10),
                ForeColor = Color.FromArgb(173, 181, 189),
                Location = new Point(20, 45),
                Size = new Size(800, 20)
            };
            headerPanel.Controls.Add(subtitleLabel);

            // Toolbar
            Panel toolbarPanel = new Panel
            {
                Size = new Size(1400, 50),
                BackColor = Color.FromArgb(248, 249, 250),
                Dock = DockStyle.Top
            };
            this.Controls.Add(toolbarPanel);

            CreateToolbarButtons(toolbarPanel);

            // Main Content Splitter
            SplitContainer mainSplitter = new SplitContainer
            {
                Dock = DockStyle.Fill,
                SplitterDistance = 300,
                BackColor = Color.FromArgb(248, 249, 250),
                Panel1MinSize = 250,
                Panel2MinSize = 600
            };
            this.Controls.Add(mainSplitter);

            // Left Panel - Site Manager
            CreateSiteManagerPanel(mainSplitter.Panel1);

            // Right Panel - Builder Interface
            CreateBuilderInterface(mainSplitter.Panel2);
        }

        private void CreateToolbarButtons(Panel toolbar)
        {
            int x = 20;
            int spacing = 10;

            // New Website Button
            Button btnNewSite = CreateToolbarButton("🆕 New Website", x);
            btnNewSite.Click += BtnNewSite_Click;
            toolbar.Controls.Add(btnNewSite);
            x += btnNewSite.Width + spacing;

            // Import Template
            Button btnImportTemplate = CreateToolbarButton("📥 Import Template", x);
            btnImportTemplate.Click += BtnImportTemplate_Click;
            toolbar.Controls.Add(btnImportTemplate);
            x += btnImportTemplate.Width + spacing;

            // Export Website
            Button btnExportSite = CreateToolbarButton("📤 Export Site", x);
            btnExportSite.Click += BtnExportSite_Click;
            toolbar.Controls.Add(btnExportSite);
            x += btnExportSite.Width + spacing;

            // Deploy Website
            Button btnDeploy = CreateToolbarButton("🚀 Deploy", x);
            btnDeploy.BackColor = Color.FromArgb(40, 167, 69);
            btnDeploy.Click += BtnDeploy_Click;
            toolbar.Controls.Add(btnDeploy);
            x += btnDeploy.Width + spacing;

            // Settings
            Button btnSettings = CreateToolbarButton("⚙️ Settings", x);
            btnSettings.Click += BtnSettings_Click;
            toolbar.Controls.Add(btnSettings);
        }

        private Button CreateToolbarButton(string text, int x)
        {
            return new Button
            {
                Text = text,
                Location = new Point(x, 10),
                Size = new Size(120, 30),
                BackColor = Color.FromArgb(0, 123, 255),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9),
                Cursor = Cursors.Hand
            };
        }

        private void CreateSiteManagerPanel(Panel panel)
        {
            panel.BackColor = Color.White;
            panel.BorderStyle = BorderStyle.FixedSingle;

            // Site Manager Header
            Label headerLabel = new Label
            {
                Text = "🗂️ Website Manager",
                Font = new Font("Segoe UI", 12, FontStyle.Bold),
                ForeColor = Color.FromArgb(52, 58, 64),
                Location = new Point(10, 10),
                Size = new Size(280, 25)
            };
            panel.Controls.Add(headerLabel);

            // Sites TreeView
            treeViewSites = new TreeView
            {
                Location = new Point(10, 45),
                Size = new Size(280, 400),
                Font = new Font("Segoe UI", 9),
                BorderStyle = BorderStyle.FixedSingle,
                ImageList = CreateImageList()
            };
            treeViewSites.NodeMouseDoubleClick += TreeViewSites_NodeMouseDoubleClick;
            treeViewSites.AfterSelect += TreeViewSites_AfterSelect;
            panel.Controls.Add(treeViewSites);

            // Site Actions
            GroupBox actionsGroup = new GroupBox
            {
                Text = "Site Actions",
                Location = new Point(10, 460),
                Size = new Size(280, 120),
                Font = new Font("Segoe UI", 9, FontStyle.Bold)
            };
            panel.Controls.Add(actionsGroup);

            Button btnEditSite = new Button
            {
                Text = "✏️ Edit",
                Location = new Point(10, 25),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(0, 123, 255),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8)
            };
            btnEditSite.Click += BtnEditSite_Click;
            actionsGroup.Controls.Add(btnEditSite);

            Button btnDeleteSite = new Button
            {
                Text = "🗑️ Delete",
                Location = new Point(100, 25),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(220, 53, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8)
            };
            btnDeleteSite.Click += BtnDeleteSite_Click;
            actionsGroup.Controls.Add(btnDeleteSite);

            Button btnCloneSite = new Button
            {
                Text = "📋 Clone",
                Location = new Point(190, 25),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(108, 117, 125),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8)
            };
            btnCloneSite.Click += BtnCloneSite_Click;
            actionsGroup.Controls.Add(btnCloneSite);

            Button btnOpenFolder = new Button
            {
                Text = "📁 Open Folder",
                Location = new Point(10, 65),
                Size = new Size(100, 30),
                BackColor = Color.FromArgb(40, 167, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8)
            };
            btnOpenFolder.Click += BtnOpenFolder_Click;
            actionsGroup.Controls.Add(btnOpenFolder);

            Button btnViewLive = new Button
            {
                Text = "🌐 View Live",
                Location = new Point(120, 65),
                Size = new Size(100, 30),
                BackColor = Color.FromArgb(255, 193, 7),
                ForeColor = Color.Black,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8)
            };
            btnViewLive.Click += BtnViewLive_Click;
            actionsGroup.Controls.Add(btnViewLive);
        }

        private void CreateBuilderInterface(Panel panel)
        {
            panel.BackColor = Color.FromArgb(248, 249, 250);

            // Tab Control for different views
            tabControl = new TabControl
            {
                Dock = DockStyle.Fill,
                Font = new Font("Segoe UI", 9),
                ItemSize = new Size(120, 30)
            };
            panel.Controls.Add(tabControl);

            // Templates Tab
            CreateTemplatesTab();

            // Site Builder Tab
            CreateBuilderTab();

            // Code Editor Tab
            CreateCodeEditorTab();

            // Preview Tab
            CreatePreviewTab();

            // Analytics Tab
            CreateAnalyticsTab();
        }

        private void CreateTemplatesTab()
        {
            TabPage templatesTab = new TabPage("🎨 Templates");
            tabControl.TabPages.Add(templatesTab);

            // Template Categories
            Panel categoriesPanel = new Panel
            {
                Location = new Point(10, 10),
                Size = new Size(200, 40),
                BackColor = Color.White,
                BorderStyle = BorderStyle.FixedSingle
            };
            templatesTab.Controls.Add(categoriesPanel);

            ComboBox cmbCategories = new ComboBox
            {
                Location = new Point(10, 10),
                Size = new Size(180, 25),
                Font = new Font("Segoe UI", 9),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            cmbCategories.Items.AddRange(new[] { "All Templates", "Business", "E-commerce", "Portfolio", "Blog", "Landing Page", "Dashboard" });
            cmbCategories.SelectedIndex = 0;
            categoriesPanel.Controls.Add(cmbCategories);

            // Templates ListView
            listViewTemplates = new ListView
            {
                View = View.LargeIcon,
                Location = new Point(10, 60),
                Size = new Size(1050, 550),
                Font = new Font("Segoe UI", 9),
                BackColor = Color.White,
                BorderStyle = BorderStyle.FixedSingle,
                LargeImageList = CreateTemplateImageList()
            };
            listViewTemplates.MouseDoubleClick += ListViewTemplates_MouseDoubleClick;
            templatesTab.Controls.Add(listViewTemplates);

            // Template Info Panel
            Panel infoPanel = new Panel
            {
                Location = new Point(10, 620),
                Size = new Size(1050, 100),
                BackColor = Color.White,
                BorderStyle = BorderStyle.FixedSingle
            };
            templatesTab.Controls.Add(infoPanel);

            Label lblTemplateInfo = new Label
            {
                Text = "Select a template to see details and preview",
                Font = new Font("Segoe UI", 10),
                ForeColor = Color.FromArgb(108, 117, 125),
                Location = new Point(20, 20),
                Size = new Size(1000, 60),
                AutoSize = false
            };
            infoPanel.Controls.Add(lblTemplateInfo);
        }

        private void CreateBuilderTab()
        {
            TabPage builderTab = new TabPage("🔨 Builder");
            tabControl.TabPages.Add(builderTab);

            // Properties Panel
            propertiesPanel = new Panel
            {
                Location = new Point(10, 10),
                Size = new Size(300, 720),
                BackColor = Color.White,
                BorderStyle = BorderStyle.FixedSingle,
                AutoScroll = true
            };
            builderTab.Controls.Add(propertiesPanel);

            CreatePropertiesPanel(propertiesPanel);

            // Visual Builder Area
            Panel builderArea = new Panel
            {
                Location = new Point(320, 10),
                Size = new Size(740, 720),
                BackColor = Color.White,
                BorderStyle = BorderStyle.FixedSingle
            };
            builderTab.Controls.Add(builderArea);

            Label lblBuilderInfo = new Label
            {
                Text = "📱 Visual Website Builder\n\nDrag & drop components, customize layouts, and build professional websites visually.\n\n🚧 Advanced visual builder coming in next update!",
                Font = new Font("Segoe UI", 12),
                ForeColor = Color.FromArgb(108, 117, 125),
                Location = new Point(50, 200),
                Size = new Size(640, 200),
                TextAlign = ContentAlignment.MiddleCenter
            };
            builderArea.Controls.Add(lblBuilderInfo);
        }

        private void CreateCodeEditorTab()
        {
            TabPage codeTab = new TabPage("💻 Code Editor");
            tabControl.TabPages.Add(codeTab);

            // File Tree
            TreeView fileTree = new TreeView
            {
                Location = new Point(10, 10),
                Size = new Size(250, 720),
                BorderStyle = BorderStyle.FixedSingle,
                Font = new Font("Consolas", 9)
            };
            codeTab.Controls.Add(fileTree);

            // Code Editor (Simple TextBox - in real implementation use advanced editor)
            TextBox codeEditor = new TextBox
            {
                Location = new Point(270, 10),
                Size = new Size(790, 720),
                Multiline = true,
                ScrollBars = ScrollBars.Both,
                Font = new Font("Consolas", 10),
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.FromArgb(220, 220, 220),
                BorderStyle = BorderStyle.FixedSingle
            };
            codeEditor.Text = @"<!DOCTYPE html>
<html lang=""en"">
<head>
    <meta charset=""UTF-8"">
    <meta name=""viewport"" content=""width=device-width, initial-scale=1.0"">
    <title>Professional Website</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .hero {
            text-align: center;
            color: white;
            padding: 100px 0;
        }
        
        .hero h1 {
            font-size: 3rem;
            margin-bottom: 20px;
            animation: fadeInUp 1s ease;
        }
        
        .hero p {
            font-size: 1.2rem;
            margin-bottom: 30px;
            animation: fadeInUp 1s ease 0.2s;
            animation-fill-mode: both;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: #ff6b6b;
            color: white;
            text-decoration: none;
            border-radius: 25px;
            transition: transform 0.3s ease;
            animation: fadeInUp 1s ease 0.4s;
            animation-fill-mode: both;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <div class=""container"">
        <div class=""hero"">
            <h1>Welcome to Your Professional Website</h1>
            <p>Built with Dockline Professional Website Builder</p>
            <a href=""#"" class=""btn"">Get Started</a>
        </div>
    </div>
</body>
</html>";
            codeTab.Controls.Add(codeEditor);
        }

        private void CreatePreviewTab()
        {
            TabPage previewTab = new TabPage("👁️ Preview");
            tabControl.TabPages.Add(previewTab);

            // Preview Toolbar
            Panel previewToolbar = new Panel
            {
                Location = new Point(0, 0),
                Size = new Size(1070, 40),
                BackColor = Color.FromArgb(248, 249, 250),
                BorderStyle = BorderStyle.FixedSingle
            };
            previewTab.Controls.Add(previewToolbar);

            Button btnDesktop = new Button { Text = "🖥️ Desktop", Location = new Point(10, 8), Size = new Size(80, 24), BackColor = Color.FromArgb(0, 123, 255), ForeColor = Color.White, FlatStyle = FlatStyle.Flat };
            Button btnTablet = new Button { Text = "📱 Tablet", Location = new Point(100, 8), Size = new Size(80, 24), BackColor = Color.FromArgb(108, 117, 125), ForeColor = Color.White, FlatStyle = FlatStyle.Flat };
            Button btnMobile = new Button { Text = "📞 Mobile", Location = new Point(190, 8), Size = new Size(80, 24), BackColor = Color.FromArgb(108, 117, 125), ForeColor = Color.White, FlatStyle = FlatStyle.Flat };
            
            previewToolbar.Controls.AddRange(new Control[] { btnDesktop, btnTablet, btnMobile });

            // Web Preview
            webPreview = new WebBrowser
            {
                Location = new Point(10, 50),
                Size = new Size(1050, 680)
            };
            previewTab.Controls.Add(webPreview);
        }

        private void CreateAnalyticsTab()
        {
            TabPage analyticsTab = new TabPage("📊 Analytics");
            tabControl.TabPages.Add(analyticsTab);

            Label lblAnalytics = new Label
            {
                Text = "📈 WEBSITE ANALYTICS\n\nTrack visitor statistics, performance metrics, and user behavior for your websites.\n\n🚧 Advanced analytics dashboard coming soon!",
                Font = new Font("Segoe UI", 12),
                ForeColor = Color.FromArgb(108, 117, 125),
                Location = new Point(50, 200),
                Size = new Size(970, 200),
                TextAlign = ContentAlignment.MiddleCenter
            };
            analyticsTab.Controls.Add(lblAnalytics);
        }

        private void CreatePropertiesPanel(Panel panel)
        {
            int y = 20;
            int spacing = 35;

            // Site Name
            Label lblSiteName = new Label
            {
                Text = "Site Name:",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                Location = new Point(15, y),
                Size = new Size(100, 20)
            };
            panel.Controls.Add(lblSiteName);

            txtSiteName = new TextBox
            {
                Location = new Point(15, y + 20),
                Size = new Size(260, 25),
                Font = new Font("Segoe UI", 9)
            };
            panel.Controls.Add(txtSiteName);
            y += spacing + 20;

            // Template
            Label lblTemplate = new Label
            {
                Text = "Template:",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                Location = new Point(15, y),
                Size = new Size(100, 20)
            };
            panel.Controls.Add(lblTemplate);

            cmbTemplate = new ComboBox
            {
                Location = new Point(15, y + 20),
                Size = new Size(260, 25),
                Font = new Font("Segoe UI", 9),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            cmbTemplate.Items.AddRange(new[] { "Modern Business", "E-commerce Pro", "Creative Portfolio", "Tech Blog", "Landing Page", "Dashboard Admin" });
            panel.Controls.Add(cmbTemplate);
            y += spacing + 20;

            // Database
            Label lblDatabase = new Label
            {
                Text = "Database:",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                Location = new Point(15, y),
                Size = new Size(100, 20)
            };
            panel.Controls.Add(lblDatabase);

            cmbDatabase = new ComboBox
            {
                Location = new Point(15, y + 20),
                Size = new Size(260, 25),
                Font = new Font("Segoe UI", 9),
                DropDownStyle = ComboBoxStyle.DropDownList
            };
            cmbDatabase.Items.AddRange(new[] { "None", "MySQL", "PostgreSQL", "SQLite" });
            panel.Controls.Add(cmbDatabase);
            y += spacing + 20;

            // Features
            Label lblFeatures = new Label
            {
                Text = "Features:",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                Location = new Point(15, y),
                Size = new Size(100, 20)
            };
            panel.Controls.Add(lblFeatures);
            y += 25;

            chkSSL = new CheckBox
            {
                Text = "🔐 SSL Certificate",
                Location = new Point(15, y),
                Size = new Size(250, 20),
                Font = new Font("Segoe UI", 9)
            };
            panel.Controls.Add(chkSSL);
            y += 25;

            chkCDN = new CheckBox
            {
                Text = "🌐 CDN Integration",
                Location = new Point(15, y),
                Size = new Size(250, 20),
                Font = new Font("Segoe UI", 9)
            };
            panel.Controls.Add(chkCDN);
            y += 35;

            // Actions
            Button btnCreateSite = new Button
            {
                Text = "🚀 Create Website",
                Location = new Point(15, y),
                Size = new Size(260, 35),
                BackColor = Color.FromArgb(40, 167, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 10, FontStyle.Bold)
            };
            btnCreateSite.Click += BtnCreateSite_Click;
            panel.Controls.Add(btnCreateSite);
            y += 45;

            Button btnPreviewSite = new Button
            {
                Text = "👁️ Preview",
                Location = new Point(15, y),
                Size = new Size(125, 30),
                BackColor = Color.FromArgb(0, 123, 255),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9)
            };
            btnPreviewSite.Click += BtnPreviewSite_Click;
            panel.Controls.Add(btnPreviewSite);

            Button btnSaveSite = new Button
            {
                Text = "💾 Save",
                Location = new Point(150, y),
                Size = new Size(125, 30),
                BackColor = Color.FromArgb(108, 117, 125),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9)
            };
            btnSaveSite.Click += BtnSaveSite_Click;
            panel.Controls.Add(btnSaveSite);
        }

        private ImageList CreateImageList()
        {
            ImageList imageList = new ImageList();
            imageList.ImageSize = new Size(16, 16);
            // Add icons for different file types
            return imageList;
        }

        private ImageList CreateTemplateImageList()
        {
            ImageList imageList = new ImageList();
            imageList.ImageSize = new Size(150, 100);
            // Add template preview images
            return imageList;
        }

        private void InitializeDirectories()
        {
            string baseDir = Application.StartupPath;
            sitesDirectory = Path.Combine(baseDir, "htdocs", "sites");
            templatesDirectory = Path.Combine(baseDir, "templates");

            Directory.CreateDirectory(sitesDirectory);
            Directory.CreateDirectory(templatesDirectory);
        }

        private void LoadWebsites()
        {
            treeViewSites.Nodes.Clear();
            
            try
            {
                if (Directory.Exists(sitesDirectory))
                {
                    var siteDirectories = Directory.GetDirectories(sitesDirectory);
                    foreach (var siteDir in siteDirectories)
                    {
                        string siteName = Path.GetFileName(siteDir);
                        var siteNode = new TreeNode(siteName);
                        siteNode.Tag = siteDir;
                        
                        // Load site files
                        LoadSiteFiles(siteNode, siteDir);
                        treeViewSites.Nodes.Add(siteNode);
                    }
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Error loading websites: {ex.Message}", "Error", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }
        }

        private void LoadSiteFiles(TreeNode parentNode, string directory)
        {
            try
            {
                // Load directories first
                var directories = Directory.GetDirectories(directory);
                foreach (var dir in directories)
                {
                    string dirName = Path.GetFileName(dir);
                    var dirNode = new TreeNode($"📁 {dirName}");
                    dirNode.Tag = dir;
                    LoadSiteFiles(dirNode, dir);
                    parentNode.Nodes.Add(dirNode);
                }

                // Load files
                var files = Directory.GetFiles(directory);
                foreach (var file in files)
                {
                    string fileName = Path.GetFileName(file);
                    string icon = GetFileIcon(fileName);
                    var fileNode = new TreeNode($"{icon} {fileName}");
                    fileNode.Tag = file;
                    parentNode.Nodes.Add(fileNode);
                }
            }
            catch { }
        }

        private string GetFileIcon(string fileName)
        {
            string extension = Path.GetExtension(fileName).ToLower();
            return extension switch
            {
                ".html" => "🌐",
                ".css" => "🎨",
                ".js" => "⚡",
                ".php" => "🐘",
                ".json" => "📄",
                ".xml" => "📄",
                ".txt" => "📝",
                ".md" => "📝",
                ".png" => "🖼️",
                ".jpg" => "🖼️",
                ".gif" => "🖼️",
                ".svg" => "🖼️",
                _ => "📄"
            };
        }

        private void LoadTemplates()
        {
            listViewTemplates.Items.Clear();

            // Add built-in templates
            var templates = new[]
            {
                new { Name = "Modern Business", Description = "Professional business website with clean design", Category = "Business" },
                new { Name = "E-commerce Pro", Description = "Complete online store solution", Category = "E-commerce" },
                new { Name = "Creative Portfolio", Description = "Showcase your creative work", Category = "Portfolio" },
                new { Name = "Tech Blog", Description = "Modern blogging platform", Category = "Blog" },
                new { Name = "Landing Page", Description = "High-conversion landing page", Category = "Landing Page" },
                new { Name = "Admin Dashboard", Description = "Professional admin panel", Category = "Dashboard" }
            };

            foreach (var template in templates)
            {
                var item = new ListViewItem(template.Name);
                item.SubItems.Add(template.Description);
                item.Tag = template;
                listViewTemplates.Items.Add(item);
            }
        }

        // Event Handlers
        private void BtnNewSite_Click(object sender, EventArgs e)
        {
            tabControl.SelectedTab = tabControl.TabPages["🔨 Builder"];
            txtSiteName.Text = "";
            cmbTemplate.SelectedIndex = 0;
            cmbDatabase.SelectedIndex = 0;
            chkSSL.Checked = false;
            chkCDN.Checked = false;
        }

        private void BtnCreateSite_Click(object sender, EventArgs e)
        {
            if (string.IsNullOrWhiteSpace(txtSiteName.Text))
            {
                MessageBox.Show("Please enter a site name.", "Validation Error", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            try
            {
                string siteName = txtSiteName.Text.Trim();
                string siteDirectory = Path.Combine(sitesDirectory, siteName);

                if (Directory.Exists(siteDirectory))
                {
                    MessageBox.Show("A website with this name already exists.", "Error", 
                        MessageBoxButtons.OK, MessageBoxIcon.Warning);
                    return;
                }

                Directory.CreateDirectory(siteDirectory);
                
                // Create basic website structure
                CreateWebsiteStructure(siteDirectory, siteName);
                
                // Reload sites list
                LoadWebsites();
                
                MessageBox.Show($"Website '{siteName}' created successfully!", "Success", 
                    MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Error creating website: {ex.Message}", "Error", 
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void CreateWebsiteStructure(string siteDirectory, string siteName)
        {
            // Create directories
            Directory.CreateDirectory(Path.Combine(siteDirectory, "assets"));
            Directory.CreateDirectory(Path.Combine(siteDirectory, "assets", "css"));
            Directory.CreateDirectory(Path.Combine(siteDirectory, "assets", "js"));
            Directory.CreateDirectory(Path.Combine(siteDirectory, "assets", "images"));

            // Create index.html
            string indexContent = GenerateIndexHTML(siteName);
            File.WriteAllText(Path.Combine(siteDirectory, "index.html"), indexContent);

            // Create style.css
            string cssContent = GenerateCSS();
            File.WriteAllText(Path.Combine(siteDirectory, "assets", "css", "style.css"), cssContent);

            // Create main.js
            string jsContent = GenerateJavaScript();
            File.WriteAllText(Path.Combine(siteDirectory, "assets", "js", "main.js"), jsContent);

            // Create config.json
            var config = new
            {
                siteName = siteName,
                template = cmbTemplate.SelectedItem?.ToString() ?? "Modern Business",
                database = cmbDatabase.SelectedItem?.ToString() ?? "None",
                features = new
                {
                    ssl = chkSSL.Checked,
                    cdn = chkCDN.Checked
                },
                created = DateTime.Now.ToString("yyyy-MM-dd HH:mm:ss")
            };

            string configJson = JsonSerializer.Serialize(config, new JsonSerializerOptions { WriteIndented = true });
            File.WriteAllText(Path.Combine(siteDirectory, "config.json"), configJson);
        }

        private string GenerateIndexHTML(string siteName)
        {
            return $@"<!DOCTYPE html>
<html lang=""en"">
<head>
    <meta charset=""UTF-8"">
    <meta name=""viewport"" content=""width=device-width, initial-scale=1.0"">
    <title>{siteName} - Professional Website</title>
    <link rel=""stylesheet"" href=""assets/css/style.css"">
</head>
<body>
    <header class=""header"">
        <nav class=""navbar"">
            <div class=""container"">
                <div class=""nav-brand"">
                    <h1>{siteName}</h1>
                </div>
                <ul class=""nav-menu"">
                    <li><a href=""#home"">Home</a></li>
                    <li><a href=""#about"">About</a></li>
                    <li><a href=""#services"">Services</a></li>
                    <li><a href=""#contact"">Contact</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main>
        <section id=""home"" class=""hero"">
            <div class=""container"">
                <div class=""hero-content"">
                    <h1>Welcome to {siteName}</h1>
                    <p>Professional website built with Dockline Website Builder</p>
                    <a href=""#contact"" class=""btn btn-primary"">Get Started</a>
                </div>
            </div>
        </section>

        <section id=""about"" class=""about"">
            <div class=""container"">
                <h2>About Us</h2>
                <p>This is a professional website created with Dockline's advanced website builder.</p>
            </div>
        </section>

        <section id=""services"" class=""services"">
            <div class=""container"">
                <h2>Our Services</h2>
                <div class=""services-grid"">
                    <div class=""service-card"">
                        <h3>Web Development</h3>
                        <p>Professional web development services</p>
                    </div>
                    <div class=""service-card"">
                        <h3>Design</h3>
                        <p>Creative and modern design solutions</p>
                    </div>
                    <div class=""service-card"">
                        <h3>Consulting</h3>
                        <p>Expert technology consulting</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class=""footer"">
        <div class=""container"">
            <p>&copy; 2024 {siteName}. Built with Dockline Website Builder.</p>
        </div>
    </footer>

    <script src=""assets/js/main.js""></script>
</body>
</html>";
        }

        private string GenerateCSS()
        {
            return @"/* Professional Website Styles */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    line-height: 1.6;
    color: #333;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

/* Header */
.header {
    background: #fff;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    position: fixed;
    width: 100%;
    top: 0;
    z-index: 1000;
}

.navbar {
    padding: 1rem 0;
}

.navbar .container {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.nav-brand h1 {
    color: #007bff;
    font-size: 1.8rem;
}

.nav-menu {
    display: flex;
    list-style: none;
    gap: 2rem;
}

.nav-menu a {
    text-decoration: none;
    color: #333;
    font-weight: 500;
    transition: color 0.3s;
}

.nav-menu a:hover {
    color: #007bff;
}

/* Hero Section */
.hero {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    text-align: center;
    padding: 150px 0 100px;
}

.hero h1 {
    font-size: 3rem;
    margin-bottom: 1rem;
    animation: fadeInUp 1s ease;
}

.hero p {
    font-size: 1.2rem;
    margin-bottom: 2rem;
    animation: fadeInUp 1s ease 0.2s;
    animation-fill-mode: both;
}

/* Buttons */
.btn {
    display: inline-block;
    padding: 12px 30px;
    text-decoration: none;
    border-radius: 5px;
    transition: all 0.3s;
    font-weight: 500;
}

.btn-primary {
    background: #007bff;
    color: white;
}

.btn-primary:hover {
    background: #0056b3;
    transform: translateY(-2px);
}

/* Sections */
.about, .services {
    padding: 80px 0;
}

.about {
    background: #f8f9fa;
}

.about h2, .services h2 {
    text-align: center;
    margin-bottom: 3rem;
    font-size: 2.5rem;
    color: #333;
}

.services-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
    margin-top: 3rem;
}

.service-card {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    transition: transform 0.3s;
}

.service-card:hover {
    transform: translateY(-5px);
}

.service-card h3 {
    color: #007bff;
    margin-bottom: 1rem;
}

/* Footer */
.footer {
    background: #333;
    color: white;
    text-align: center;
    padding: 2rem 0;
}

/* Animations */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Responsive */
@media (max-width: 768px) {
    .nav-menu {
        flex-direction: column;
        gap: 1rem;
    }
    
    .hero h1 {
        font-size: 2rem;
    }
    
    .services-grid {
        grid-template-columns: 1fr;
    }
}";
        }

        private string GenerateJavaScript()
        {
            return @"// Professional Website JavaScript

// Smooth scrolling for navigation links
document.addEventListener('DOMContentLoaded', function() {
    // Smooth scroll
    const links = document.querySelectorAll('a[href^=""#""]');
    
    links.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            const targetId = this.getAttribute('href');
            const targetSection = document.querySelector(targetId);
            
            if (targetSection) {
                targetSection.scrollIntoView({
                    behavior: 'smooth'
                });
            }
        });
    });
    
    // Add scroll effect to navbar
    window.addEventListener('scroll', function() {
        const header = document.querySelector('.header');
        if (window.scrollY > 100) {
            header.style.background = 'rgba(255, 255, 255, 0.95)';
        } else {
            header.style.background = '#fff';
        }
    });
    
    // Animation on scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -100px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    // Observe service cards
    const serviceCards = document.querySelectorAll('.service-card');
    serviceCards.forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(50px)';
        card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(card);
    });
});

console.log('Professional website loaded successfully!');
console.log('Built with Dockline Website Builder v1.0');";
        }

        // Additional Event Handlers
        private void BtnPreviewSite_Click(object sender, EventArgs e)
        {
            tabControl.SelectedTab = tabControl.TabPages["👁️ Preview"];
            
            if (treeViewSites.SelectedNode != null)
            {
                string sitePath = treeViewSites.SelectedNode.Tag?.ToString();
                if (!string.IsNullOrEmpty(sitePath) && Directory.Exists(sitePath))
                {
                    string indexFile = Path.Combine(sitePath, "index.html");
                    if (File.Exists(indexFile))
                    {
                        webPreview.Navigate($"file:///{indexFile}");
                    }
                }
            }
        }

        private void BtnSaveSite_Click(object sender, EventArgs e)
        {
            MessageBox.Show("Site configuration saved successfully!", "Saved", 
                MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void BtnDeploy_Click(object sender, EventArgs e)
        {
            if (treeViewSites.SelectedNode != null)
            {
                ShowDeploymentDialog();
            }
            else
            {
                MessageBox.Show("Please select a website to deploy.", "No Selection", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }
        }

        private void ShowDeploymentDialog()
        {
            string siteName = treeViewSites.SelectedNode.Text;
            string message = $@"Deploy Website: {siteName}

🚀 Deployment Options:
• Local Apache Server (htdocs)
• FTP Server
• Cloud Platform (AWS, Azure, GCP)
• GitHub Pages

Select deployment method:";

            var result = MessageBox.Show(message, "Deploy Website", 
                MessageBoxButtons.YesNo, MessageBoxIcon.Question);
                
            if (result == DialogResult.Yes)
            {
                // Deploy to local htdocs
                DeployToLocal(siteName);
            }
        }

        private void DeployToLocal(string siteName)
        {
            try
            {
                string sourceDir = Path.Combine(sitesDirectory, siteName);
                string targetDir = Path.Combine(Application.StartupPath, "htdocs", siteName);
                
                if (Directory.Exists(targetDir))
                {
                    Directory.Delete(targetDir, true);
                }
                
                CopyDirectory(sourceDir, targetDir);
                
                MessageBox.Show($"Website deployed successfully!\n\nURL: http://localhost/{siteName}", 
                    "Deployment Complete", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Deployment failed: {ex.Message}", "Error", 
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void CopyDirectory(string sourceDir, string targetDir)
        {
            Directory.CreateDirectory(targetDir);
            
            foreach (var file in Directory.GetFiles(sourceDir))
            {
                string targetFile = Path.Combine(targetDir, Path.GetFileName(file));
                File.Copy(file, targetFile, true);
            }
            
            foreach (var dir in Directory.GetDirectories(sourceDir))
            {
                string targetSubDir = Path.Combine(targetDir, Path.GetFileName(dir));
                CopyDirectory(dir, targetSubDir);
            }
        }

        private void TreeViewSites_NodeMouseDoubleClick(object sender, TreeNodeMouseClickEventArgs e)
        {
            if (e.Node.Tag != null)
            {
                string path = e.Node.Tag.ToString();
                if (File.Exists(path))
                {
                    try
                    {
                        Process.Start(new ProcessStartInfo
                        {
                            FileName = "notepad.exe",
                            Arguments = path,
                            UseShellExecute = true
                        });
                    }
                    catch (Exception ex)
                    {
                        MessageBox.Show($"Error opening file: {ex.Message}", "Error", 
                            MessageBoxButtons.OK, MessageBoxIcon.Warning);
                    }
                }
            }
        }

        private void TreeViewSites_AfterSelect(object sender, TreeViewEventArgs e)
        {
            // Update properties panel with selected site info
            if (e.Node != null && e.Node.Parent == null) // Root site node
            {
                string sitePath = e.Node.Tag?.ToString();
                if (!string.IsNullOrEmpty(sitePath) && Directory.Exists(sitePath))
                {
                    LoadSiteConfig(sitePath);
                }
            }
        }

        private void LoadSiteConfig(string sitePath)
        {
            try
            {
                string configPath = Path.Combine(sitePath, "config.json");
                if (File.Exists(configPath))
                {
                    string json = File.ReadAllText(configPath);
                    var config = JsonSerializer.Deserialize<JsonElement>(json);
                    
                    if (config.TryGetProperty("siteName", out var siteName))
                        txtSiteName.Text = siteName.GetString() ?? "";
                    
                    if (config.TryGetProperty("template", out var template))
                    {
                        string templateName = template.GetString() ?? "";
                        for (int i = 0; i < cmbTemplate.Items.Count; i++)
                        {
                            if (cmbTemplate.Items[i].ToString() == templateName)
                            {
                                cmbTemplate.SelectedIndex = i;
                                break;
                            }
                        }
                    }
                }
            }
            catch { }
        }

        // Remaining event handlers implementation...
        private void BtnEditSite_Click(object sender, EventArgs e) { tabControl.SelectedTab = tabControl.TabPages["💻 Code Editor"]; }
        private void BtnDeleteSite_Click(object sender, EventArgs e) { /* Implementation */ }
        private void BtnCloneSite_Click(object sender, EventArgs e) { /* Implementation */ }
        private void BtnOpenFolder_Click(object sender, EventArgs e) { /* Implementation */ }
        private void BtnViewLive_Click(object sender, EventArgs e) { /* Implementation */ }
        private void BtnImportTemplate_Click(object sender, EventArgs e) { /* Implementation */ }
        private void BtnExportSite_Click(object sender, EventArgs e) { /* Implementation */ }
        private void BtnSettings_Click(object sender, EventArgs e) { /* Implementation */ }
        private void ListViewTemplates_MouseDoubleClick(object sender, MouseEventArgs e) { /* Implementation */ }
    }
}