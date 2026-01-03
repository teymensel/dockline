using System;
using System.Collections.Generic;
using System.Diagnostics;
using System.Drawing;
using System.IO;
using System.Linq;
using System.Windows.Forms;
using Microsoft.Win32;
using System.Net.NetworkInformation;
using System.Text.RegularExpressions;

namespace DocklineGUI
{
    public partial class MainForm : Form
    {
        private NotifyIcon trayIcon;
        private ContextMenuStrip trayMenu;
        private ToolStripMenuItem startApacheItem;
        private ToolStripMenuItem startMySQLItem;
        private ToolStripMenuItem showWindowItem;
        private ToolStripMenuItem exitItem;
        
        private Process apacheProcess;
        private Process mysqlProcess;
        private Process filezillaProcess;
        
        private string docklinePath;
        private string apacheExe;
        private string mysqlExe;
        private string filezillaExe;
        private System.Windows.Forms.Timer statusTimer;

        // Language system
        private string currentLanguage = "tr";
        private Dictionary<string, Dictionary<string, string>> translations;

        // UI Controls
        private Button btnStartApache;
        private Button btnStartMySQL;
        private Button btnStartFileZilla;
        private Label lblApacheStatus;
        private Label lblMySQLStatus;
        private Label lblFileZillaStatus;
        private Label lblApachePID;
        private Label lblMySQLPID;
        private Label lblFileZillaPID;
        private Label lblApachePorts;
        private Label lblMySQLPorts;
        private Label lblFileZillaPorts;
        private Label lblTitle;
        private RichTextBox txtLog;
        private Button btnConfig;
        private Button btnExplorer;
        private Button btnServices;
        private CheckBox chkApache;
        private CheckBox chkMySQL;
        private CheckBox chkFileZilla;
        private GroupBox servicesGroup;
        private GroupBox logGroup;
        private Panel actionPanel;

        public MainForm()
        {
            InitializeTranslations();
            InitializeComponent();
            InitializePaths();
            InitializeTrayIcon();
            StartStatusTimer();
            CheckServicesStatus();
            
            // Otomatik başlatma kontrolü
            if (chkApache != null && chkApache.Checked)
            {
                System.Threading.Thread.Sleep(500);
                StartApache_Click(null, null);
            }
            
            if (chkMySQL != null && chkMySQL.Checked)
            {
                System.Threading.Thread.Sleep(1000);
                StartMySQL_Click(null, null);
            }
            
            if (chkFileZilla != null && chkFileZilla.Checked)
            {
                System.Threading.Thread.Sleep(1500);
                StartFileZilla_Click(null, null);
            }
        }

        private void InitializeTranslations()
        {
            translations = new Dictionary<string, Dictionary<string, string>>();
            
            // Turkish translations
            translations["tr"] = new Dictionary<string, string>
            {
                ["modules"] = "Modüller",
                ["service"] = "Servis",
                ["module"] = "Modül",
                ["actions"] = "İşlemler",
                ["config"] = "Yapılandırma",
                ["shell"] = "Komut İstemi",
                ["explorer"] = "Dosya Yöneticisi",
                ["services"] = "Servisler",
                ["help"] = "Yardım",
                ["settings"] = "Ayarlar",
                ["quit"] = "Çıkış",
                ["log"] = "Log",
                ["change_language"] = "Dil Değiştir",
                ["analytics"] = "Analizler",
                ["monitor"] = "Sistem Monitörü",
                ["security"] = "Güvenlik Yönetimi",
                ["netstat"] = "Ağ Durumu",
                ["start"] = "Başlat",
                ["stop"] = "Durdur",
                ["admin"] = "Yönetici",
                ["logs"] = "Loglar",
                ["editor"] = "Editör",
                ["browser"] = "Tarayıcı",
                ["abort"] = "İptal",
                ["save"] = "Kaydet",
                ["language_changed"] = "Dil Değiştirildi",
                ["restart_required"] = "Değişikliklerin etkili olması için uygulamayı yeniden başlatmanız gerekiyor.",
                ["restart_now"] = "Şimdi Yeniden Başlat",
                ["restart_later"] = "Daha Sonra",
                ["configuration_saved"] = "Yapılandırma ayarları başarıyla kaydedildi!",
                ["language_set_to"] = "Dil şu şekilde ayarlandı:",
                ["pid"] = "PID",
                ["port"] = "Port"
            };
            
            // English translations
            translations["en"] = new Dictionary<string, string>
            {
                ["modules"] = "Modules",
                ["service"] = "Service",
                ["module"] = "Module",
                ["actions"] = "Actions",
                ["config"] = "Config",
                ["shell"] = "Shell",
                ["explorer"] = "Explorer",
                ["services"] = "Services",
                ["help"] = "Help",
                ["settings"] = "Settings",
                ["quit"] = "Quit",
                ["log"] = "Log",
                ["change_language"] = "Change Language",
                ["analytics"] = "Analytics",
                ["monitor"] = "System Monitor",
                ["security"] = "Security Management",
                ["netstat"] = "Network Status",
                ["start"] = "Start",
                ["stop"] = "Stop",
                ["admin"] = "Admin",
                ["logs"] = "Logs",
                ["editor"] = "Editor",
                ["browser"] = "Browser",
                ["abort"] = "Abort",
                ["save"] = "Save",
                ["language_changed"] = "Language Changed",
                ["restart_required"] = "You need to restart the application for changes to take effect.",
                ["restart_now"] = "Restart Now",
                ["restart_later"] = "Later",
                ["configuration_saved"] = "Configuration settings saved successfully!",
                ["language_set_to"] = "Language set to:",
                ["pid"] = "PID",
                ["port"] = "Port"
            };
            
            // German translations
            translations["de"] = new Dictionary<string, string>
            {
                ["modules"] = "Module",
                ["service"] = "Dienst",
                ["module"] = "Modul",
                ["actions"] = "Aktionen",
                ["config"] = "Konfiguration",
                ["shell"] = "Terminal",
                ["explorer"] = "Explorer",
                ["services"] = "Dienste",
                ["help"] = "Hilfe",
                ["settings"] = "Einstellungen",
                ["quit"] = "Beenden",
                ["log"] = "Protokoll",
                ["change_language"] = "Sprache Ändern",
                ["analytics"] = "Analysen",
                ["monitor"] = "System Monitor",
                ["security"] = "Sicherheitsverwaltung",
                ["netstat"] = "Netzwerk Status",
                ["start"] = "Starten",
                ["stop"] = "Stoppen",
                ["admin"] = "Admin",
                ["logs"] = "Protokolle",
                ["editor"] = "Editor",
                ["browser"] = "Browser",
                ["abort"] = "Abbrechen",
                ["save"] = "Speichern",
                ["language_changed"] = "Sprache Geändert",
                ["restart_required"] = "Sie müssen die Anwendung neu starten, damit die Änderungen wirksam werden.",
                ["restart_now"] = "Jetzt Neu Starten",
                ["restart_later"] = "Später",
                ["configuration_saved"] = "Konfigurationseinstellungen erfolgreich gespeichert!",
                ["language_set_to"] = "Sprache eingestellt auf:",
                ["pid"] = "PID",
                ["port"] = "Port"
            };
            
            // French translations
            translations["fr"] = new Dictionary<string, string>
            {
                ["modules"] = "Modules",
                ["service"] = "Service",
                ["module"] = "Module",
                ["actions"] = "Actions",
                ["config"] = "Configuration",
                ["shell"] = "Terminal",
                ["explorer"] = "Explorateur",
                ["services"] = "Services",
                ["help"] = "Aide",
                ["settings"] = "Paramètres",
                ["quit"] = "Quitter",
                ["log"] = "Journal",
                ["change_language"] = "Changer la Langue",
                ["analytics"] = "Analytiques",
                ["monitor"] = "Moniteur Système",
                ["security"] = "Gestion de Sécurité",
                ["netstat"] = "État Réseau",
                ["start"] = "Démarrer",
                ["stop"] = "Arrêter",
                ["admin"] = "Admin",
                ["logs"] = "Journaux",
                ["editor"] = "Éditeur",
                ["browser"] = "Navigateur",
                ["abort"] = "Annuler",
                ["save"] = "Sauvegarder",
                ["language_changed"] = "Langue Changée",
                ["restart_required"] = "Vous devez redémarrer l'application pour que les changements prennent effet.",
                ["restart_now"] = "Redémarrer Maintenant",
                ["restart_later"] = "Plus Tard",
                ["configuration_saved"] = "Paramètres de configuration sauvegardés avec succès!",
                ["language_set_to"] = "Langue définie sur:",
                ["pid"] = "PID",
                ["port"] = "Port"
            };
            
            // Hindi translations
            translations["hi"] = new Dictionary<string, string>
            {
                ["modules"] = "मॉड्यूल",
                ["service"] = "सेवा",
                ["module"] = "मॉड्यूल",
                ["actions"] = "क्रियाएं",
                ["config"] = "कॉन्फ़िगरेशन",
                ["shell"] = "शेल",
                ["explorer"] = "एक्सप्लोरर",
                ["services"] = "सेवाएं",
                ["help"] = "सहायता",
                ["settings"] = "सेटिंग्स",
                ["quit"] = "छोड़ें",
                ["log"] = "लॉग",
                ["change_language"] = "भाषा बदलें",
                ["analytics"] = "विश्लेषिकी",
                ["monitor"] = "सिस्टम मॉनिटर",
                ["security"] = "सुरक्षा प्रबंधन",
                ["netstat"] = "नेटवर्क स्थिति",
                ["start"] = "शुरू करें",
                ["stop"] = "बंद करें",
                ["admin"] = "व्यवस्थापक",
                ["logs"] = "लॉग्स",
                ["editor"] = "संपादक",
                ["browser"] = "ब्राउज़र",
                ["abort"] = "रद्द करें",
                ["save"] = "सेव करें",
                ["language_changed"] = "भाषा बदल गई",
                ["restart_required"] = "परिवर्तनों को प्रभावी करने के लिए आपको एप्लिकेशन को पुनः प्रारंभ करना होगा।",
                ["restart_now"] = "अभी पुनः प्रारंभ करें",
                ["restart_later"] = "बाद में",
                ["configuration_saved"] = "कॉन्फ़िगरेशन सेटिंग्स सफलतापूर्वक सेव की गईं!",
                ["language_set_to"] = "भाषा सेट की गई:",
                ["pid"] = "PID",
                ["port"] = "पोर्ट"
            };
            
            // Load current language from settings
            currentLanguage = GetCurrentLanguage();
        }

        private string GetTranslation(string key, string defaultValue = "")
        {
            if (translations != null &&
                translations.ContainsKey(currentLanguage) &&
                translations[currentLanguage].ContainsKey(key))
            {
                return translations[currentLanguage][key];
            }
            return !string.IsNullOrEmpty(defaultValue) ? defaultValue : key;
        }

        private void InitializeComponent()
        {
            this.Text = "Dockline Control Panel v1.1.0";
            this.Size = new Size(880, 650);
            this.StartPosition = FormStartPosition.CenterScreen;
            this.FormBorderStyle = FormBorderStyle.Sizable;
            this.MaximizeBox = true;
            this.MinimizeBox = true;
            this.BackColor = Color.FromArgb(240, 240, 240);
            
            // Icon ayarla
            string iconPath = Path.Combine(Application.StartupPath, "icon.ico");
            if (File.Exists(iconPath))
            {
                this.Icon = new Icon(iconPath);
            }
            else
            {
                string projectIconPath = Path.Combine(docklinePath ?? "C:\\dockline", "DocklineGUI", "icon.ico");
                if (File.Exists(projectIconPath))
                {
                    this.Icon = new Icon(projectIconPath);
                }
            }

            // Ana container
            Panel mainContainer = new Panel
            {
                Dock = DockStyle.Fill,
                BackColor = Color.FromArgb(240, 240, 240),
                Padding = new Padding(10)
            };
            this.Controls.Add(mainContainer);

            // Header Section
            Panel headerPanel = new Panel
            {
                Location = new Point(5, 5),
                Size = new Size(860, 80),
                BackColor = Color.White,
                BorderStyle = BorderStyle.FixedSingle
            };
            mainContainer.Controls.Add(headerPanel);

            // Logo - gerçek icon ile
            PictureBox logoBox = new PictureBox
            {
                Location = new Point(15, 15),
                Size = new Size(50, 50),
                SizeMode = PictureBoxSizeMode.StretchImage,
                BackColor = Color.Transparent
            };
            
            // Icon yükle
            string logoPath = Path.Combine(docklinePath ?? "C:\\dockline", "DocklineGUI", "icon.png");
            if (File.Exists(logoPath))
            {
                logoBox.Image = Image.FromFile(logoPath);
            }
            else
            {
                string icoPath = Path.Combine(docklinePath ?? "C:\\dockline", "DocklineGUI", "icon.ico");
                if (File.Exists(icoPath))
                {
                    Icon icon = new Icon(icoPath);
                    logoBox.Image = icon.ToBitmap();
                }
                else
                {
                    logoBox.BackColor = Color.FromArgb(0, 122, 204); // Fallback renk
                }
            }
            headerPanel.Controls.Add(logoBox);

            // Title
            lblTitle = new Label
            {
                Text = "DOCKLINE Control Panel v.1.1.0",
                Font = new Font("Arial", 16, FontStyle.Bold),
                ForeColor = Color.FromArgb(51, 51, 51),
                Location = new Point(80, 25),
                Size = new Size(400, 30),
                TextAlign = ContentAlignment.MiddleLeft
            };
            headerPanel.Controls.Add(lblTitle);

            // Services GroupBox - XAMPP benzeri
            servicesGroup = new GroupBox
            {
                Text = GetTranslation("modules", "Modules"),
                Font = new Font("Arial", 10, FontStyle.Bold),
                Location = new Point(5, 90),
                Size = new Size(640, 220),
                BackColor = Color.White,
                ForeColor = Color.FromArgb(51, 51, 51)
            };
            mainContainer.Controls.Add(servicesGroup);

            // Table Headers - daha geniş alanlar
            int serviceCol = 15;
            int moduleCol = 100;
            int pidCol = 200;
            int portCol = 280;
            int actionsCol = 360;

            Label lblServiceHeader = new Label
            {
                Text = GetTranslation("service", "Service"),
                Font = new Font("Arial", 9, FontStyle.Bold),
                Location = new Point(serviceCol, 25),
                Size = new Size(80, 20),
                ForeColor = Color.FromArgb(64, 64, 64),
                BackColor = Color.FromArgb(250, 250, 250)
            };
            servicesGroup.Controls.Add(lblServiceHeader);

            Label lblModuleHeader = new Label
            {
                Text = GetTranslation("module", "Module"),
                Font = new Font("Arial", 9, FontStyle.Bold),
                Location = new Point(moduleCol, 25),
                Size = new Size(80, 20),
                ForeColor = Color.FromArgb(64, 64, 64),
                BackColor = Color.FromArgb(250, 250, 250)
            };
            servicesGroup.Controls.Add(lblModuleHeader);

            Label lblPIDHeader = new Label
            {
                Text = "PID(s)",
                Font = new Font("Arial", 9, FontStyle.Bold),
                Location = new Point(pidCol, 25),
                Size = new Size(60, 20),
                ForeColor = Color.FromArgb(64, 64, 64),
                BackColor = Color.FromArgb(250, 250, 250)
            };
            servicesGroup.Controls.Add(lblPIDHeader);

            Label lblPortHeader = new Label
            {
                Text = "Port(s)",
                Font = new Font("Arial", 9, FontStyle.Bold),
                Location = new Point(portCol, 25),
                Size = new Size(60, 20),
                ForeColor = Color.FromArgb(64, 64, 64),
                BackColor = Color.FromArgb(250, 250, 250)
            };
            servicesGroup.Controls.Add(lblPortHeader);

            Label lblActionsHeader = new Label
            {
                Text = GetTranslation("actions", "Actions"),
                Font = new Font("Arial", 9, FontStyle.Bold),
                Location = new Point(actionsCol, 25),
                Size = new Size(260, 20),
                ForeColor = Color.FromArgb(64, 64, 64),
                BackColor = Color.FromArgb(250, 250, 250)
            };
            servicesGroup.Controls.Add(lblActionsHeader);

            // Header altı çizgi
            Panel headerLine = new Panel
            {
                BackColor = Color.FromArgb(200, 200, 200),
                Location = new Point(10, 50),
                Size = new Size(620, 1)
            };
            servicesGroup.Controls.Add(headerLine);

            // Apache Row
            CreateServiceRow(servicesGroup, "Apache", 60, serviceCol, moduleCol, pidCol, portCol, actionsCol);
            // MySQL Row  
            CreateServiceRow(servicesGroup, "MySQL", 95, serviceCol, moduleCol, pidCol, portCol, actionsCol);
            // FileZilla Row
            CreateServiceRow(servicesGroup, "FileZilla", 130, serviceCol, moduleCol, pidCol, portCol, actionsCol);

            // Action Buttons Panel - XAMPP benzeri sağ panel (daraltıldı)
            actionPanel = new Panel
            {
                Location = new Point(660, 90),
                Size = new Size(190, 460),
                BackColor = Color.White,
                BorderStyle = BorderStyle.FixedSingle
            };
            mainContainer.Controls.Add(actionPanel);

            // Action buttons - dikey sıralı
            CreateActionButtons(actionPanel);

            // Log Panel
            logGroup = new GroupBox
            {
                Text = GetTranslation("log", "Log"),
                Font = new Font("Arial", 10, FontStyle.Bold),
                Location = new Point(5, 315),
                Size = new Size(640, 235),
                BackColor = Color.White,
                ForeColor = Color.FromArgb(51, 51, 51)
            };
            mainContainer.Controls.Add(logGroup);

            txtLog = new RichTextBox
            {
                Location = new Point(10, 25),
                Size = new Size(620, 200),
                ReadOnly = true,
                ScrollBars = RichTextBoxScrollBars.Vertical,
                BackColor = Color.FromArgb(30, 30, 30),
                ForeColor = Color.FromArgb(220, 220, 220),
                Font = new Font("Consolas", 9),
                BorderStyle = BorderStyle.FixedSingle
            };
            logGroup.Controls.Add(txtLog);

            AddLog($"[{DateTime.Now:HH:mm:ss}] Dockline Control Panel started.");
            
            // Path'leri logla
            if (!string.IsNullOrEmpty(docklinePath))
            {
                AddLog($"[{DateTime.Now:HH:mm:ss}] Dockline Path: {docklinePath}");
                AddLog($"[{DateTime.Now:HH:mm:ss}] Apache Exe: {apacheExe} (Exists: {File.Exists(apacheExe)})");
                AddLog($"[{DateTime.Now:HH:mm:ss}] MySQL Exe: {mysqlExe} (Exists: {File.Exists(mysqlExe)})");
                AddLog($"[{DateTime.Now:HH:mm:ss}] FileZilla Exe: {filezillaExe} (Exists: {File.Exists(filezillaExe)})");
            }
        }

        private void CreateServiceRow(GroupBox parent, string serviceName, int yPos, int serviceCol, int moduleCol, int pidCol, int portCol, int actionsCol)
        {
            // Checkbox
            CheckBox chk = new CheckBox
            {
                Location = new Point(serviceCol, yPos + 2),
                Size = new Size(15, 15),
                Checked = LoadAutoStart(serviceName)
            };

            // Module name
            Label lblModule = new Label
            {
                Text = serviceName,
                Font = new Font("Arial", 9),
                Location = new Point(moduleCol, yPos),
                Size = new Size(80, 20),
                ForeColor = Color.Black
            };

            // PID label
            Label lblPID = new Label
            {
                Text = "",
                Font = new Font("Arial", 8),
                Location = new Point(pidCol, yPos),
                Size = new Size(60, 20),
                ForeColor = Color.Gray
            };

            // Port label  
            Label lblPort = new Label
            {
                Text = "",
                Font = new Font("Arial", 8),
                Location = new Point(portCol, yPos),
                Size = new Size(60, 20),
                ForeColor = Color.Gray
            };

            // Start/Stop button
            Button btnStart = new Button
            {
                Text = "Start",
                Location = new Point(actionsCol, yPos - 2),
                Size = new Size(50, 24),
                BackColor = Color.FromArgb(240, 240, 240),
                ForeColor = Color.Black,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 8),
                Cursor = Cursors.Hand
            };
            btnStart.FlatAppearance.BorderColor = Color.FromArgb(200, 200, 200);

            // Admin button
            Button btnAdmin = new Button
            {
                Text = "Admin",
                Location = new Point(actionsCol + 55, yPos - 2),
                Size = new Size(50, 24),
                BackColor = Color.FromArgb(240, 240, 240),
                ForeColor = Color.Black,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 8),
                Cursor = Cursors.Hand
            };

            // Config button
            Button btnConfigService = new Button
            {
                Text = "Config",
                Location = new Point(actionsCol + 110, yPos - 2),
                Size = new Size(50, 24),
                BackColor = Color.FromArgb(240, 240, 240),
                ForeColor = Color.Black,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 8),
                Cursor = Cursors.Hand
            };

            // Logs button
            Button btnLogs = new Button
            {
                Text = "Logs",
                Location = new Point(actionsCol + 165, yPos - 2),
                Size = new Size(50, 24),
                BackColor = Color.FromArgb(240, 240, 240),
                ForeColor = Color.Black,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 8),
                Cursor = Cursors.Hand
            };

            // Service-specific configurations
            switch (serviceName)
            {
                case "Apache":
                    chkApache = chk;
                    btnStartApache = btnStart;
                    lblApachePID = lblPID;
                    lblApachePorts = lblPort;
                    lblApacheStatus = lblModule; // Status'u module label ile gösteriyoruz
                    
                    chk.CheckedChanged += ChkApache_CheckedChanged;
                    btnStart.Click += StartApache_Click;
                    btnAdmin.Click += (s, e) => {
                        try
                        {
                            Process.Start(new ProcessStartInfo
                            {
                                FileName = "http://localhost",
                                UseShellExecute = true
                            });
                        }
                        catch (Exception ex)
                        {
                            AddLog($"[{DateTime.Now:HH:mm:ss}] [Apache] Admin error: {ex.Message}");
                        }
                    };
                    break;

                case "MySQL":
                    chkMySQL = chk;
                    btnStartMySQL = btnStart;
                    lblMySQLPID = lblPID;
                    lblMySQLPorts = lblPort;
                    lblMySQLStatus = lblModule;
                    
                    chk.CheckedChanged += ChkMySQL_CheckedChanged;
                    btnStart.Click += StartMySQL_Click;
                    btnAdmin.Click += (s, e) => {
                        try
                        {
                            Process.Start(new ProcessStartInfo
                            {
                                FileName = "http://localhost/phpmyadmin",
                                UseShellExecute = true
                            });
                        }
                        catch (Exception ex)
                        {
                            AddLog($"[{DateTime.Now:HH:mm:ss}] [MySQL] Admin error: {ex.Message}");
                        }
                    };
                    break;

                case "FileZilla":
                    chkFileZilla = chk;
                    btnStartFileZilla = btnStart;
                    lblFileZillaPID = lblPID;
                    lblFileZillaPorts = lblPort;
                    lblFileZillaStatus = lblModule;
                    
                    chk.CheckedChanged += ChkFileZilla_CheckedChanged;
                    btnStart.Click += StartFileZilla_Click;
                    btnAdmin.Click += (s, e) => {
                        try
                        {
                            string interfacePath = Path.Combine(docklinePath ?? Directory.GetParent(Application.StartupPath).FullName, "filezilla", "FileZilla Server Interface.exe");
                            if (File.Exists(interfacePath))
                            {
                                Process.Start(new ProcessStartInfo
                                {
                                    FileName = interfacePath,
                                    WorkingDirectory = Path.Combine(docklinePath ?? Directory.GetParent(Application.StartupPath).FullName, "filezilla"),
                                    UseShellExecute = true
                                });
                                AddLog($"[{DateTime.Now:HH:mm:ss}] [FileZilla] Server Interface started");
                            }
                            else
                            {
                                AddLog($"[{DateTime.Now:HH:mm:ss}] [FileZilla] FileZilla Server Interface not found");
                                MessageBox.Show("FileZilla Server Interface bulunamadı!", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                            }
                        }
                        catch (Exception ex)
                        {
                            AddLog($"[{DateTime.Now:HH:mm:ss}] [FileZilla] Interface error: {ex.Message}");
                        }
                    };
                    break;
            }

            parent.Controls.AddRange(new Control[] { chk, lblModule, lblPID, lblPort, btnStart, btnAdmin, btnConfigService, btnLogs });
        }

        private void CreateActionButtons(Panel parent)
        {
            // Grup kutusu oluştur - simetrik görünüm için (daraltıldı)
            GroupBox actionGroup = new GroupBox
            {
                Text = "",
                Location = new Point(5, 10),
                Size = new Size(180, 440),
                BackColor = Color.Transparent,
                ForeColor = Color.Gray
            };
            parent.Controls.Add(actionGroup);

            int buttonY = 20;
            int buttonSpacing = 45;
            int buttonWidth = 160; // Daraltıldı
            int buttonHeight = 35;
            int buttonX = 10; // Daraltıldı

            // Config butonu - EN ÜSTTE, Mavi renkli ve özel konumda
            btnConfig = CreateActionButton(GetTranslation("config", "Config"), buttonY, buttonWidth, buttonHeight);
            btnConfig.BackColor = Color.FromArgb(0, 122, 204);
            btnConfig.ForeColor = Color.White;
            btnConfig.Location = new Point(buttonX, buttonY);
            btnConfig.Click += BtnConfig_Click;
            actionGroup.Controls.Add(btnConfig);

            // Netstat
            Button btnNetstat = CreateActionButton("Netstat", buttonY += buttonSpacing, buttonWidth, buttonHeight);
            btnNetstat.Location = new Point(buttonX, buttonY);
            btnNetstat.Click += (s, e) => {
                try
                {
                    Process.Start(new ProcessStartInfo
                    {
                        FileName = "cmd.exe",
                        Arguments = "/c start cmd /k \"netstat -ano | findstr :80 & echo. & netstat -ano | findstr :3306 & echo. & pause\"",
                        UseShellExecute = true
                    });
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Netstat] Error: {ex.Message}");
                }
            };
            actionGroup.Controls.Add(btnNetstat);

            // Shell
            Button btnShell = CreateActionButton(GetTranslation("shell", "Shell"), buttonY += buttonSpacing, buttonWidth, buttonHeight);
            btnShell.Location = new Point(buttonX, buttonY);
            btnShell.Click += (s, e) => {
                Process.Start("cmd.exe", $"/k cd /d \"{docklinePath ?? Directory.GetParent(Application.StartupPath).FullName}\"");
            };
            actionGroup.Controls.Add(btnShell);

            // File Manager
            btnExplorer = CreateActionButton(GetTranslation("explorer", "File Manager"), buttonY += buttonSpacing, buttonWidth, buttonHeight);
            btnExplorer.Location = new Point(buttonX, buttonY);
            btnExplorer.Click += (s, e) => {
                try
                {
                    string htdocsPath = Path.Combine(docklinePath ?? Directory.GetParent(Application.StartupPath).FullName, "htdocs");
                    if (Directory.Exists(htdocsPath))
                    {
                        Process.Start(new ProcessStartInfo
                        {
                            FileName = "explorer.exe",
                            Arguments = htdocsPath,
                            UseShellExecute = true
                        });
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [File Manager] Opened htdocs folder");
                    }
                    else
                    {
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [File Manager] htdocs folder not found");
                        MessageBox.Show("htdocs klasörü bulunamadı!", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                    }
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [File Manager] Error: {ex.Message}");
                }
            };
            actionGroup.Controls.Add(btnExplorer);

            // Services
            btnServices = CreateActionButton(GetTranslation("services", "Services"), buttonY += buttonSpacing, buttonWidth, buttonHeight);
            btnServices.Location = new Point(buttonX, buttonY);
            btnServices.Click += (s, e) => {
                try
                {
                    // İlk olarak normal şekilde deneme
                    ProcessStartInfo startInfo = new ProcessStartInfo
                    {
                        FileName = "services.msc",
                        UseShellExecute = true,
                        WindowStyle = ProcessWindowStyle.Normal,
                        Verb = "runas" // Admin yetkileri ile çalıştır
                    };
                    
                    Process.Start(startInfo);
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Services] Windows Services opened successfully");
                }
                catch (Exception ex)
                {
                    // İkinci deneme: mmc.exe ile açmaya çalış
                    try
                    {
                        ProcessStartInfo fallbackInfo = new ProcessStartInfo
                        {
                            FileName = "mmc.exe",
                            Arguments = "services.msc",
                            UseShellExecute = true,
                            WindowStyle = ProcessWindowStyle.Normal
                        };
                        
                        Process.Start(fallbackInfo);
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [Services] Windows Services opened via MMC");
                    }
                    catch (Exception fallbackEx)
                    {
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [Services] Both attempts failed - Primary: {ex.Message}, Fallback: {fallbackEx.Message}");
                        
                        // Son olarak cmd ile açmaya çalış
                        try
                        {
                            Process.Start(new ProcessStartInfo
                            {
                                FileName = "cmd.exe",
                                Arguments = "/c start services.msc",
                                UseShellExecute = false,
                                WindowStyle = ProcessWindowStyle.Hidden,
                                CreateNoWindow = true
                            });
                            AddLog($"[{DateTime.Now:HH:mm:ss}] [Services] Windows Services opened via CMD");
                        }
                        catch (Exception cmdEx)
                        {
                            AddLog($"[{DateTime.Now:HH:mm:ss}] [Services] All attempts failed - CMD error: {cmdEx.Message}");
                            MessageBox.Show($"Windows Services açılamadı. Tüm yöntemler başarısız oldu:\n\n" +
                                          $"1. Direct: {ex.Message}\n" +
                                          $"2. MMC: {fallbackEx.Message}\n" +
                                          $"3. CMD: {cmdEx.Message}\n\n" +
                                          "Lütfen Windows başlat menüsünden 'Services' arayarak manuel olarak açın.",
                                          "Services Açılamadı", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                        }
                    }
                }
            };
            actionGroup.Controls.Add(btnServices);

            // Help
            Button btnHelp = CreateActionButton(GetTranslation("help", "Help"), buttonY += buttonSpacing, buttonWidth, buttonHeight);
            btnHelp.Location = new Point(buttonX, buttonY);
            btnHelp.Click += (s, e) => {
                string helpText = "Dockline Control Panel v1.1.0\n\n" +
                    "Servisleri başlatmak/durdurmak için Start/Stop butonlarını kullanın.\n" +
                    "Checkbox'ları işaretleyerek servisleri otomatik başlatabilirsiniz.\n" +
                    "Admin butonları ile web arayüzlerine erişebilirsiniz.\n\n" +
                    "PID(s): Process ID'leri gösterir\n" +
                    "Port(s): Kullanılan portları gösterir";
                MessageBox.Show(helpText, "Yardım", MessageBoxButtons.OK, MessageBoxIcon.Information);
            };
            actionGroup.Controls.Add(btnHelp);

            // Settings
            Button btnSettings = CreateActionButton(GetTranslation("settings", "Settings"), buttonY += buttonSpacing, buttonWidth, buttonHeight);
            btnSettings.Location = new Point(buttonX, buttonY);
            btnSettings.Click += BtnSettings_Click;
            actionGroup.Controls.Add(btnSettings);

            // Advanced - Settings'in altında
            Button btnAdvanced = CreateActionButton("Advanced", buttonY += buttonSpacing, buttonWidth, buttonHeight);
            btnAdvanced.Location = new Point(buttonX, buttonY);
            btnAdvanced.BackColor = Color.FromArgb(108, 117, 125);
            btnAdvanced.ForeColor = Color.White;
            btnAdvanced.Click += BtnAdvanced_Click;
            actionGroup.Controls.Add(btnAdvanced);

            // Quit - Advanced'in altında, Kırmızı renkli
            Button btnQuit = CreateActionButton(GetTranslation("quit", "Quit"), buttonY += buttonSpacing, buttonWidth, buttonHeight);
            btnQuit.Location = new Point(buttonX, buttonY);
            btnQuit.BackColor = Color.FromArgb(220, 53, 69);
            btnQuit.ForeColor = Color.White;
            btnQuit.Click += Exit_Click;
            actionGroup.Controls.Add(btnQuit);
        }

        private Button CreateActionButton(string text, int y, int width, int height)
        {
            return new Button
            {
                Text = text,
                Location = new Point(15, y),
                Size = new Size(width, height),
                BackColor = Color.FromArgb(248, 249, 250),
                ForeColor = Color.FromArgb(51, 51, 51),
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 10),
                Cursor = Cursors.Hand,
                TextAlign = ContentAlignment.MiddleCenter
            };
        }

        private void InitializePaths()
        {
            // Önce C:\dockline'ı kontrol et
            if (Directory.Exists("C:\\dockline") && File.Exists("C:\\dockline\\start.bat"))
            {
                docklinePath = "C:\\dockline";
            }
            else
            {
                // Executable path'ten geri git
                string exePath = Application.ExecutablePath;
                string exeDir = Path.GetDirectoryName(exePath);
                
                // bin\Release\net8.0-windows\ -> DocklineGUI -> dockline
                while (exeDir != null)
                {
                    if (File.Exists(Path.Combine(exeDir, "start.bat")))
                    {
                        docklinePath = exeDir;
                        break;
                    }
                    
                    DirectoryInfo parent = Directory.GetParent(exeDir);
                    if (parent == null) break;
                    exeDir = parent.FullName;
                }
                
                // Hala bulunamadıysa son çare
                if (string.IsNullOrEmpty(docklinePath))
                {
                    docklinePath = "C:\\dockline";
                }
            }
            
            apacheExe = Path.Combine(docklinePath, "apache", "bin", "httpd.exe");
            mysqlExe = Path.Combine(docklinePath, "mysql", "bin", "mysqld.exe");
            filezillaExe = Path.Combine(docklinePath, "filezilla", "FileZilla server.exe");
        }

        private void InitializeTrayIcon()
        {
            trayMenu = new ContextMenuStrip();
            
            startApacheItem = new ToolStripMenuItem("Apache Başlat");
            startApacheItem.Click += StartApache_Click;
            trayMenu.Items.Add(startApacheItem);
            
            trayMenu.Items.Add(new ToolStripSeparator());
            
            startMySQLItem = new ToolStripMenuItem("MySQL Başlat");
            startMySQLItem.Click += StartMySQL_Click;
            trayMenu.Items.Add(startMySQLItem);
            
            trayMenu.Items.Add(new ToolStripSeparator());
            
            ToolStripMenuItem startFileZillaItem = new ToolStripMenuItem("FileZilla Başlat");
            startFileZillaItem.Click += StartFileZilla_Click;
            trayMenu.Items.Add(startFileZillaItem);
            
            trayMenu.Items.Add(new ToolStripSeparator());
            
            showWindowItem = new ToolStripMenuItem("Pencereyi Göster");
            showWindowItem.Click += ShowWindow_Click;
            trayMenu.Items.Add(showWindowItem);
            
            exitItem = new ToolStripMenuItem("Çıkış");
            exitItem.Click += Exit_Click;
            trayMenu.Items.Add(exitItem);

            trayIcon = new NotifyIcon();
            
            // Icon'u yükle
            string iconPath = Path.Combine(docklinePath ?? "C:\\dockline", "icon.ico");
            if (File.Exists(iconPath))
            {
                trayIcon.Icon = new Icon(iconPath);
            }
            else
            {
                // Alternatif: proje klasöründen dene
                string projectIconPath = Path.Combine(Path.GetDirectoryName(Application.ExecutablePath) ?? "", "icon.ico");
                if (File.Exists(projectIconPath))
                {
                    trayIcon.Icon = new Icon(projectIconPath);
                }
                else
                {
                    trayIcon.Icon = SystemIcons.Application;
                }
            }
            
            trayIcon.ContextMenuStrip = trayMenu;
            trayIcon.Text = "Dockline Control Panel";
            trayIcon.Visible = true;
            trayIcon.DoubleClick += TrayIcon_DoubleClick;
        }

        private void StartStatusTimer()
        {
            statusTimer = new System.Windows.Forms.Timer();
            statusTimer.Interval = 3000; // 3 saniyede bir kontrol et
            statusTimer.Tick += StatusTimer_Tick;
            statusTimer.Start();
        }

        private void StatusTimer_Tick(object sender, EventArgs e)
        {
            CheckServicesStatus();
        }

        private void CheckServicesStatus()
        {
            bool apacheRunning = IsProcessRunning("httpd");
            bool mysqlRunning = IsProcessRunning("mysqld");
            bool filezillaRunning = IsProcessRunning("FileZilla server");

            // Tray menu
            startApacheItem.Text = apacheRunning ? "Apache Durdur" : "Apache Başlat";
            startMySQLItem.Text = mysqlRunning ? "MySQL Durdur" : "MySQL Başlat";

            // Apache
            if (btnStartApache != null)
            {
                btnStartApache.Text = apacheRunning ? "Stop" : "Start";
                if (lblApacheStatus != null)
                {
                    lblApacheStatus.Text = "Apache";
                    lblApacheStatus.ForeColor = apacheRunning ? Color.Green : Color.Black;
                }
                
                if (lblApachePID != null)
                {
                    lblApachePID.Text = apacheRunning ? GetProcessPIDs("httpd") : "";
                }
                
                if (lblApachePorts != null)
                {
                    lblApachePorts.Text = apacheRunning ? "80, 443" : "";
                }
            }

            // MySQL
            if (btnStartMySQL != null)
            {
                btnStartMySQL.Text = mysqlRunning ? "Stop" : "Start";
                if (lblMySQLStatus != null)
                {
                    lblMySQLStatus.Text = "MySQL";
                    lblMySQLStatus.ForeColor = mysqlRunning ? Color.Green : Color.Black;
                }
                
                if (lblMySQLPID != null)
                {
                    lblMySQLPID.Text = mysqlRunning ? GetProcessPIDs("mysqld") : "";
                }
                
                if (lblMySQLPorts != null)
                {
                    lblMySQLPorts.Text = mysqlRunning ? "3306" : "";
                }
            }

            // FileZilla
            if (btnStartFileZilla != null)
            {
                btnStartFileZilla.Text = filezillaRunning ? "Stop" : "Start";
                if (lblFileZillaStatus != null)
                {
                    lblFileZillaStatus.Text = "FileZilla";
                    lblFileZillaStatus.ForeColor = filezillaRunning ? Color.Green : Color.Black;
                }
                
                if (lblFileZillaPID != null)
                {
                    lblFileZillaPID.Text = filezillaRunning ? GetProcessPIDs("FileZilla server") : "";
                }
                
                if (lblFileZillaPorts != null)
                {
                    lblFileZillaPorts.Text = filezillaRunning ? "21, 14147" : "";
                }
            }

            string status = "Dockline";
            if (apacheRunning) status += " [Apache: ✓]";
            if (mysqlRunning) status += " [MySQL: ✓]";
            if (filezillaRunning) status += " [FileZilla: ✓]";
            
            trayIcon.Text = status;
        }

        private string GetProcessPIDs(string processName)
        {
            try
            {
                Process[] processes = Process.GetProcessesByName(processName);
                if (processes.Length > 0)
                {
                    return string.Join(", ", processes.Select(p => p.Id.ToString()));
                }
            }
            catch { }
            return "";
        }

        private bool IsProcessRunning(string processName)
        {
            Process[] processes = Process.GetProcessesByName(processName);
            return processes.Length > 0;
        }

        private void StartApache_Click(object sender, EventArgs e)
        {
            bool isRunning = IsProcessRunning("httpd");
            
            if (isRunning)
            {
                // Stop Apache
                try
                {
                    Process[] processes = Process.GetProcessesByName("httpd");
                    if (processes.Length > 0)
                    {
                        foreach (Process proc in processes)
                        {
                            AddLog($"[{DateTime.Now:HH:mm:ss}] [Apache] Attempting to stop Apache (PID: {proc.Id})");
                            proc.Kill();
                        }
                        System.Threading.Thread.Sleep(500);
                        CheckServicesStatus();
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [Apache] Status change detected: stopped");
                    }
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Apache] Error: {ex.Message}");
                    MessageBox.Show($"Apache durdurulamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
            else
            {
                // Start Apache
                if (File.Exists(apacheExe))
                {
                    try
                    {
                        ProcessStartInfo startInfo = new ProcessStartInfo
                        {
                            FileName = apacheExe,
                            Arguments = $"-f \"{Path.Combine(docklinePath, "apache", "conf", "httpd.conf")}\"",
                            WorkingDirectory = Path.Combine(docklinePath, "apache", "bin"),
                            WindowStyle = ProcessWindowStyle.Hidden,
                            UseShellExecute = false
                        };
                        
                        apacheProcess = Process.Start(startInfo);
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [Apache] Attempting to start Apache app...");
                        System.Threading.Thread.Sleep(1000);
                        CheckServicesStatus();
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [Apache] Status change detected: running");
                    }
                    catch (Exception ex)
                    {
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [Apache] Error: {ex.Message}");
                        MessageBox.Show($"Apache başlatılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                    }
                }
                else
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Apache] Error: Apache executable not found");
                    MessageBox.Show("Apache bulunamadı!", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
        }

        private void StartMySQL_Click(object sender, EventArgs e)
        {
            bool isRunning = IsProcessRunning("mysqld");
            
            if (isRunning)
            {
                // Stop MySQL
                try
                {
                    Process[] processes = Process.GetProcessesByName("mysqld");
                    if (processes.Length > 0)
                    {
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [mysql] Attempting to stop MySQL app...");
                        foreach (Process proc in processes)
                        {
                            proc.Kill();
                        }
                        System.Threading.Thread.Sleep(500);
                        CheckServicesStatus();
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [mysql] Status change detected: stopped");
                    }
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [mysql] Error: {ex.Message}");
                    MessageBox.Show($"MySQL durdurulamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
            else
            {
                // Start MySQL
                if (File.Exists(mysqlExe))
                {
                    try
                    {
                        ProcessStartInfo startInfo = new ProcessStartInfo
                        {
                            FileName = mysqlExe,
                            Arguments = $"--defaults-file=\"{Path.Combine(docklinePath, "mysql", "my.ini")}\" --standalone",
                            WorkingDirectory = Path.Combine(docklinePath, "mysql", "bin"),
                            WindowStyle = ProcessWindowStyle.Hidden,
                            UseShellExecute = false
                        };
                        
                        mysqlProcess = Process.Start(startInfo);
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [mysql] Attempting to start MySQL app...");
                        System.Threading.Thread.Sleep(1000);
                        CheckServicesStatus();
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [mysql] Status change detected: running");
                    }
                    catch (Exception ex)
                    {
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [mysql] Error: {ex.Message}");
                        MessageBox.Show($"MySQL başlatılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                    }
                }
                else
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [mysql] Error: MySQL executable not found");
                    MessageBox.Show("MySQL bulunamadı!", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
        }

        private void StartFileZilla_Click(object sender, EventArgs e)
        {
            bool isRunning = IsProcessRunning("FileZilla server");
            
            if (isRunning)
            {
                // Stop FileZilla
                try
                {
                    Process[] processes = Process.GetProcessesByName("FileZilla server");
                    if (processes.Length > 0)
                    {
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [FileZilla] Attempting to stop FileZilla Server...");
                        foreach (Process proc in processes)
                        {
                            proc.Kill();
                        }
                        System.Threading.Thread.Sleep(500);
                        CheckServicesStatus();
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [FileZilla] Status change detected: stopped");
                    }
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [FileZilla] Error: {ex.Message}");
                    MessageBox.Show($"FileZilla durdurulamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
            else
            {
                // Start FileZilla - ve aynı zamanda Interface'i de aç
                if (File.Exists(filezillaExe))
                {
                    try
                    {
                        ProcessStartInfo startInfo = new ProcessStartInfo
                        {
                            FileName = filezillaExe,
                            WorkingDirectory = Path.Combine(docklinePath, "filezilla"),
                            WindowStyle = ProcessWindowStyle.Hidden,
                            UseShellExecute = false
                        };
                        
                        filezillaProcess = Process.Start(startInfo);
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [FileZilla] Attempting to start FileZilla Server...");
                        
                        // Interface'i de aç
                        System.Threading.Thread.Sleep(2000); // Server'ın başlaması için bekle
                        
                        string interfacePath = Path.Combine(docklinePath, "filezilla", "FileZilla Server Interface.exe");
                        if (File.Exists(interfacePath))
                        {
                            Process.Start(new ProcessStartInfo
                            {
                                FileName = interfacePath,
                                WorkingDirectory = Path.Combine(docklinePath, "filezilla"),
                                UseShellExecute = true
                            });
                            AddLog($"[{DateTime.Now:HH:mm:ss}] [FileZilla] Server Interface started automatically");
                        }
                        
                        System.Threading.Thread.Sleep(500);
                        CheckServicesStatus();
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [FileZilla] Status change detected: running");
                    }
                    catch (Exception ex)
                    {
                        AddLog($"[{DateTime.Now:HH:mm:ss}] [FileZilla] Error: {ex.Message}");
                        MessageBox.Show($"FileZilla başlatılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                    }
                }
                else
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [FileZilla] Error: FileZilla Server executable not found");
                    MessageBox.Show("FileZilla Server bulunamadı!", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
        }

        private void ChkFileZilla_CheckedChanged(object sender, EventArgs e)
        {
            if (chkFileZilla != null)
            {
                SaveAutoStart("FileZilla", chkFileZilla.Checked);
                AddLog($"[{DateTime.Now:HH:mm:ss}] [FileZilla] Auto-start: {(chkFileZilla.Checked ? "Enabled" : "Disabled")}");
            }
        }

        private void ChkApache_CheckedChanged(object sender, EventArgs e)
        {
            if (chkApache != null)
            {
                SaveAutoStart("Apache", chkApache.Checked);
                AddLog($"[{DateTime.Now:HH:mm:ss}] [Apache] Auto-start: {(chkApache.Checked ? "Enabled" : "Disabled")}");
            }
        }

        private void ChkMySQL_CheckedChanged(object sender, EventArgs e)
        {
            if (chkMySQL != null)
            {
                SaveAutoStart("MySQL", chkMySQL.Checked);
                AddLog($"[{DateTime.Now:HH:mm:ss}] [MySQL] Auto-start: {(chkMySQL.Checked ? "Enabled" : "Disabled")}");
            }
        }

        private void ShowWindow_Click(object sender, EventArgs e)
        {
            this.Show();
            this.WindowState = FormWindowState.Normal;
            this.BringToFront();
        }

        private void TrayIcon_DoubleClick(object sender, EventArgs e)
        {
            ShowWindow_Click(sender, e);
        }

        private void Exit_Click(object sender, EventArgs e)
        {
            // Servisleri durdur
            try
            {
                Process[] apacheProcesses = Process.GetProcessesByName("httpd");
                foreach (Process proc in apacheProcesses)
                {
                    proc.Kill();
                }
                
                Process[] mysqlProcesses = Process.GetProcessesByName("mysqld");
                foreach (Process proc in mysqlProcesses)
                {
                    proc.Kill();
                }

                Process[] filezillaProcesses = Process.GetProcessesByName("FileZilla server");
                foreach (Process proc in filezillaProcesses)
                {
                    proc.Kill();
                }
            }
            catch { }

            trayIcon.Visible = false;
            Application.Exit();
        }

        protected override void OnFormClosing(FormClosingEventArgs e)
        {
            if (e.CloseReason == CloseReason.UserClosing)
            {
                e.Cancel = true;
                this.Hide();
                this.WindowState = FormWindowState.Minimized;
                this.ShowInTaskbar = false;
            }
            base.OnFormClosing(e);
        }

        private void SaveAutoStart(string service, bool enabled)
        {
            try
            {
                string configPath = Path.Combine(
                    Environment.GetFolderPath(Environment.SpecialFolder.ApplicationData),
                    "Dockline",
                    "autostart.ini"
                );
                
                Directory.CreateDirectory(Path.GetDirectoryName(configPath));
                
                var lines = new List<string>();
                if (File.Exists(configPath))
                {
                    lines = File.ReadAllLines(configPath).ToList();
                }
                
                // Mevcut ayarı güncelle veya ekle
                bool found = false;
                for (int i = 0; i < lines.Count; i++)
                {
                    if (lines[i].StartsWith($"{service}="))
                    {
                        lines[i] = $"{service}={enabled}";
                        found = true;
                        break;
                    }
                }
                
                if (!found)
                {
                    lines.Add($"{service}={enabled}");
                }
                
                File.WriteAllLines(configPath, lines);
            }
            catch (Exception ex)
            {
                AddLog($"[{DateTime.Now:HH:mm:ss}] [Config] Error saving auto-start: {ex.Message}");
            }
        }

        private bool LoadAutoStart(string service)
        {
            try
            {
                string configPath = Path.Combine(
                    Environment.GetFolderPath(Environment.SpecialFolder.ApplicationData),
                    "Dockline",
                    "autostart.ini"
                );
                
                if (File.Exists(configPath))
                {
                    var lines = File.ReadAllLines(configPath);
                    foreach (var line in lines)
                    {
                        if (line.StartsWith($"{service}="))
                        {
                            return line.Split('=')[1].Trim().ToLower() == "true";
                        }
                    }
                }
            }
            catch (Exception ex)
            {
                AddLog($"[{DateTime.Now:HH:mm:ss}] [Config] Error loading auto-start: {ex.Message}");
            }
            
            return false;
        }

        private void BtnServices_Click(object sender, EventArgs e)
        {
            try
            {
                Process.Start(new ProcessStartInfo
                {
                    FileName = "services.msc",
                    UseShellExecute = true,
                    WindowStyle = ProcessWindowStyle.Normal
                });
                AddLog($"[{DateTime.Now:HH:mm:ss}] [Services] Windows Services opened");
            }
            catch (Exception ex)
            {
                AddLog($"[{DateTime.Now:HH:mm:ss}] [Services] Error: {ex.Message}");
                MessageBox.Show($"Windows Services açılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void BtnSettings_Click(object sender, EventArgs e)
        {
            ContextMenuStrip settingsMenu = new ContextMenuStrip();
            
            ToolStripMenuItem startupItem = new ToolStripMenuItem();
            bool isInStartup = IsInStartup();
            startupItem.Text = isInStartup ? "Başlangıçtan Kaldır" : "Başlangıca Ekle";
            startupItem.Click += (s, args) => 
            {
                if (isInStartup)
                {
                    RemoveFromStartup();
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Settings] Removed from Windows startup");
                    MessageBox.Show("Dockline başlangıç uygulamalarından kaldırıldı.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                else
                {
                    AddToStartup();
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Settings] Added to Windows startup");
                    MessageBox.Show("Dockline başlangıç uygulamalarına eklendi.\nWindows açıldığında otomatik başlayacak.", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
            };
            settingsMenu.Items.Add(startupItem);
            
            settingsMenu.Items.Add(new ToolStripSeparator());
            
            ToolStripMenuItem aboutItem = new ToolStripMenuItem("Hakkında");
            aboutItem.Click += (s, args) =>
            {
                ShowAboutDialog();
            };
            settingsMenu.Items.Add(aboutItem);
            
            // Feedback butonu ekle
            ToolStripMenuItem feedbackItem = new ToolStripMenuItem("Feedback");
            feedbackItem.Click += (s, args) =>
            {
                try
                {
                    Process.Start(new ProcessStartInfo
                    {
                        FileName = "https://teymensel.com",
                        UseShellExecute = true
                    });
                }
                catch (Exception ex)
                {
                    MessageBox.Show($"Web sitesi açılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            settingsMenu.Items.Add(feedbackItem);
            
            settingsMenu.Show(btnServices, new Point(0, btnServices.Height));
        }

        private void BtnAdvanced_Click(object sender, EventArgs e)
        {
            ContextMenuStrip advancedMenu = new ContextMenuStrip();
            advancedMenu.BackColor = Color.FromArgb(248, 249, 250);
            advancedMenu.Font = new Font("Arial", 9);
            
            // === MONITORING & ANALYTICS SECTION ===
            ToolStripMenuItem monitoringHeader = new ToolStripMenuItem("═══ 📊 MONITORING & ANALYTICS ═══");
            monitoringHeader.Enabled = false;
            monitoringHeader.ForeColor = Color.FromArgb(0, 122, 204);
            monitoringHeader.Font = new Font("Arial", 8, FontStyle.Bold);
            advancedMenu.Items.Add(monitoringHeader);
            
            // Analytics Dashboard - Kullanıcının ana isteği
            ToolStripMenuItem analyticsItem = new ToolStripMenuItem("📊 Analytics Dashboard");
            analyticsItem.Click += (s, args) =>
            {
                try
                {
                    WebsiteAnalyticsForm analyticsForm = new WebsiteAnalyticsForm();
                    analyticsForm.ShowDialog(this);
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Analytics Dashboard opened");
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Analytics error: {ex.Message}");
                    MessageBox.Show($"Analytics Dashboard açılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            advancedMenu.Items.Add(analyticsItem);
            
            // Real-Time User Monitor - KULLANICININ ANA İSTEĞİ (anlık kullanıcılar, IP banlama)
            ToolStripMenuItem realTimeUserMonitorItem = new ToolStripMenuItem("👥 Real-Time User Monitor");
            realTimeUserMonitorItem.Click += (s, args) =>
            {
                try
                {
                    RealTimeUserMonitorForm realTimeForm = new RealTimeUserMonitorForm();
                    realTimeForm.ShowDialog(this);
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Real-Time User Monitor opened");
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Real-Time User Monitor error: {ex.Message}");
                    MessageBox.Show($"Real-Time User Monitor açılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            advancedMenu.Items.Add(realTimeUserMonitorItem);
            
            // System Monitor
            ToolStripMenuItem systemMonitorItem = new ToolStripMenuItem("⚡ System Monitor");
            systemMonitorItem.Click += (s, args) =>
            {
                try
                {
                    SystemMonitoringForm systemForm = new SystemMonitoringForm();
                    systemForm.ShowDialog(this);
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] System Monitor opened");
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] System Monitor error: {ex.Message}");
                    MessageBox.Show($"System Monitor açılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            advancedMenu.Items.Add(systemMonitorItem);
            
            // Log Analysis
            ToolStripMenuItem logAnalysisItem = new ToolStripMenuItem("📋 Log Analysis");
            logAnalysisItem.Click += (s, args) =>
            {
                try
                {
                    LogAnalysisForm logForm = new LogAnalysisForm();
                    logForm.ShowDialog(this);
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Log Analysis opened");
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Log Analysis error: {ex.Message}");
                    MessageBox.Show($"Log Analysis açılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            advancedMenu.Items.Add(logAnalysisItem);

            advancedMenu.Items.Add(new ToolStripSeparator());
            
            // === SECURITY SECTION ===
            ToolStripMenuItem securityHeader = new ToolStripMenuItem("═══ 🛡️ SECURITY & PROTECTION ═══");
            securityHeader.Enabled = false;
            securityHeader.ForeColor = Color.FromArgb(220, 53, 69);
            securityHeader.Font = new Font("Arial", 8, FontStyle.Bold);
            advancedMenu.Items.Add(securityHeader);
            
            // Security Manager
            ToolStripMenuItem securityManagerItem = new ToolStripMenuItem("🛡️ Security Manager");
            securityManagerItem.Click += (s, args) =>
            {
                try
                {
                    SecurityManagerForm securityForm = new SecurityManagerForm();
                    securityForm.ShowDialog(this);
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Security Manager opened");
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Security Manager error: {ex.Message}");
                    MessageBox.Show($"Security Manager açılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            advancedMenu.Items.Add(securityManagerItem);
            
            // SSL Settings
            ToolStripMenuItem sslItem = new ToolStripMenuItem("🔐 SSL Certificate Manager");
            sslItem.Click += (s, args) =>
            {
                try
                {
                    SSLAutoRenewalForm sslForm = new SSLAutoRenewalForm();
                    sslForm.ShowDialog(this);
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] SSL Certificate Manager opened");
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] SSL Certificate Manager error: {ex.Message}");
                    MessageBox.Show($"SSL Certificate Manager açılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            advancedMenu.Items.Add(sslItem);
            
            // Geographic Security
            ToolStripMenuItem geoSecurityItem = new ToolStripMenuItem("🌍 Geographic Security");
            geoSecurityItem.Click += (s, args) =>
            {
                try
                {
                    GeographicSecurityForm geoForm = new GeographicSecurityForm();
                    geoForm.ShowDialog(this);
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Geographic Security opened");
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Geographic Security error: {ex.Message}");
                    MessageBox.Show($"Geographic Security açılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            advancedMenu.Items.Add(geoSecurityItem);
            
            // API Rate Limiting & DDoS Protection
            ToolStripMenuItem rateLimitingItem = new ToolStripMenuItem("🚫 DDoS Protection & Rate Limiting");
            rateLimitingItem.Click += (s, args) =>
            {
                try
                {
                    ApiRateLimitingDDoSProtection rateLimitForm = new ApiRateLimitingDDoSProtection();
                    rateLimitForm.ShowDialog(this);
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] DDoS Protection opened");
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] DDoS Protection error: {ex.Message}");
                    MessageBox.Show($"DDoS Protection açılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            advancedMenu.Items.Add(rateLimitingItem);

            advancedMenu.Items.Add(new ToolStripSeparator());
            
            // === MANAGEMENT SECTION ===
            ToolStripMenuItem managementHeader = new ToolStripMenuItem("═══ ⚙️ MANAGEMENT & AUTOMATION ═══");
            managementHeader.Enabled = false;
            managementHeader.ForeColor = Color.FromArgb(40, 167, 69);
            managementHeader.Font = new Font("Arial", 8, FontStyle.Bold);
            advancedMenu.Items.Add(managementHeader);
            
            // Cloud Backup Integration
            ToolStripMenuItem backupItem = new ToolStripMenuItem("☁️ Cloud Backup Manager");
            backupItem.Click += (s, args) =>
            {
                try
                {
                    CloudBackupIntegration backupForm = new CloudBackupIntegration();
                    backupForm.ShowDialog(this);
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Cloud Backup Manager opened");
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Cloud Backup Manager error: {ex.Message}");
                    MessageBox.Show($"Cloud Backup Manager açılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            advancedMenu.Items.Add(backupItem);
            
            // Notification & Alert Engine
            ToolStripMenuItem alertsItem = new ToolStripMenuItem("🔔 Alert & Notification Center");
            alertsItem.Click += (s, args) =>
            {
                try
                {
                    AdvancedNotificationManagementForm alertForm = new AdvancedNotificationManagementForm();
                    alertForm.ShowDialog(this);
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Alert & Notification Center opened");
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Alert & Notification Center error: {ex.Message}");
                    MessageBox.Show($"Alert & Notification Center açılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            advancedMenu.Items.Add(alertsItem);
            
            // Advanced Control Panel - Kapsamlı yönetim
            ToolStripMenuItem advancedControlItem = new ToolStripMenuItem("🎛️ Advanced Control Panel");
            advancedControlItem.Click += (s, args) =>
            {
                try
                {
                    AdvancedControlPanelForm advancedForm = new AdvancedControlPanelForm();
                    advancedForm.ShowDialog(this);
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Advanced Control Panel opened");
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Advanced Control Panel error: {ex.Message}");
                    MessageBox.Show($"Advanced Control Panel açılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            advancedMenu.Items.Add(advancedControlItem);

            advancedMenu.Items.Add(new ToolStripSeparator());
            
            // === DEVELOPMENT SECTION ===
            ToolStripMenuItem devHeader = new ToolStripMenuItem("═══ 🛠️ DEVELOPMENT TOOLS ═══");
            devHeader.Enabled = false;
            devHeader.ForeColor = Color.FromArgb(108, 117, 125);
            devHeader.Font = new Font("Arial", 8, FontStyle.Bold);
            advancedMenu.Items.Add(devHeader);
            
            // Domain Management
            ToolStripMenuItem domainsItem = new ToolStripMenuItem("🌐 Domain Management");
            domainsItem.Click += (s, args) =>
            {
                try
                {
                    DomainManagementForm domainForm = new DomainManagementForm();
                    domainForm.ShowDialog(this);
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Domain Management opened");
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Domain Management error: {ex.Message}");
                    MessageBox.Show($"Domain Management açılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            advancedMenu.Items.Add(domainsItem);
            
            // Cron & Automation
            ToolStripMenuItem cronItem = new ToolStripMenuItem("⏰ Task Scheduler & Automation");
            cronItem.Click += (s, args) =>
            {
                try
                {
                    CronSettingsForm cronForm = new CronSettingsForm();
                    cronForm.ShowDialog(this);
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Task Scheduler & Automation opened");
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Task Scheduler error: {ex.Message}");
                    MessageBox.Show($"Task Scheduler açılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            advancedMenu.Items.Add(cronItem);
            
            // Professional Website Builder - EN ÖNEMLİ ÖZELLİK
            ToolStripMenuItem websiteBuilderItem = new ToolStripMenuItem("🏗️ Professional Website Builder");
            websiteBuilderItem.Click += (s, args) =>
            {
                try
                {
                    ProfessionalWebsiteBuilderForm builderForm = new ProfessionalWebsiteBuilderForm();
                    builderForm.ShowDialog(this);
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Professional Website Builder opened");
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Advanced] Professional Website Builder error: {ex.Message}");
                    MessageBox.Show($"Professional Website Builder açılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            advancedMenu.Items.Add(websiteBuilderItem);
            
            Button advancedButton = sender as Button;
            advancedMenu.Show(advancedButton, new Point(0, advancedButton.Height));
        }

        private bool IsInStartup()
        {
            try
            {
                using (RegistryKey key = Registry.CurrentUser.OpenSubKey(@"Software\Microsoft\Windows\CurrentVersion\Run", false))
                {
                    if (key != null)
                    {
                        return key.GetValue("Dockline") != null;
                    }
                }
            }
            catch (Exception ex)
            {
                AddLog($"[{DateTime.Now:HH:mm:ss}] [Settings] Error checking startup: {ex.Message}");
            }
            return false;
        }

        private void AddToStartup()
        {
            try
            {
                using (RegistryKey key = Registry.CurrentUser.OpenSubKey(@"Software\Microsoft\Windows\CurrentVersion\Run", true))
                {
                    if (key != null)
                    {
                        string exePath = Application.ExecutablePath;
                        key.SetValue("Dockline", $"\"{exePath}\"");
                    }
                }
            }
            catch (Exception ex)
            {
                AddLog($"[{DateTime.Now:HH:mm:ss}] [Settings] Error adding to startup: {ex.Message}");
                MessageBox.Show($"Başlangıca eklenirken hata oluştu: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void RemoveFromStartup()
        {
            try
            {
                using (RegistryKey key = Registry.CurrentUser.OpenSubKey(@"Software\Microsoft\Windows\CurrentVersion\Run", true))
                {
                    if (key != null)
                    {
                        key.DeleteValue("Dockline", false);
                    }
                }
            }
            catch (Exception ex)
            {
                AddLog($"[{DateTime.Now:HH:mm:ss}] [Settings] Error removing from startup: {ex.Message}");
                MessageBox.Show($"Başlangıçtan kaldırılırken hata oluştu: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void ShowAboutDialog()
        {
            Form aboutForm = new Form
            {
                Text = "Hakkında - Dockline Control Panel",
                Size = new Size(450, 350),
                StartPosition = FormStartPosition.CenterParent,
                FormBorderStyle = FormBorderStyle.FixedDialog,
                MaximizeBox = false,
                MinimizeBox = false,
                BackColor = Color.White
            };

            Panel headerPanel = new Panel
            {
                Size = new Size(450, 60),
                BackColor = Color.FromArgb(0, 122, 204),
                Dock = DockStyle.Top
            };
            aboutForm.Controls.Add(headerPanel);

            Label titleLabel = new Label
            {
                Text = "DOCKLINE Control Panel",
                Font = new Font("Arial", 14, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(15, 10),
                Size = new Size(300, 25)
            };
            headerPanel.Controls.Add(titleLabel);

            Label versionLabel = new Label
            {
                Text = "v1.1.0",
                Font = new Font("Arial", 10),
                ForeColor = Color.White,
                Location = new Point(15, 35),
                Size = new Size(100, 20)
            };
            headerPanel.Controls.Add(versionLabel);

            Label infoLabel = new Label
            {
                Text = "Profesyonel yerel web geliştirme ortamı kontrol paneli.\n\n" +
                       "Özellikler:\n" +
                       "• Apache, MySQL ve FileZilla servis yönetimi\n" +
                       "• Otomatik başlatma ve Windows başlangıç desteği\n" +
                       "• Gerçek zamanlı durum izleme\n" +
                       "• PID ve Port bilgileri\n" +
                       "• Log takibi ve sistem araçları\n" +
                       "• Modern ve kullanıcı dostu arayüz\n\n" +
                       "Geliştirici Ekibi: Teymensel\n" +
                       "Platform: Windows (.NET 8.0)",
                Font = new Font("Arial", 9),
                ForeColor = Color.FromArgb(51, 51, 51),
                Location = new Point(15, 75),
                Size = new Size(410, 180),
                AutoSize = false
            };
            aboutForm.Controls.Add(infoLabel);

            Button okButton = new Button
            {
                Text = "Tamam",
                Location = new Point(350, 270),
                Size = new Size(75, 30),
                BackColor = Color.FromArgb(0, 122, 204),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 9, FontStyle.Bold),
                Cursor = Cursors.Hand
            };
            okButton.FlatAppearance.BorderSize = 0;
            okButton.Click += (s, e) => aboutForm.Close();
            aboutForm.Controls.Add(okButton);

            aboutForm.ShowDialog(this);
        }

        private void BtnConfig_Click(object sender, EventArgs e)
        {
            ShowConfigurationDialog();
        }

        private void ShowConfigurationDialog()
        {
            Form configForm = new Form
            {
                Text = "Configuration of Control Panel",
                Size = new Size(460, 620),
                StartPosition = FormStartPosition.CenterParent,
                FormBorderStyle = FormBorderStyle.FixedDialog,
                MaximizeBox = false,
                MinimizeBox = true,
                BackColor = Color.FromArgb(240, 240, 240),
                ShowIcon = true
            };

            // Icon ayarla
            string iconPath = Path.Combine(docklinePath ?? "C:\\dockline", "DocklineGUI", "icon.ico");
            if (File.Exists(iconPath))
            {
                configForm.Icon = new Icon(iconPath);
            }

            // Editor Section
            Label lblEditor = new Label
            {
                Text = "Editor:",
                Font = new Font("Arial", 9, FontStyle.Bold),
                Location = new Point(15, 15),
                Size = new Size(50, 20),
                ForeColor = Color.FromArgb(51, 51, 51)
            };
            configForm.Controls.Add(lblEditor);

            TextBox txtEditor = new TextBox
            {
                Text = "notepad.exe",
                Location = new Point(15, 35),
                Size = new Size(380, 25),
                Font = new Font("Arial", 9)
            };
            configForm.Controls.Add(txtEditor);

            Button btnEditorBrowse = new Button
            {
                Text = "...",
                Location = new Point(400, 35),
                Size = new Size(25, 25),
                BackColor = Color.FromArgb(240, 240, 240),
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 8)
            };
            configForm.Controls.Add(btnEditorBrowse);

            // Browser Section
            Label lblBrowser = new Label
            {
                Text = "Browser (empty = system default)",
                Font = new Font("Arial", 9, FontStyle.Bold),
                Location = new Point(15, 70),
                Size = new Size(250, 20),
                ForeColor = Color.FromArgb(51, 51, 51)
            };
            configForm.Controls.Add(lblBrowser);

            TextBox txtBrowser = new TextBox
            {
                Text = "",
                Location = new Point(15, 90),
                Size = new Size(380, 25),
                Font = new Font("Arial", 9)
            };
            configForm.Controls.Add(txtBrowser);

            Button btnBrowserBrowse = new Button
            {
                Text = "...",
                Location = new Point(400, 90),
                Size = new Size(25, 25),
                BackColor = Color.FromArgb(240, 240, 240),
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 8)
            };
            configForm.Controls.Add(btnBrowserBrowse);

            // Autostart Section
            Label lblAutostart = new Label
            {
                Text = "Autostart of modules",
                Font = new Font("Arial", 9, FontStyle.Bold),
                Location = new Point(15, 130),
                Size = new Size(200, 20),
                ForeColor = Color.FromArgb(51, 51, 51)
            };
            configForm.Controls.Add(lblAutostart);

            // Autostart checkboxes - 2 sütunlu düzen
            CheckBox chkAutoApache = new CheckBox
            {
                Text = "Apache",
                Font = new Font("Arial", 9),
                Location = new Point(25, 155),
                Size = new Size(80, 20),
                Checked = LoadAutoStart("Apache")
            };
            configForm.Controls.Add(chkAutoApache);

            CheckBox chkAutoFileZilla = new CheckBox
            {
                Text = "FileZilla",
                Font = new Font("Arial", 9),
                Location = new Point(150, 155),
                Size = new Size(80, 20),
                Checked = LoadAutoStart("FileZilla")
            };
            configForm.Controls.Add(chkAutoFileZilla);

            CheckBox chkAutoMySQL = new CheckBox
            {
                Text = "MySQL",
                Font = new Font("Arial", 9),
                Location = new Point(25, 180),
                Size = new Size(80, 20),
                Checked = LoadAutoStart("MySQL")
            };
            configForm.Controls.Add(chkAutoMySQL);

            CheckBox chkAutoMercury = new CheckBox
            {
                Text = "Mercury",
                Font = new Font("Arial", 9),
                Location = new Point(150, 180),
                Size = new Size(80, 20),
                Checked = false
            };
            configForm.Controls.Add(chkAutoMercury);

            CheckBox chkAutoTomcat = new CheckBox
            {
                Text = "Tomcat",
                Font = new Font("Arial", 9),
                Location = new Point(275, 165),
                Size = new Size(80, 20),
                Checked = false
            };
            configForm.Controls.Add(chkAutoTomcat);

            // Selected modules info
            Label lblSelectedInfo = new Label
            {
                Text = "Selected modules will be started on next launch of the\nControl Panel.",
                Font = new Font("Arial", 8),
                ForeColor = Color.Blue,
                Location = new Point(25, 210),
                Size = new Size(350, 35)
            };
            configForm.Controls.Add(lblSelectedInfo);

            // Options checkboxes
            CheckBox chkMinimized = new CheckBox
            {
                Text = "Start Control Panel Minimized",
                Font = new Font("Arial", 9),
                Location = new Point(25, 255),
                Size = new Size(220, 20)
            };
            configForm.Controls.Add(chkMinimized);

            CheckBox chkTomcatOutput = new CheckBox
            {
                Text = "Enable Tomcat output window",
                Font = new Font("Arial", 9),
                Location = new Point(25, 280),
                Size = new Size(220, 20),
                Checked = true
            };
            configForm.Controls.Add(chkTomcatOutput);

            CheckBox chkCheckPorts = new CheckBox
            {
                Text = "Check default ports on startup",
                Font = new Font("Arial", 9),
                Location = new Point(25, 305),
                Size = new Size(220, 20),
                Checked = true
            };
            configForm.Controls.Add(chkCheckPorts);

            CheckBox chkShowDebug = new CheckBox
            {
                Text = "Show debug information",
                Font = new Font("Arial", 9),
                Location = new Point(25, 330),
                Size = new Size(180, 20)
            };
            configForm.Controls.Add(chkShowDebug);

            // Action Buttons - Küçük ve yumuşak butonlar, 4 buton 2x2 düzende
            Button btnChangeLanguage = new Button
            {
                Text = GetTranslation("change_language", "Change Language"),
                Location = new Point(25, 370),
                Size = new Size(90, 28),
                BackColor = Color.FromArgb(248, 249, 250),
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 8),
                ForeColor = Color.FromArgb(0, 123, 255),
                Cursor = Cursors.Hand
            };
            btnChangeLanguage.FlatAppearance.BorderColor = Color.FromArgb(0, 123, 255);
            btnChangeLanguage.FlatAppearance.BorderSize = 1;
            btnChangeLanguage.Click += BtnChangeLanguage_Click;
            configForm.Controls.Add(btnChangeLanguage);

            Button btnServiceSettings = new Button
            {
                Text = "Service and Port Settings",
                Location = new Point(125, 370),
                Size = new Size(90, 28),
                BackColor = Color.FromArgb(248, 249, 250),
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 7),
                ForeColor = Color.FromArgb(52, 58, 64),
                Cursor = Cursors.Hand
            };
            btnServiceSettings.FlatAppearance.BorderColor = Color.FromArgb(206, 212, 218);
            btnServiceSettings.FlatAppearance.BorderSize = 1;
            configForm.Controls.Add(btnServiceSettings);

            Button btnUserFiles = new Button
            {
                Text = "User Defined Files",
                Location = new Point(25, 408),
                Size = new Size(90, 28),
                BackColor = Color.FromArgb(248, 249, 250),
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 8),
                ForeColor = Color.FromArgb(52, 58, 64),
                Cursor = Cursors.Hand
            };
            btnUserFiles.FlatAppearance.BorderColor = Color.FromArgb(206, 212, 218);
            btnUserFiles.FlatAppearance.BorderSize = 1;
            configForm.Controls.Add(btnUserFiles);

            Button btnLogOptions = new Button
            {
                Text = "Log Options",
                Location = new Point(125, 408),
                Size = new Size(90, 28),
                BackColor = Color.FromArgb(248, 249, 250),
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 8),
                ForeColor = Color.FromArgb(52, 58, 64),
                Cursor = Cursors.Hand
            };
            btnLogOptions.FlatAppearance.BorderColor = Color.FromArgb(206, 212, 218);
            btnLogOptions.FlatAppearance.BorderSize = 1;
            configForm.Controls.Add(btnLogOptions);

            // Bottom buttons - Küçük ve yumuşak
            Button btnAbort = new Button
            {
                Text = "✕ Abort",
                Location = new Point(280, 460),
                Size = new Size(65, 28),
                BackColor = Color.FromArgb(220, 53, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 8),
                Cursor = Cursors.Hand
            };
            btnAbort.FlatAppearance.BorderSize = 0;
            btnAbort.Click += (s, e) => configForm.Close();
            configForm.Controls.Add(btnAbort);

            Button btnSave = new Button
            {
                Text = "✓ Save",
                Location = new Point(355, 460),
                Size = new Size(65, 28),
                BackColor = Color.FromArgb(40, 167, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 8),
                Cursor = Cursors.Hand
            };
            btnSave.FlatAppearance.BorderSize = 0;
            btnSave.Click += (s, e) => {
                // Save settings
                SaveAutoStart("Apache", chkAutoApache.Checked);
                SaveAutoStart("MySQL", chkAutoMySQL.Checked);
                SaveAutoStart("FileZilla", chkAutoFileZilla.Checked);
                
                AddLog($"[{DateTime.Now:HH:mm:ss}] [Config] Configuration saved successfully");
                MessageBox.Show("Yapılandırma ayarları kaydedildi!", "Bilgi", MessageBoxButtons.OK, MessageBoxIcon.Information);
                configForm.Close();
            };
            configForm.Controls.Add(btnSave);

            configForm.ShowDialog(this);
        }

        private void BtnChangeLanguage_Click(object sender, EventArgs e)
        {
            ShowLanguageSelectionDialog();
        }

        private void ShowLanguageSelectionDialog()
        {
            Form langForm = new Form
            {
                Text = "Language",
                Size = new Size(400, 300),
                StartPosition = FormStartPosition.CenterParent,
                FormBorderStyle = FormBorderStyle.FixedDialog,
                MaximizeBox = false,
                MinimizeBox = false,
                BackColor = Color.FromArgb(248, 249, 250),
                ShowIcon = true
            };

            // Icon ayarla
            string iconPath = Path.Combine(docklinePath ?? "C:\\dockline", "DocklineGUI", "icon.ico");
            if (File.Exists(iconPath))
            {
                langForm.Icon = new Icon(iconPath);
            }

            // Close button (X)
            Button btnClose = new Button
            {
                Text = "×",
                Location = new Point(360, 5),
                Size = new Size(25, 25),
                BackColor = Color.Transparent,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 12, FontStyle.Bold),
                ForeColor = Color.Gray,
                Cursor = Cursors.Hand
            };
            btnClose.FlatAppearance.BorderSize = 0;
            btnClose.Click += (s, e) => langForm.Close();
            langForm.Controls.Add(btnClose);

            // Dil seçenekleri ve bayraklar
            var languages = new[]
            {
                new { Name = "English", Code = "en", Flag = "🇺🇸", Y = 40 },
                new { Name = "Deutsch", Code = "de", Flag = "🇩🇪", Y = 80 },
                new { Name = "Français", Code = "fr", Flag = "🇫🇷", Y = 120 },
                new { Name = "हिन्दी", Code = "hi", Flag = "🇮🇳", Y = 160 },
                new { Name = "Türkçe", Code = "tr", Flag = "🇹🇷", Y = 200 }
            };

            RadioButton selectedRadio = null;
            string currentLang = GetCurrentLanguage();

            foreach (var lang in languages)
            {
                // Bayrak label
                Label flagLabel = new Label
                {
                    Text = lang.Flag,
                    Font = new Font("Segoe UI Emoji", 20),
                    Location = new Point(30, lang.Y),
                    Size = new Size(40, 30),
                    TextAlign = ContentAlignment.MiddleCenter
                };
                langForm.Controls.Add(flagLabel);

                // Radio button
                RadioButton radioLang = new RadioButton
                {
                    Text = lang.Name,
                    Font = new Font("Arial", 10),
                    Location = new Point(80, lang.Y + 5),
                    Size = new Size(120, 20),
                    Checked = lang.Code == currentLang,
                    Tag = lang.Code,
                    ForeColor = Color.FromArgb(52, 58, 64)
                };
                
                if (radioLang.Checked) selectedRadio = radioLang;
                langForm.Controls.Add(radioLang);
            }

            // Bottom buttons
            Button btnAbort = new Button
            {
                Text = "✕ Abort",
                Location = new Point(220, 240),
                Size = new Size(65, 28),
                BackColor = Color.FromArgb(220, 53, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 8),
                Cursor = Cursors.Hand
            };
            btnAbort.FlatAppearance.BorderSize = 0;
            btnAbort.Click += (s, e) => langForm.Close();
            langForm.Controls.Add(btnAbort);

            Button btnSave = new Button
            {
                Text = "✓ Save",
                Location = new Point(295, 240),
                Size = new Size(65, 28),
                BackColor = Color.FromArgb(40, 167, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 8),
                Cursor = Cursors.Hand
            };
            btnSave.FlatAppearance.BorderSize = 0;
            btnSave.Click += (s, e) => {
                // Seçilen dili bul
                foreach (Control ctrl in langForm.Controls)
                {
                    if (ctrl is RadioButton rb && rb.Checked)
                    {
                        string selectedLang = rb.Tag.ToString();
                        string currentLang = GetCurrentLanguage();
                        
                        // Dil değişti mi kontrol et
                        if (selectedLang != currentLang)
                        {
                            SetLanguage(selectedLang);
                            AddLog($"[{DateTime.Now:HH:mm:ss}] [Config] Language changed to: {rb.Text}");
                            langForm.Close();
                            ShowRestartDialog(rb.Text);
                        }
                        else
                        {
                            AddLog($"[{DateTime.Now:HH:mm:ss}] [Config] Language already set to: {rb.Text}");
                            MessageBox.Show($"Dil zaten {rb.Text} olarak ayarlı!\nLanguage already set to {rb.Text}!", "Language / Dil", MessageBoxButtons.OK, MessageBoxIcon.Information);
                            langForm.Close();
                        }
                        break;
                    }
                }
            };
            langForm.Controls.Add(btnSave);

            langForm.ShowDialog(this);
        }

        private string GetCurrentLanguage()
        {
            try
            {
                string configPath = Path.Combine(
                    Environment.GetFolderPath(Environment.SpecialFolder.ApplicationData),
                    "Dockline",
                    "language.ini"
                );
                
                if (File.Exists(configPath))
                {
                    string langCode = File.ReadAllText(configPath).Trim();
                    return langCode;
                }
            }
            catch (Exception ex)
            {
                AddLog($"[{DateTime.Now:HH:mm:ss}] [Config] Error loading language: {ex.Message}");
            }
            
            return "tr"; // Default Türkçe
        }

        private void SetLanguage(string languageCode)
        {
            try
            {
                string configPath = Path.Combine(
                    Environment.GetFolderPath(Environment.SpecialFolder.ApplicationData),
                    "Dockline",
                    "language.ini"
                );
                
                Directory.CreateDirectory(Path.GetDirectoryName(configPath));
                File.WriteAllText(configPath, languageCode);
                
                // UI metinlerini güncelle (örnek olarak bazıları)
                switch (languageCode)
                {
                    case "en":
                        this.Text = "Dockline Control Panel v1.1.0";
                        if (lblTitle != null) lblTitle.Text = "DOCKLINE Control Panel v.1.1.0";
                        break;
                    case "de":
                        this.Text = "Dockline Kontroll-Panel v1.1.0";
                        if (lblTitle != null) lblTitle.Text = "DOCKLINE Kontroll-Panel v.1.1.0";
                        break;
                    case "fr":
                        this.Text = "Panneau de Contrôle Dockline v1.1.0";
                        if (lblTitle != null) lblTitle.Text = "DOCKLINE Panneau de Contrôle v.1.1.0";
                        break;
                    case "hi":
                        this.Text = "डॉकलाइन नियंत्रण पैनल v1.1.0";
                        if (lblTitle != null) lblTitle.Text = "DOCKLINE नियंत्रण पैनल v.1.1.0";
                        break;
                    case "tr":
                    default:
                        this.Text = "Dockline Control Panel v1.1.0";
                        if (lblTitle != null) lblTitle.Text = "DOCKLINE Control Panel v.1.1.0";
                        break;
                }
            }
            catch (Exception ex)
            {
                AddLog($"[{DateTime.Now:HH:mm:ss}] [Config] Error saving language: {ex.Message}");
            }
        }

        private void AddLog(string message)
        {
            if (txtLog != null)
            {
                if (txtLog.InvokeRequired)
                {
                    txtLog.Invoke(new Action<string>(AddLog), message);
                    return;
                }
                
                // Determine message color based on content
                Color messageColor = GetMessageColor(message);
                
                txtLog.SelectionStart = txtLog.TextLength;
                txtLog.SelectionLength = 0;
                txtLog.SelectionColor = messageColor;
                txtLog.AppendText(message + Environment.NewLine);
                txtLog.SelectionColor = txtLog.ForeColor; // Reset to default
                txtLog.ScrollToCaret();
            }
        }

        private Color GetMessageColor(string message)
        {
            string lowerMessage = message.ToLower();
            
            // Error messages - Red
            if (lowerMessage.Contains("error") ||
                lowerMessage.Contains("hata") ||
                lowerMessage.Contains("fail") ||
                lowerMessage.Contains("exception"))
            {
                return Color.FromArgb(220, 53, 69);
            }
            
            // Success/Running messages - Green
            if (lowerMessage.Contains("running") ||
                lowerMessage.Contains("started") ||
                lowerMessage.Contains("başlatıld") ||
                lowerMessage.Contains("status change detected: running"))
            {
                return Color.FromArgb(40, 167, 69);
            }
            
            // Stop messages - Orange/Yellow
            if (lowerMessage.Contains("stopped") ||
                lowerMessage.Contains("durdur") ||
                lowerMessage.Contains("status change detected: stopped"))
            {
                return Color.FromArgb(255, 193, 7);
            }
            
            // Warning messages - Orange
            if (lowerMessage.Contains("warning") ||
                lowerMessage.Contains("uyarı") ||
                lowerMessage.Contains("not found") ||
                lowerMessage.Contains("bulunamadı"))
            {
                return Color.FromArgb(255, 140, 0);
            }
            
            // Info messages - Blue
            if (lowerMessage.Contains("attempting") ||
                lowerMessage.Contains("config") ||
                lowerMessage.Contains("settings") ||
                lowerMessage.Contains("language"))
            {
                return Color.FromArgb(0, 123, 255);
            }
            
            // Default - Light Gray
            return Color.FromArgb(220, 220, 220);
        }

        protected override void Dispose(bool disposing)
        {
            if (disposing)
            {
                if (trayIcon != null)
                {
                    trayIcon.Dispose();
                }
                if (statusTimer != null)
                {
                    statusTimer.Stop();
                    statusTimer.Dispose();
                }
            }
            base.Dispose(disposing);
        }

        private void ShowRestartDialog(string selectedLanguage)
        {
            Form restartForm = new Form
            {
                Text = GetTranslation("language_changed", "Language Changed"),
                Size = new Size(450, 220),
                StartPosition = FormStartPosition.CenterParent,
                FormBorderStyle = FormBorderStyle.FixedDialog,
                MaximizeBox = false,
                MinimizeBox = false,
                BackColor = Color.White,
                ShowIcon = true
            };

            // Icon ayarla
            string iconPath = Path.Combine(docklinePath ?? "C:\\dockline", "DocklineGUI", "icon.ico");
            if (File.Exists(iconPath))
            {
                restartForm.Icon = new Icon(iconPath);
            }

            // Header panel
            Panel headerPanel = new Panel
            {
                Size = new Size(450, 50),
                BackColor = Color.FromArgb(0, 122, 204),
                Dock = DockStyle.Top
            };
            restartForm.Controls.Add(headerPanel);

            // Success icon
            Label iconLabel = new Label
            {
                Text = "✓",
                Font = new Font("Arial", 20, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(20, 12),
                Size = new Size(30, 30),
                TextAlign = ContentAlignment.MiddleCenter
            };
            headerPanel.Controls.Add(iconLabel);

            // Title
            Label titleLabel = new Label
            {
                Text = GetTranslation("language_changed", "Language Changed"),
                Font = new Font("Arial", 12, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(60, 15),
                Size = new Size(300, 20)
            };
            headerPanel.Controls.Add(titleLabel);

            // Message
            Label messageLabel = new Label
            {
                Text = GetTranslation("restart_required", "You need to restart the application for changes to take effect."),
                Font = new Font("Arial", 9),
                ForeColor = Color.FromArgb(51, 51, 51),
                Location = new Point(20, 70),
                Size = new Size(400, 40),
                TextAlign = ContentAlignment.TopLeft
            };
            restartForm.Controls.Add(messageLabel);

            // Language info
            Label langInfoLabel = new Label
            {
                Text = $"{GetTranslation("language_set_to", "Language set to:")} {selectedLanguage}",
                Font = new Font("Arial", 9, FontStyle.Bold),
                ForeColor = Color.FromArgb(0, 122, 204),
                Location = new Point(20, 110),
                Size = new Size(300, 20)
            };
            restartForm.Controls.Add(langInfoLabel);

            // Buttons
            Button btnLater = new Button
            {
                Text = GetTranslation("restart_later", "Later"),
                Location = new Point(250, 145),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(108, 117, 125),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 9),
                Cursor = Cursors.Hand
            };
            btnLater.FlatAppearance.BorderSize = 0;
            btnLater.Click += (s, e) => restartForm.Close();
            restartForm.Controls.Add(btnLater);

            Button btnRestartNow = new Button
            {
                Text = GetTranslation("restart_now", "Restart Now"),
                Location = new Point(340, 145),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(40, 167, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Arial", 9),
                Cursor = Cursors.Hand
            };
            btnRestartNow.FlatAppearance.BorderSize = 0;
            btnRestartNow.Click += (s, e) => {
                try
                {
                    string exePath = Application.ExecutablePath;
                    string workingDir = Path.GetDirectoryName(exePath);
                    
                    ProcessStartInfo startInfo = new ProcessStartInfo
                    {
                        FileName = exePath,
                        WorkingDirectory = workingDir,
                        UseShellExecute = true
                    };
                    
                    Process.Start(startInfo);
                    Application.Exit();
                }
                catch (Exception ex)
                {
                    AddLog($"[{DateTime.Now:HH:mm:ss}] [Config] Restart error: {ex.Message}");
                    MessageBox.Show($"Uygulama yeniden başlatılamadı: {ex.Message}", "Hata", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            restartForm.Controls.Add(btnRestartNow);

            restartForm.ShowDialog(this);
        }
    }
}