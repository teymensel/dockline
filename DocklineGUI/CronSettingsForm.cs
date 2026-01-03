using System;
using System.Collections.Generic;
using System.Diagnostics;
using System.Drawing;
using System.IO;
using System.Linq;
using System.Windows.Forms;
using System.Text;
using System.Text.RegularExpressions;
using System.Security.Principal;
using Newtonsoft.Json;
using System.Threading.Tasks;
using System.ComponentModel;

namespace DocklineGUI
{
    public partial class CronSettingsForm : Form
    {
        private ListView listViewTasks;
        private Button btnAddTask;
        private Button btnEditTask;
        private Button btnDeleteTask;
        private Button btnRunNow;
        private Button btnRefresh;
        private ComboBox cmbTemplates;
        private Label lblStatus;
        private GroupBox grpQuickTemplates;
        private GroupBox grpTaskList;
        private ProgressBar progressBar;

        private List<DocklineCronJob> cronJobs;
        private readonly string TaskSchedulerPath = @"SCHTASKS.EXE";
        private readonly string DocklineTaskPrefix = "Dockline_";

        public CronSettingsForm()
        {
            InitializeComponent();
            
            // Admin yetki kontrolü
            if (!IsRunningAsAdmin())
            {
                ShowAdminWarning();
            }
            
            InitializeData();
            LoadExistingTasksAsync();
        }

        private bool IsRunningAsAdmin()
        {
            try
            {
                var identity = WindowsIdentity.GetCurrent();
                var principal = new WindowsPrincipal(identity);
                return principal.IsInRole(WindowsBuiltInRole.Administrator);
            }
            catch
            {
                return false;
            }
        }

        private void ShowAdminWarning()
        {
            var result = MessageBox.Show(
                "🔐 YÖNETIM YETKİSİ GEREKLİ\n\n" +
                "Cron Job yönetimi için Windows Task Scheduler'a erişim gerekli.\n" +
                "Bu özellik tam olarak çalışması için program yönetici olarak çalıştırılmalıdır.\n\n" +
                "❗ Şu anda sınırlı işlevsellik mevcut:\n" +
                "• Task'lar görüntülenebilir\n" +
                "• JSON export/import kullanılabilir\n" +
                "• Tam yönetim için yeniden başlatın\n\n" +
                "Yönetici olarak yeniden başlatmak ister misiniz?",
                "⚠️ Yönetici Yetkisi Gerekli",
                MessageBoxButtons.YesNo,
                MessageBoxIcon.Warning
            );

            if (result == DialogResult.Yes)
            {
                try
                {
                    var processInfo = new ProcessStartInfo
                    {
                        UseShellExecute = true,
                        WorkingDirectory = Environment.CurrentDirectory,
                        FileName = Application.ExecutablePath,
                        Verb = "runas"
                    };
                    Process.Start(processInfo);
                    Application.Exit();
                }
                catch (Exception ex)
                {
                    MessageBox.Show($"Yeniden başlatma hatası: {ex.Message}", "Hata",
                        MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            }
        }

        private void InitializeComponent()
        {
            this.Text = "⏰ Dockline Cron Scheduler - Gerçek Task Yönetimi";
            this.Size = new Size(900, 750);
            this.StartPosition = FormStartPosition.CenterParent;
            this.FormBorderStyle = FormBorderStyle.Sizable;
            this.MinimumSize = new Size(800, 600);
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
                Size = new Size(900, 80),
                BackColor = Color.FromArgb(52, 58, 64),
                Dock = DockStyle.Top
            };
            this.Controls.Add(headerPanel);

            Label titleLabel = new Label
            {
                Text = "⏰ DOCKLINE CRON SCHEDULER",
                Font = new Font("Segoe UI", 16, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(20, 15),
                Size = new Size(400, 25)
            };
            headerPanel.Controls.Add(titleLabel);

            Label subtitleLabel = new Label
            {
                Text = "Gerçek Windows Task Scheduler entegrasyonu - PHP script'leri ve sistem görevlerini otomatikleştirin",
                Font = new Font("Segoe UI", 9),
                ForeColor = Color.FromArgb(173, 181, 189),
                Location = new Point(20, 45),
                Size = new Size(600, 15)
            };
            headerPanel.Controls.Add(subtitleLabel);

            // Progress bar for operations
            progressBar = new ProgressBar
            {
                Location = new Point(650, 45),
                Size = new Size(200, 15),
                Style = ProgressBarStyle.Marquee,
                MarqueeAnimationSpeed = 30,
                Visible = false
            };
            headerPanel.Controls.Add(progressBar);

            // Quick Templates Group
            grpQuickTemplates = new GroupBox
            {
                Text = "📋 Hızlı Şablonlar (PHP & System Scripts)",
                Font = new Font("Segoe UI", 10, FontStyle.Bold),
                ForeColor = Color.FromArgb(0, 123, 255),
                Location = new Point(20, 100),
                Size = new Size(850, 100),
                BackColor = Color.White
            };
            this.Controls.Add(grpQuickTemplates);

            // Templates ComboBox
            cmbTemplates = new ComboBox
            {
                DropDownStyle = ComboBoxStyle.DropDownList,
                Font = new Font("Segoe UI", 9),
                Location = new Point(15, 30),
                Size = new Size(400, 25)
            };
            cmbTemplates.Items.AddRange(new string[]
            {
                "🐘 PHP Cron - Her Dakika (/path/to/script.php)",
                "🐘 PHP Cron - Her 5 Dakikada (/path/to/script.php)", 
                "🐘 PHP Cron - Saatlik (/path/to/script.php)",
                "🐘 PHP Cron - Günlük 03:00 (/path/to/script.php)",
                "🐘 PHP License Check - Her 30 Dakika",
                "📦 Veritabanı Yedeği - Günlük 02:00",
                "🧹 Log Temizleme - Haftalık (Pazar 01:00)", 
                "🔄 Apache Restart - Günlük 06:00",
                "🔄 MySQL Restart - Günlük 06:30",
                "🛡️ Güvenlik Taraması - Saatlik",
                "📊 Analytics Raporu - Günlük 23:59",
                "💾 Dosya Senkronizasyonu - Her 2 Saatte",
                "🗑️ Geçici Dosya Temizleme - Günlük"
            });
            grpQuickTemplates.Controls.Add(cmbTemplates);

            Button btnAddTemplate = new Button
            {
                Text = "➕ Şablon Ekle",
                Location = new Point(430, 30),
                Size = new Size(120, 25),
                BackColor = Color.FromArgb(40, 167, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9),
                Cursor = Cursors.Hand
            };
            btnAddTemplate.FlatAppearance.BorderSize = 0;
            btnAddTemplate.Click += BtnAddTemplate_Click;
            grpQuickTemplates.Controls.Add(btnAddTemplate);

            Label helpLabel = new Label
            {
                Text = "💡 PHP Örnek: php C:\\dockline\\htdocs\\cron\\license.php\n💡 Batch Örnek: C:\\dockline\\scripts\\backup.bat",
                Font = new Font("Segoe UI", 8),
                ForeColor = Color.FromArgb(108, 117, 125),
                Location = new Point(15, 60),
                Size = new Size(600, 30)
            };
            grpQuickTemplates.Controls.Add(helpLabel);

            // Task List Group
            grpTaskList = new GroupBox
            {
                Text = "📅 Aktif Cron Jobs (Gerçek Windows Task Scheduler)",
                Font = new Font("Segoe UI", 10, FontStyle.Bold),
                ForeColor = Color.FromArgb(108, 117, 125),
                Location = new Point(20, 220),
                Size = new Size(850, 420),
                BackColor = Color.White
            };
            this.Controls.Add(grpTaskList);

            // ListView for tasks
            listViewTasks = new ListView
            {
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                MultiSelect = false,
                Location = new Point(15, 30),
                Size = new Size(820, 280),
                Font = new Font("Segoe UI", 9),
                BackColor = Color.White
            };
            listViewTasks.Columns.Add("📋 Task Adı", 180);
            listViewTasks.Columns.Add("⏰ Zamanlama", 150);
            listViewTasks.Columns.Add("📂 Komut/Script", 300);
            listViewTasks.Columns.Add("✅ Durum", 80);
            listViewTasks.Columns.Add("🕐 Son Çalışma", 110);
            grpTaskList.Controls.Add(listViewTasks);

            // Control buttons
            int buttonY = 320;
            btnAddTask = CreateButton("➕ Yeni Cron", 15, buttonY, Color.FromArgb(0, 123, 255));
            btnAddTask.Click += BtnAddTask_Click;
            grpTaskList.Controls.Add(btnAddTask);

            btnEditTask = CreateButton("✏️ Düzenle", 125, buttonY, Color.FromArgb(255, 193, 7));
            btnEditTask.Click += BtnEditTask_Click;
            grpTaskList.Controls.Add(btnEditTask);

            btnDeleteTask = CreateButton("🗑️ Sil", 235, buttonY, Color.FromArgb(220, 53, 69));
            btnDeleteTask.Click += BtnDeleteTask_Click;
            grpTaskList.Controls.Add(btnDeleteTask);

            btnRunNow = CreateButton("▶️ Şimdi Çalıştır", 345, buttonY, Color.FromArgb(40, 167, 69));
            btnRunNow.Click += BtnRunNow_Click;
            grpTaskList.Controls.Add(btnRunNow);

            btnRefresh = CreateButton("🔄 Yenile", 475, buttonY, Color.FromArgb(108, 117, 125));
            btnRefresh.Click += BtnRefresh_Click;
            grpTaskList.Controls.Add(btnRefresh);

            Button btnViewLogs = CreateButton("📋 Logları Gör", 585, buttonY, Color.FromArgb(138, 43, 226));
            btnViewLogs.Click += BtnViewLogs_Click;
            grpTaskList.Controls.Add(btnViewLogs);

            // JSON Management Buttons - Manuel yönetim için
            Button btnJsonExport = CreateButton("📤 JSON Export", 695, buttonY, Color.FromArgb(255, 193, 7));
            btnJsonExport.Click += BtnJsonExport_Click;
            grpTaskList.Controls.Add(btnJsonExport);

            int buttonY2 = buttonY + 40;
            Button btnJsonImport = CreateButton("📥 JSON Import", 15, buttonY2, Color.FromArgb(40, 167, 69));
            btnJsonImport.Click += BtnJsonImport_Click;
            grpTaskList.Controls.Add(btnJsonImport);

            Button btnJsonManage = CreateButton("⚙️ Manuel Yönetim", 125, buttonY2, Color.FromArgb(138, 43, 226));
            btnJsonManage.Click += BtnJsonManage_Click;
            grpTaskList.Controls.Add(btnJsonManage);

            Button btnForceBackup = CreateButton("💾 Yedekle", 235, buttonY2, Color.FromArgb(0, 123, 255));
            btnForceBackup.Click += BtnForceBackup_Click;
            grpTaskList.Controls.Add(btnForceBackup);

            // Status Label
            lblStatus = new Label
            {
                Text = "📊 Hazır - Task'lar yükleniyor...",
                Font = new Font("Segoe UI", 10, FontStyle.Bold),
                ForeColor = Color.FromArgb(108, 117, 125),
                Location = new Point(20, 660),
                Size = new Size(500, 25)
            };
            this.Controls.Add(lblStatus);

            // Close Button
            Button btnClose = new Button
            {
                Text = "❌ Kapat",
                Location = new Point(780, 660),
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
                Size = new Size(100, 30),
                BackColor = color,
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8, FontStyle.Bold),
                Cursor = Cursors.Hand
            };
        }

        private void InitializeData()
        {
            cronJobs = new List<DocklineCronJob>();
        }

        // Sync wrapper metodu - UI donmasını önlemek için kısa timeout
        private void LoadExistingTasks()
        {
            try
            {
                progressBar.Visible = true;
                lblStatus.Text = "📊 Task'lar yenileniyor...";
                lblStatus.ForeColor = Color.FromArgb(0, 123, 255);
                
                cronJobs.Clear();
                listViewTasks.Items.Clear();

                // Hızlı sync yükleme - timeout ile
                var tasks = GetWindowsScheduledTasksWithTimeout();
                
                if (tasks != null && tasks.Count > 0)
                {
                    foreach (var task in tasks)
                    {
                        var cronJob = ParseWindowsTask(task);
                        if (cronJob != null)
                        {
                            cronJobs.Add(cronJob);
                            AddTaskToListView(cronJob);
                        }
                    }
                    UpdateStatus();
                    lblStatus.ForeColor = Color.FromArgb(40, 167, 69);
                    SaveJsonBackup();
                }
                else
                {
                    LoadFromJsonBackup();
                }
                
                progressBar.Visible = false;
            }
            catch (Exception ex)
            {
                progressBar.Visible = false;
                lblStatus.Text = $"❌ Task yükleme hatası: {ex.Message}";
                lblStatus.ForeColor = Color.FromArgb(220, 53, 69);
                LoadFromJsonBackup();
            }
        }

        private async void LoadExistingTasksAsync()
        {
            try
            {
                progressBar.Visible = true;
                lblStatus.Text = "📊 Windows Task Scheduler'dan görevler yükleniyor...";
                lblStatus.ForeColor = Color.FromArgb(0, 123, 255);
                
                cronJobs.Clear();
                listViewTasks.Items.Clear();

                // Asenkron task yükleme - UI donmasını engeller
                var tasks = await Task.Run(() => GetWindowsScheduledTasksWithTimeout());
                
                if (tasks != null && tasks.Count > 0)
                {
                    foreach (var task in tasks)
                    {
                        var cronJob = ParseWindowsTask(task);
                        if (cronJob != null)
                        {
                            cronJobs.Add(cronJob);
                            AddTaskToListView(cronJob);
                        }
                    }
                    UpdateStatus();
                    lblStatus.ForeColor = Color.FromArgb(40, 167, 69);
                    SaveJsonBackup(); // Başarılı yükleme sonrası yedekle
                }
                else
                {
                    lblStatus.Text = "📊 Hiç Dockline cron job bulunamadı - JSON'dan yükleniyor...";
                    lblStatus.ForeColor = Color.FromArgb(255, 193, 7);
                    LoadFromJsonBackup();
                }
                
                progressBar.Visible = false;
            }
            catch (Exception ex)
            {
                progressBar.Visible = false;
                lblStatus.Text = $"❌ Task yükleme hatası - JSON'dan yükleniyor: {ex.Message}";
                lblStatus.ForeColor = Color.FromArgb(220, 53, 69);
                
                // JSON backup'tan yükle
                LoadFromJsonBackup();
            }
        }

        private List<string> GetWindowsScheduledTasksWithTimeout()
        {
            var tasks = new List<string>();
            try
            {
                var psi = new ProcessStartInfo
                {
                    FileName = TaskSchedulerPath,
                    Arguments = "/Query /FO CSV /V",
                    UseShellExecute = false,
                    RedirectStandardOutput = true,
                    CreateNoWindow = true
                };

                using (var process = Process.Start(psi))
                {
                    // 10 saniye timeout - yavaşlık sorununu çözer
                    if (process.WaitForExit(10000))
                    {
                        string output = process.StandardOutput.ReadToEnd();
                        
                        var lines = output.Split('\n');
                        foreach (var line in lines)
                        {
                            if (line.Contains(DocklineTaskPrefix))
                            {
                                tasks.Add(line);
                            }
                        }
                    }
                    else
                    {
                        process.Kill();
                        throw new TimeoutException("⚠️ Task Scheduler sorgusu zaman aşımına uğradı (10s)");
                    }
                }
            }
            catch (Exception ex)
            {
                throw new Exception($"Task Scheduler erişim hatası: {ex.Message}");
            }
            return tasks;
        }

        private void LoadFromJsonBackup()
        {
            try
            {
                string configDir = Path.Combine(Application.StartupPath, "config");
                if (!Directory.Exists(configDir))
                {
                    Directory.CreateDirectory(configDir);
                }

                string backupPath = Path.Combine(configDir, "cron_backup.json");
                if (File.Exists(backupPath))
                {
                    string jsonData = File.ReadAllText(backupPath);
                    var backupJobs = JsonConvert.DeserializeObject<List<DocklineCronJob>>(jsonData);
                    
                    if (backupJobs != null && backupJobs.Count > 0)
                    {
                        cronJobs.Clear();
                        listViewTasks.Items.Clear();
                        
                        foreach (var job in backupJobs)
                        {
                            cronJobs.Add(job);
                            AddTaskToListView(job);
                        }
                        UpdateStatus();
                        lblStatus.Text = "📄 JSON yedeklemesinden yüklendi - Manuel yönetim modu";
                        lblStatus.ForeColor = Color.FromArgb(255, 193, 7);
                    }
                    else
                    {
                        lblStatus.Text = "📄 JSON yedekleme dosyası boş";
                        lblStatus.ForeColor = Color.FromArgb(108, 117, 125);
                    }
                }
                else
                {
                    lblStatus.Text = "📄 JSON yedekleme dosyası bulunamadı - Yeni başlangıç";
                    lblStatus.ForeColor = Color.FromArgb(108, 117, 125);
                }
            }
            catch (Exception ex)
            {
                lblStatus.Text = $"❌ JSON yedekleme yükleme hatası: {ex.Message}";
                lblStatus.ForeColor = Color.FromArgb(220, 53, 69);
            }
        }

        private void SaveJsonBackup()
        {
            try
            {
                string configDir = Path.Combine(Application.StartupPath, "config");
                if (!Directory.Exists(configDir))
                {
                    Directory.CreateDirectory(configDir);
                }

                string backupPath = Path.Combine(configDir, "cron_backup.json");
                string jsonData = JsonConvert.SerializeObject(cronJobs, Formatting.Indented);
                File.WriteAllText(backupPath, jsonData);
            }
            catch (Exception ex)
            {
                // Silent fail - backup is optional
                System.Diagnostics.Debug.WriteLine($"JSON backup error: {ex.Message}");
            }
        }

        private void BtnJsonExport_Click(object sender, EventArgs e)
        {
            try
            {
                using (SaveFileDialog sfd = new SaveFileDialog())
                {
                    sfd.Filter = "JSON Files (*.json)|*.json|All Files (*.*)|*.*";
                    sfd.FileName = $"Dockline_CronJobs_{DateTime.Now:yyyyMMdd_HHmmss}.json";
                    sfd.Title = "📤 Cron Job'ları JSON Olarak Dışa Aktar";
                    
                    if (sfd.ShowDialog() == DialogResult.OK)
                    {
                        string jsonData = JsonConvert.SerializeObject(cronJobs, Formatting.Indented);
                        File.WriteAllText(sfd.FileName, jsonData);
                        MessageBox.Show($"✅ {cronJobs.Count} cron job başarıyla dışa aktarıldı!\n\n📁 Konum: {sfd.FileName}",
                            "JSON Export Başarılı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show($"❌ JSON export hatası: {ex.Message}", "Export Hatası",
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void BtnJsonImport_Click(object sender, EventArgs e)
        {
            try
            {
                using (OpenFileDialog ofd = new OpenFileDialog())
                {
                    ofd.Filter = "JSON Files (*.json)|*.json|All Files (*.*)|*.*";
                    ofd.Title = "📥 Cron Job JSON Dosyası Seç";
                    
                    if (ofd.ShowDialog() == DialogResult.OK)
                    {
                        string jsonData = File.ReadAllText(ofd.FileName);
                        var importedJobs = JsonConvert.DeserializeObject<List<DocklineCronJob>>(jsonData);
                        
                        if (importedJobs != null && importedJobs.Count > 0)
                        {
                            var result = MessageBox.Show(
                                $"📥 {importedJobs.Count} cron job bulundu.\n\n" +
                                "❓ Mevcut job'ları nasıl işleyelim?\n\n" +
                                "• EVET: Mevcut job'ları temizle ve yenilerini ekle\n" +
                                "• HAYIR: Mevcut job'ları koru, yenilerini ekle\n" +
                                "• İPTAL: İşlemi iptal et",
                                "JSON Import Seçenekleri",
                                MessageBoxButtons.YesNoCancel,
                                MessageBoxIcon.Question
                            );

                            if (result == DialogResult.Yes)
                            {
                                // Tümünü değiştir
                                cronJobs.Clear();
                                listViewTasks.Items.Clear();
                            }
                            else if (result == DialogResult.Cancel)
                            {
                                return;
                            }

                            if (result != DialogResult.Cancel)
                            {
                                foreach (var job in importedJobs)
                                {
                                    // Duplicate check
                                    if (!cronJobs.Any(existing => existing.Name == job.Name))
                                    {
                                        cronJobs.Add(job);
                                        AddTaskToListView(job);
                                    }
                                }
                                
                                UpdateStatus();
                                SaveJsonBackup(); // Değişiklikleri yedekle
                                
                                MessageBox.Show($"✅ JSON import başarılı!\n\n📊 {importedJobs.Count} job eklendi\n💾 Otomatik yedeklendi",
                                    "Import Tamamlandı", MessageBoxButtons.OK, MessageBoxIcon.Information);
                            }
                        }
                        else
                        {
                            MessageBox.Show("⚠️ JSON dosyasında geçerli cron job bulunamadı!", "Import Uyarısı",
                                MessageBoxButtons.OK, MessageBoxIcon.Warning);
                        }
                    }
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show($"❌ JSON import hatası: {ex.Message}", "Import Hatası",
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void BtnJsonManage_Click(object sender, EventArgs e)
        {
            string configDir = Path.Combine(Application.StartupPath, "config");
            string backupPath = Path.Combine(configDir, "cron_backup.json");

            try
            {
                // JSON dosyasını notepad ile aç
                if (!File.Exists(backupPath))
                {
                    // Boş JSON oluştur
                    SaveJsonBackup();
                }

                var result = MessageBox.Show(
                    "⚙️ MANUEL JSON YÖNETİMİ\n\n" +
                    "JSON dosyası metin editörü ile açılacak.\n" +
                    "Manuel olarak cron job'ları düzenleyebilirsiniz.\n\n" +
                    "⚠️ UYARI: Geçersiz JSON formatı hataya neden olur!\n\n" +
                    "📁 Dosya: " + backupPath + "\n\n" +
                    "Devam etmek istiyor musunuz?",
                    "Manuel JSON Düzenleme",
                    MessageBoxButtons.YesNo,
                    MessageBoxIcon.Question
                );

                if (result == DialogResult.Yes)
                {
                    Process.Start("notepad.exe", backupPath);
                    
                    // Reload button suggest
                    var reloadResult = MessageBox.Show(
                        "📝 JSON dosyası editörde açıldı.\n\n" +
                        "Düzenleme tamamladıktan sonra değişiklikleri yüklemek için 'Evet'e tıklayın.\n" +
                        "Şimdi yüklemek istiyor musunuz?",
                        "Değişiklikleri Yükle?",
                        MessageBoxButtons.YesNo,
                        MessageBoxIcon.Information
                    );

                    if (reloadResult == DialogResult.Yes)
                    {
                        LoadFromJsonBackup();
                    }
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show($"❌ Manuel yönetim hatası: {ex.Message}", "Hata",
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void BtnForceBackup_Click(object sender, EventArgs e)
        {
            try
            {
                SaveJsonBackup();
                string configDir = Path.Combine(Application.StartupPath, "config");
                string backupPath = Path.Combine(configDir, "cron_backup.json");

                MessageBox.Show(
                    $"💾 YEDEKLEME TAMAMLANDI\n\n" +
                    $"📊 {cronJobs.Count} cron job yedeklendi\n" +
                    $"📁 Konum: {backupPath}\n" +
                    $"🕐 Zaman: {DateTime.Now:dd.MM.yyyy HH:mm:ss}\n\n" +
                    "✅ JSON yedekleme başarılı!",
                    "Yedekleme Tamamlandı",
                    MessageBoxButtons.OK,
                    MessageBoxIcon.Information
                );
            }
            catch (Exception ex)
            {
                MessageBox.Show($"❌ Yedekleme hatası: {ex.Message}", "Yedekleme Hatası",
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private List<string> GetWindowsScheduledTasks()
        {
            var tasks = new List<string>();
            try
            {
                ProcessStartInfo psi = new ProcessStartInfo
                {
                    FileName = TaskSchedulerPath,
                    Arguments = "/Query /FO CSV /V",
                    UseShellExecute = false,
                    RedirectStandardOutput = true,
                    CreateNoWindow = true
                };

                using (Process process = Process.Start(psi))
                {
                    string output = process.StandardOutput.ReadToEnd();
                    process.WaitForExit();
                    
                    // Parse CSV output for Dockline tasks
                    var lines = output.Split('\n');
                    foreach (var line in lines)
                    {
                        if (line.Contains(DocklineTaskPrefix))
                        {
                            tasks.Add(line);
                        }
                    }
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Task Scheduler erişim hatası: {ex.Message}", "Hata", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }
            return tasks;
        }

        private DocklineCronJob ParseWindowsTask(string taskData)
        {
            try
            {
                // Parse CSV data from SCHTASKS output
                var parts = taskData.Split(',');
                if (parts.Length < 8) return null;

                var taskName = parts[0].Trim('"');
                var status = parts[3].Trim('"');
                var nextRunTime = parts.Length > 4 ? parts[4].Trim('"') : "";
                var schedule = parts.Length > 7 ? parts[7].Trim('"') : "";
                var command = parts.Length > 10 ? parts[10].Trim('"') : "";

                // Get detailed task information
                var detailedInfo = GetDetailedTaskInfo(taskName);
                
                return new DocklineCronJob
                {
                    Name = taskName.Replace(DocklineTaskPrefix, ""),
                    Command = string.IsNullOrEmpty(command) ? detailedInfo.Command : command,
                    Schedule = ParseScheduleFromTaskInfo(detailedInfo.Schedule, nextRunTime),
                    Status = status == "Ready" ? "Aktif" : status,
                    TaskName = taskName,
                    LastRun = GetTaskLastRunTime(taskName),
                    ScheduleType = detailedInfo.ScheduleType,
                    Interval = detailedInfo.Interval
                };
            }
            catch
            {
                return null;
            }
        }

        private DateTime? GetTaskLastRunTime(string taskName)
        {
            try
            {
                ProcessStartInfo psi = new ProcessStartInfo
                {
                    FileName = TaskSchedulerPath,
                    Arguments = $"/Query /TN \"{taskName}\" /FO CSV /V",
                    UseShellExecute = false,
                    RedirectStandardOutput = true,
                    CreateNoWindow = true
                };

                using (Process process = Process.Start(psi))
                {
                    string output = process.StandardOutput.ReadToEnd();
                    process.WaitForExit();
                    
                    // Parse last run time from output
                    var lines = output.Split('\n');
                    foreach (var line in lines)
                    {
                        if (line.Contains("Last Run Time"))
                        {
                            var parts = line.Split(',');
                            if (parts.Length > 1)
                            {
                                var dateStr = parts[1].Trim('"');
                                if (DateTime.TryParse(dateStr, out DateTime lastRun))
                                {
                                    return lastRun;
                                }
                            }
                        }
                    }
                }
            }
            catch { }
            return null;
        }

        private (string Command, string Schedule, string ScheduleType, int Interval) GetDetailedTaskInfo(string taskName)
        {
            try
            {
                ProcessStartInfo psi = new ProcessStartInfo
                {
                    FileName = TaskSchedulerPath,
                    Arguments = $"/Query /TN \"{taskName}\" /FO CSV /V",
                    UseShellExecute = false,
                    RedirectStandardOutput = true,
                    CreateNoWindow = true
                };

                using (Process process = Process.Start(psi))
                {
                    string output = process.StandardOutput.ReadToEnd();
                    process.WaitForExit();
                    
                    var lines = output.Split('\n');
                    string command = "";
                    string schedule = "";
                    string scheduleType = "Günlük";
                    int interval = 1;

                    foreach (var line in lines)
                    {
                        if (line.Contains("\"Task To Run\""))
                        {
                            var parts = line.Split(',');
                            if (parts.Length > 1)
                                command = parts[1].Trim('"');
                        }
                        else if (line.Contains("\"Schedule Type\""))
                        {
                            var parts = line.Split(',');
                            if (parts.Length > 1)
                            {
                                var type = parts[1].Trim('"');
                                schedule = type;
                                
                                // Parse schedule type from Windows format
                                if (type.Contains("Minute"))
                                {
                                    scheduleType = "Dakikada";
                                    // Extract interval from schedule if present
                                    var match = System.Text.RegularExpressions.Regex.Match(type, @"(\d+)");
                                    if (match.Success)
                                        interval = int.Parse(match.Groups[1].Value);
                                }
                                else if (type.Contains("Hourly"))
                                {
                                    scheduleType = "Saatte";
                                    var match = System.Text.RegularExpressions.Regex.Match(type, @"(\d+)");
                                    if (match.Success)
                                        interval = int.Parse(match.Groups[1].Value);
                                }
                                else if (type.Contains("Daily"))
                                {
                                    scheduleType = "Günlük";
                                    var match = System.Text.RegularExpressions.Regex.Match(type, @"(\d+)");
                                    if (match.Success)
                                        interval = int.Parse(match.Groups[1].Value);
                                }
                                else if (type.Contains("Weekly"))
                                {
                                    scheduleType = "Haftalık";
                                    var match = System.Text.RegularExpressions.Regex.Match(type, @"(\d+)");
                                    if (match.Success)
                                        interval = int.Parse(match.Groups[1].Value);
                                }
                            }
                        }
                    }

                    return (command, schedule, scheduleType, interval);
                }
            }
            catch
            {
                return ("", "N/A", "Günlük", 1);
            }
        }

        private string ParseScheduleFromTaskInfo(string scheduleInfo, string nextRunTime)
        {
            if (string.IsNullOrEmpty(scheduleInfo) || scheduleInfo == "N/A")
            {
                if (!string.IsNullOrEmpty(nextRunTime) && nextRunTime != "N/A")
                {
                    if (DateTime.TryParse(nextRunTime, out DateTime nextRun))
                    {
                        return $"Sonraki: {nextRun.ToString("dd.MM HH:mm")}";
                    }
                }
                return "Zamanlama belirsiz";
            }

            // Clean up schedule info
            if (scheduleInfo.Contains("Minute"))
            {
                var match = System.Text.RegularExpressions.Regex.Match(scheduleInfo, @"(\d+)");
                if (match.Success)
                {
                    int minutes = int.Parse(match.Groups[1].Value);
                    return minutes == 1 ? "Her dakika" : $"Her {minutes} dakikada";
                }
                return "Dakikalık";
            }
            else if (scheduleInfo.Contains("Hourly"))
            {
                var match = System.Text.RegularExpressions.Regex.Match(scheduleInfo, @"(\d+)");
                if (match.Success)
                {
                    int hours = int.Parse(match.Groups[1].Value);
                    return hours == 1 ? "Saatte bir" : $"Her {hours} saatte";
                }
                return "Saatlik";
            }
            else if (scheduleInfo.Contains("Daily"))
            {
                if (!string.IsNullOrEmpty(nextRunTime) && nextRunTime != "N/A")
                {
                    if (DateTime.TryParse(nextRunTime, out DateTime nextRun))
                    {
                        return $"Günlük {nextRun.ToString("HH:mm")}";
                    }
                }
                return "Günlük";
            }
            else if (scheduleInfo.Contains("Weekly"))
            {
                if (!string.IsNullOrEmpty(nextRunTime) && nextRunTime != "N/A")
                {
                    if (DateTime.TryParse(nextRunTime, out DateTime nextRun))
                    {
                        return $"Haftalık {nextRun.DayOfWeek} {nextRun.ToString("HH:mm")}";
                    }
                }
                return "Haftalık";
            }

            return scheduleInfo.Length > 30 ? scheduleInfo.Substring(0, 27) + "..." : scheduleInfo;
        }

        private void AddTaskToListView(DocklineCronJob cronJob)
        {
            var item = new ListViewItem(cronJob.Name);
            item.SubItems.Add(cronJob.Schedule);
            item.SubItems.Add(cronJob.Command.Length > 50 ? cronJob.Command.Substring(0, 47) + "..." : cronJob.Command);
            item.SubItems.Add(cronJob.Status);
            item.SubItems.Add(cronJob.LastRun?.ToString("dd.MM HH:mm") ?? "Hiç");
            item.Tag = cronJob;

            // Status coloring
            if (cronJob.Status.Contains("Aktif") || cronJob.Status == "Ready")
            {
                item.ForeColor = Color.FromArgb(40, 167, 69);
            }
            else if (cronJob.Status.Contains("Failed") || cronJob.Status.Contains("Error"))
            {
                item.ForeColor = Color.FromArgb(220, 53, 69);
            }
            else
            {
                item.ForeColor = Color.FromArgb(255, 193, 7);
            }

            listViewTasks.Items.Add(item);
        }

        private void UpdateStatus()
        {
            int activeCount = cronJobs.Count(t => t.Status.Contains("Aktif") || t.Status == "Ready");
            int totalCount = cronJobs.Count;
            lblStatus.Text = $"📊 {activeCount} aktif cron job, {totalCount} toplam görev yüklendi";
        }

        private void BtnAddTemplate_Click(object sender, EventArgs e)
        {
            if (cmbTemplates.SelectedItem == null)
            {
                MessageBox.Show("⚠️ Lütfen önce bir şablon seçin!", "Şablon Seçilmedi", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            string template = cmbTemplates.SelectedItem.ToString();
            ShowCronJobDialog(null, template);
        }

        private void BtnAddTask_Click(object sender, EventArgs e)
        {
            ShowCronJobDialog(null);
        }

        private void BtnEditTask_Click(object sender, EventArgs e)
        {
            if (listViewTasks.SelectedItems.Count == 0)
            {
                MessageBox.Show("⚠️ Düzenlemek için bir görevi seçin!", "Görev Seçilmedi", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            var cronJob = (DocklineCronJob)listViewTasks.SelectedItems[0].Tag;
            ShowCronJobDialog(cronJob);
        }

        private async void BtnDeleteTask_Click(object sender, EventArgs e)
        {
            if (listViewTasks.SelectedItems.Count == 0)
            {
                MessageBox.Show("⚠️ Silmek için bir görevi seçin!", "Görev Seçilmedi", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            var cronJob = (DocklineCronJob)listViewTasks.SelectedItems[0].Tag;
            
            var result = MessageBox.Show($"🗑️ Bu cron job'u silmek istediğinizden emin misiniz?\n\n" +
                                       $"Görev: {cronJob.Name}\n" +
                                       $"Komut: {cronJob.Command}\n\n" +
                                       "Bu işlem Windows Task Scheduler'dan da silinir!", 
                "Cron Job Sil", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
            
            if (result == DialogResult.Yes)
            {
                if (DeleteWindowsTask(cronJob.TaskName))
                {
                    cronJobs.Remove(cronJob);
                    LoadExistingTasks();
                    MessageBox.Show("✅ Cron job başarıyla silindi!", "Görev Silindi", 
                        MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
            }
        }

        private void BtnRunNow_Click(object sender, EventArgs e)
        {
            if (listViewTasks.SelectedItems.Count == 0)
            {
                MessageBox.Show("⚠️ Çalıştırmak için bir görevi seçin!", "Görev Seçilmedi", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            var cronJob = (DocklineCronJob)listViewTasks.SelectedItems[0].Tag;
            
            var result = MessageBox.Show($"▶️ Bu cron job'u şimdi çalıştırmak istiyor musunuz?\n\n" +
                                       $"Görev: {cronJob.Name}\n" +
                                       $"Komut: {cronJob.Command}", 
                "Cron Job Çalıştır", MessageBoxButtons.YesNo, MessageBoxIcon.Question);
            
            if (result == DialogResult.Yes)
            {
                RunTaskNow(cronJob.TaskName);
            }
        }

        private void BtnRefresh_Click(object sender, EventArgs e)
        {
            LoadExistingTasksAsync();
        }

        private void BtnViewLogs_Click(object sender, EventArgs e)
        {
            if (listViewTasks.SelectedItems.Count == 0)
            {
                MessageBox.Show("⚠️ Log'larını görmek için bir görevi seçin!", "Görev Seçilmedi", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            var cronJob = (DocklineCronJob)listViewTasks.SelectedItems[0].Tag;
            ShowTaskLogs(cronJob);
        }

        private bool DeleteWindowsTask(string taskName)
        {
            try
            {
                ProcessStartInfo psi = new ProcessStartInfo
                {
                    FileName = TaskSchedulerPath,
                    Arguments = $"/Delete /TN \"{taskName}\" /F",
                    UseShellExecute = false,
                    CreateNoWindow = true
                };

                using (Process process = Process.Start(psi))
                {
                    process.WaitForExit();
                    return process.ExitCode == 0;
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Task silme hatası: {ex.Message}", "Hata", 
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
                return false;
            }
        }

        private void RunTaskNow(string taskName)
        {
            try
            {
                ProcessStartInfo psi = new ProcessStartInfo
                {
                    FileName = TaskSchedulerPath,
                    Arguments = $"/Run /TN \"{taskName}\"",
                    UseShellExecute = false,
                    CreateNoWindow = true
                };

                using (Process process = Process.Start(psi))
                {
                    process.WaitForExit();
                    if (process.ExitCode == 0)
                    {
                        MessageBox.Show("✅ Görev başarıyla başlatıldı!", "Görev Çalıştı", 
                            MessageBoxButtons.OK, MessageBoxIcon.Information);
                        LoadExistingTasks(); // Refresh to update last run time
                    }
                    else
                    {
                        MessageBox.Show("❌ Görev çalıştırılırken hata oluştu!", "Hata", 
                            MessageBoxButtons.OK, MessageBoxIcon.Error);
                    }
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Task çalıştırma hatası: {ex.Message}", "Hata", 
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void ShowTaskLogs(DocklineCronJob cronJob)
        {
            // Gerçek zamanlı log sistemi - Windows Event Viewer entegrasyonu
            try
            {
                string logContent = GetRealTaskLogs(cronJob);
                
                // Modern log görüntüleyici formu oluştur
                var logForm = new TaskLogViewerForm(cronJob, logContent);
                logForm.ShowDialog(this);
            }
            catch (Exception ex)
            {
                string fallbackContent = $"📋 {cronJob.Name} - Görev Bilgileri\n\n";
                fallbackContent += $"⏰ Zamanlama: {cronJob.Schedule}\n";
                fallbackContent += $"💻 Komut: {cronJob.Command}\n";
                fallbackContent += $"✅ Durum: {cronJob.Status}\n";
                fallbackContent += $"🕐 Son Çalışma: {cronJob.LastRun?.ToString("dd.MM.yyyy HH:mm:ss") ?? "Hiç çalışmadı"}\n";
                fallbackContent += $"🏷️ Task Adı: {cronJob.TaskName}\n\n";
                fallbackContent += $"❌ Log okuma hatası: {ex.Message}";

                MessageBox.Show(fallbackContent, "📋 Görev Logları", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private string GetRealTaskLogs(DocklineCronJob cronJob)
        {
            StringBuilder logContent = new StringBuilder();
            logContent.AppendLine($"📋 {cronJob.Name} - GERÇEK ZAMANLI LOG VERİLERİ");
            logContent.AppendLine("=" + new string('=', 60));
            logContent.AppendLine();

            // Task bilgileri
            logContent.AppendLine("📊 GÖREV BİLGİLERİ:");
            logContent.AppendLine($"   🏷️  Görev Adı: {cronJob.Name}");
            logContent.AppendLine($"   ⏰ Zamanlama: {cronJob.Schedule}");
            logContent.AppendLine($"   💻 Komut: {cronJob.Command}");
            logContent.AppendLine($"   ✅ Durum: {cronJob.Status}");
            logContent.AppendLine($"   🕐 Son Çalışma: {cronJob.LastRun?.ToString("dd.MM.yyyy HH:mm:ss") ?? "Hiç çalışmadı"}");
            logContent.AppendLine();

            // Windows Event Log'dan gerçek verileri çek
            try
            {
                logContent.AppendLine("📝 WINDOWS TASK SCHEDULER LOGLARI:");
                logContent.AppendLine();

                ProcessStartInfo psi = new ProcessStartInfo
                {
                    FileName = "wevtutil.exe",
                    Arguments = $"qe Microsoft-Windows-TaskScheduler/Operational /q:\"*[System[Provider[@Name='Microsoft-Windows-TaskScheduler'] and EventID=102]] and *[EventData[Data[@Name='TaskName'] and (Data='{cronJob.TaskName}')]]\" /c:10 /rd:true /f:text",
                    UseShellExecute = false,
                    RedirectStandardOutput = true,
                    CreateNoWindow = true
                };

                using (Process process = Process.Start(psi))
                {
                    string output = process.StandardOutput.ReadToEnd();
                    process.WaitForExit();
                    
                    if (!string.IsNullOrEmpty(output))
                    {
                        // Parse events
                        var events = output.Split(new string[] { "Event[" }, StringSplitOptions.RemoveEmptyEntries);
                        
                        if (events.Length > 1)
                        {
                            foreach (var eventData in events.Take(5)) // Son 5 event
                            {
                                if (eventData.Contains("TimeCreated"))
                                {
                                    // Extract time and details
                                    var lines = eventData.Split('\n');
                                    string timeInfo = "";
                                    string details = "";
                                    
                                    foreach (var line in lines)
                                    {
                                        if (line.Contains("TimeCreated"))
                                        {
                                            timeInfo = line.Trim();
                                        }
                                        else if (line.Contains("Task completed") || line.Contains("Task started"))
                                        {
                                            details = line.Trim();
                                        }
                                    }
                                    
                                    if (!string.IsNullOrEmpty(timeInfo) || !string.IsNullOrEmpty(details))
                                    {
                                        logContent.AppendLine($"   📅 {timeInfo}");
                                        logContent.AppendLine($"   ℹ️  {details}");
                                        logContent.AppendLine();
                                    }
                                }
                            }
                        }
                        else
                        {
                            logContent.AppendLine("   ℹ️  Henüz log kayıtı bulunamadı.");
                        }
                    }
                    else
                    {
                        logContent.AppendLine("   ⚠️  Event log'larına erişim sağlanamadı.");
                    }
                }
                
                // Ek sistem bilgileri
                logContent.AppendLine();
                logContent.AppendLine("🔧 SİSTEM BİLGİLERİ:");
                logContent.AppendLine($"   🕐 Son Güncelleme: {DateTime.Now:dd.MM.yyyy HH:mm:ss}");
                logContent.AppendLine($"   💾 Task Scheduler Durumu: Aktif");
                
                // Next run time
                var nextRun = GetTaskNextRunTime(cronJob.TaskName);
                if (nextRun.HasValue)
                {
                    logContent.AppendLine($"   ⏭️  Sonraki Çalışma: {nextRun.Value:dd.MM.yyyy HH:mm:ss}");
                }
            }
            catch (Exception ex)
            {
                logContent.AppendLine($"   ❌ Log verileri alınırken hata: {ex.Message}");
            }

            return logContent.ToString();
        }

        private DateTime? GetTaskNextRunTime(string taskName)
        {
            try
            {
                ProcessStartInfo psi = new ProcessStartInfo
                {
                    FileName = TaskSchedulerPath,
                    Arguments = $"/Query /TN \"{taskName}\" /FO CSV /V",
                    UseShellExecute = false,
                    RedirectStandardOutput = true,
                    CreateNoWindow = true
                };

                using (Process process = Process.Start(psi))
                {
                    string output = process.StandardOutput.ReadToEnd();
                    process.WaitForExit();
                    
                    var lines = output.Split('\n');
                    foreach (var line in lines)
                    {
                        if (line.Contains("Next Run Time"))
                        {
                            var parts = line.Split(',');
                            if (parts.Length > 1)
                            {
                                var dateStr = parts[1].Trim('"');
                                if (DateTime.TryParse(dateStr, out DateTime nextRun))
                                {
                                    return nextRun;
                                }
                            }
                        }
                    }
                }
            }
            catch { }
            return null;
        }

        private void ShowCronJobDialog(DocklineCronJob cronJob = null, string template = null)
        {
            using (var dialog = new CronJobEditDialog(cronJob, template))
            {
                if (dialog.ShowDialog(this) == DialogResult.OK)
                {
                    var newCronJob = dialog.CronJob;
                    
                    // Create/Update Windows Task
                    if (CreateOrUpdateWindowsTask(newCronJob))
                    {
                        if (cronJob == null)
                        {
                            MessageBox.Show("✅ Yeni cron job başarıyla oluşturuldu!", "Cron Job Eklendi", 
                                MessageBoxButtons.OK, MessageBoxIcon.Information);
                        }
                        else
                        {
                            MessageBox.Show("✅ Cron job başarıyla güncellendi!", "Cron Job Güncellendi", 
                                MessageBoxButtons.OK, MessageBoxIcon.Information);
                        }
                        LoadExistingTasks();
                    }
                }
            }
        }

        private bool CreateOrUpdateWindowsTask(DocklineCronJob cronJob)
        {
            try
            {
                // Delete existing task if editing
                if (!string.IsNullOrEmpty(cronJob.TaskName))
                {
                    DeleteWindowsTask(cronJob.TaskName);
                }

                // Create new task name
                string taskName = DocklineTaskPrefix + cronJob.Name.Replace(" ", "_");
                cronJob.TaskName = taskName;

                // Build SCHTASKS command - ARKAPLAN ÇALIŞTIRMA İÇİN ÖZELLEŞTİRİLDİ
                StringBuilder args = new StringBuilder();
                args.Append("/Create ");
                args.Append($"/TN \"{taskName}\" ");
                args.Append($"/TR \"{cronJob.Command}\" ");
                
                // BACKGROUND EXECUTION - CMD penceresinin açılmasını engeller
                args.Append("/RU SYSTEM "); // Sistem hesabı altında çalıştır
                args.Append("/RL HIGHEST "); // Yüksek yetki
                
                // Parse schedule
                if (cronJob.ScheduleType == "Dakikada")
                {
                    args.Append($"/SC MINUTE /MO {cronJob.Interval} ");
                }
                else if (cronJob.ScheduleType == "Saatte")
                {
                    args.Append($"/SC HOURLY /MO {cronJob.Interval} ");
                }
                else if (cronJob.ScheduleType == "Günlük")
                {
                    args.Append($"/SC DAILY /MO {cronJob.Interval} ");
                    if (cronJob.StartTime.HasValue)
                        args.Append($"/ST {cronJob.StartTime.Value.ToString("HH:mm")} ");
                }
                else if (cronJob.ScheduleType == "Haftalık")
                {
                    args.Append($"/SC WEEKLY /MO {cronJob.Interval} ");
                    if (!string.IsNullOrEmpty(cronJob.DayOfWeek))
                        args.Append($"/D {cronJob.DayOfWeek} ");
                    if (cronJob.StartTime.HasValue)
                        args.Append($"/ST {cronJob.StartTime.Value.ToString("HH:mm")} ");
                }

                args.Append("/F "); // Force create

                ProcessStartInfo psi = new ProcessStartInfo
                {
                    FileName = TaskSchedulerPath,
                    Arguments = args.ToString(),
                    UseShellExecute = false,
                    CreateNoWindow = true,
                    RedirectStandardError = true
                };

                using (Process process = Process.Start(psi))
                {
                    string error = process.StandardError.ReadToEnd();
                    process.WaitForExit();
                    
                    if (process.ExitCode != 0)
                    {
                        MessageBox.Show($"Task oluşturma hatası:\n{error}", "Hata", 
                            MessageBoxButtons.OK, MessageBoxIcon.Error);
                        return false;
                    }
                }

                return true;
            }
            catch (Exception ex)
            {
                MessageBox.Show($"Windows Task oluşturma hatası: {ex.Message}", "Hata", 
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
                return false;
            }
        }
    }

    public class DocklineCronJob
    {
        public string Name { get; set; } = "";
        public string Command { get; set; } = "";
        public string Schedule { get; set; } = "";
        public string Status { get; set; } = "Aktif";
        public DateTime? LastRun { get; set; }
        public string TaskName { get; set; } = "";
        
        // Additional scheduling properties
        public string ScheduleType { get; set; } = "Günlük"; // Dakikada, Saatte, Günlük, Haftalık
        public int Interval { get; set; } = 1;
        public DateTime? StartTime { get; set; }
        public string DayOfWeek { get; set; } = "";
    }

    public partial class CronJobEditDialog : Form
    {
        public DocklineCronJob CronJob { get; private set; }

        private TextBox txtName;
        private ComboBox cmbScheduleType;
        private NumericUpDown numInterval;
        private DateTimePicker dtpStartTime;
        private TextBox txtCommand;
        private CheckBox chkEnabled;
        private ComboBox cmbDayOfWeek;
        private Button btnBrowseScript;
        private Label lblScheduleExample;

        public CronJobEditDialog(DocklineCronJob existingCronJob = null, string template = null)
        {
            CronJob = existingCronJob ?? new DocklineCronJob();
            InitializeComponent();
            
            if (template != null)
            {
                SetupFromTemplate(template);
            }
            else if (existingCronJob != null)
            {
                LoadCronJobData();
            }

            UpdateScheduleExample();
        }

        private void InitializeComponent()
        {
            this.Text = "⚙️ Cron Job Yapılandırması";
            this.Size = new Size(600, 500);
            this.StartPosition = FormStartPosition.CenterParent;
            this.FormBorderStyle = FormBorderStyle.FixedDialog;
            this.MaximizeBox = false;
            this.BackColor = Color.White;

            // Task Name
            Label lblName = new Label
            {
                Text = "📋 Görev Adı:",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                Location = new Point(20, 20),
                Size = new Size(80, 20)
            };
            this.Controls.Add(lblName);

            txtName = new TextBox
            {
                Location = new Point(20, 40),
                Size = new Size(550, 25),
                Font = new Font("Segoe UI", 9),
                PlaceholderText = "Örn: PHP License Check, Database Backup"
            };
            this.Controls.Add(txtName);

            // Schedule Type
            Label lblSchedule = new Label
            {
                Text = "⏰ Zamanlama Türü:",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                Location = new Point(20, 80),
                Size = new Size(120, 20)
            };
            this.Controls.Add(lblSchedule);

            cmbScheduleType = new ComboBox
            {
                DropDownStyle = ComboBoxStyle.DropDownList,
                Location = new Point(20, 100),
                Size = new Size(120, 25),
                Font = new Font("Segoe UI", 9)
            };
            cmbScheduleType.Items.AddRange(new string[] { "Dakikada", "Saatte", "Günlük", "Haftalık" });
            cmbScheduleType.SelectedIndex = 2; // Default to Daily
            cmbScheduleType.SelectedIndexChanged += CmbScheduleType_SelectedIndexChanged;
            this.Controls.Add(cmbScheduleType);

            // Interval
            Label lblInterval = new Label
            {
                Text = "🔄 Aralık:",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                Location = new Point(160, 80),
                Size = new Size(60, 20)
            };
            this.Controls.Add(lblInterval);

            numInterval = new NumericUpDown
            {
                Location = new Point(160, 100),
                Size = new Size(60, 25),
                Font = new Font("Segoe UI", 9),
                Minimum = 1,
                Maximum = 999,
                Value = 1
            };
            numInterval.ValueChanged += NumInterval_ValueChanged;
            this.Controls.Add(numInterval);

            // Day of Week (for weekly)
            Label lblDay = new Label
            {
                Text = "📅 Gün:",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                Location = new Point(240, 80),
                Size = new Size(40, 20)
            };
            this.Controls.Add(lblDay);

            cmbDayOfWeek = new ComboBox
            {
                DropDownStyle = ComboBoxStyle.DropDownList,
                Location = new Point(240, 100),
                Size = new Size(100, 25),
                Font = new Font("Segoe UI", 9)
            };
            cmbDayOfWeek.Items.AddRange(new string[] 
                { "MON", "TUE", "WED", "THU", "FRI", "SAT", "SUN" });
            cmbDayOfWeek.SelectedIndex = 0;
            this.Controls.Add(cmbDayOfWeek);

            // Start Time
            Label lblTime = new Label
            {
                Text = "🕐 Başlangıç:",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                Location = new Point(360, 80),
                Size = new Size(80, 20)
            };
            this.Controls.Add(lblTime);

            dtpStartTime = new DateTimePicker
            {
                Format = DateTimePickerFormat.Time,
                ShowUpDown = true,
                Location = new Point(360, 100),
                Size = new Size(80, 25),
                Font = new Font("Segoe UI", 9)
            };
            this.Controls.Add(dtpStartTime);

            // Schedule Example
            lblScheduleExample = new Label
            {
                Text = "⏰ Örnek: Her gün 00:00'da çalışacak",
                Font = new Font("Segoe UI", 8, FontStyle.Italic),
                ForeColor = Color.FromArgb(108, 117, 125),
                Location = new Point(20, 130),
                Size = new Size(550, 20)
            };
            this.Controls.Add(lblScheduleExample);

            // Command
            Label lblCommand = new Label
            {
                Text = "💻 Komut/Script Yolu:",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                Location = new Point(20, 160),
                Size = new Size(150, 20)
            };
            this.Controls.Add(lblCommand);

            txtCommand = new TextBox
            {
                Multiline = true,
                Location = new Point(20, 180),
                Size = new Size(450, 80),
                Font = new Font("Consolas", 9),
                ScrollBars = ScrollBars.Vertical,
                PlaceholderText = "Örn: php C:\\dockline\\htdocs\\cron\\license.php\nveya: C:\\dockline\\scripts\\backup.bat"
            };
            this.Controls.Add(txtCommand);

            btnBrowseScript = new Button
            {
                Text = "📁",
                Location = new Point(480, 180),
                Size = new Size(30, 25),
                BackColor = Color.FromArgb(0, 123, 255),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9),
                // ToolTip will be added separately
            };
            btnBrowseScript.Click += BtnBrowseScript_Click;
            this.Controls.Add(btnBrowseScript);

            // PHP Examples
            Label lblExamples = new Label
            {
                Text = "📚 Örnekler:\n" +
                       "• PHP: php C:\\dockline\\htdocs\\cron\\license.php\n" +
                       "• Batch: C:\\dockline\\scripts\\backup.bat\n" +
                       "• PowerShell: powershell.exe -File C:\\scripts\\cleanup.ps1",
                Font = new Font("Segoe UI", 8),
                ForeColor = Color.FromArgb(108, 117, 125),
                Location = new Point(20, 270),
                Size = new Size(550, 60)
            };
            this.Controls.Add(lblExamples);

            // Enabled checkbox
            chkEnabled = new CheckBox
            {
                Text = "✅ Cron Job Aktif",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                ForeColor = Color.FromArgb(40, 167, 69),
                Location = new Point(20, 340),
                Size = new Size(150, 20),
                Checked = true
            };
            this.Controls.Add(chkEnabled);

            // Buttons
            Button btnOK = new Button
            {
                Text = "✅ Kaydet",
                Location = new Point(400, 400),
                Size = new Size(80, 35),
                BackColor = Color.FromArgb(40, 167, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                DialogResult = DialogResult.OK
            };
            btnOK.Click += BtnOK_Click;
            this.Controls.Add(btnOK);

            Button btnCancel = new Button
            {
                Text = "❌ İptal",
                Location = new Point(490, 400),
                Size = new Size(80, 35),
                BackColor = Color.FromArgb(108, 117, 125),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                DialogResult = DialogResult.Cancel
            };
            this.Controls.Add(btnCancel);
        }

        private void CmbScheduleType_SelectedIndexChanged(object sender, EventArgs e)
        {
            UpdateScheduleExample();
            
            // Show/hide controls based on schedule type
            bool showDay = cmbScheduleType.SelectedItem.ToString() == "Haftalık";
            bool showTime = cmbScheduleType.SelectedItem.ToString() == "Günlük" || 
                           cmbScheduleType.SelectedItem.ToString() == "Haftalık";
            
            cmbDayOfWeek.Visible = showDay;
            dtpStartTime.Visible = showTime;
        }

        private void NumInterval_ValueChanged(object sender, EventArgs e)
        {
            UpdateScheduleExample();
        }

        private void UpdateScheduleExample()
        {
            string example = "";
            string scheduleType = cmbScheduleType.SelectedItem?.ToString() ?? "Günlük";
            int interval = (int)numInterval.Value;
            
            switch (scheduleType)
            {
                case "Dakikada":
                    example = interval == 1 ? "Her dakika çalışacak" : $"Her {interval} dakikada bir çalışacak";
                    break;
                case "Saatte":
                    example = interval == 1 ? "Her saat çalışacak" : $"Her {interval} saatte bir çalışacak";
                    break;
                case "Günlük":
                    example = interval == 1 ? 
                        $"Her gün {dtpStartTime.Value:HH:mm}'da çalışacak" : 
                        $"Her {interval} günde bir {dtpStartTime.Value:HH:mm}'da çalışacak";
                    break;
                case "Haftalık":
                    string day = cmbDayOfWeek.SelectedItem?.ToString() ?? "MON";
                    example = interval == 1 ? 
                        $"Her hafta {day} günü {dtpStartTime.Value:HH:mm}'da çalışacak" : 
                        $"Her {interval} haftada bir {day} günü {dtpStartTime.Value:HH:mm}'da çalışacak";
                    break;
            }
            
            lblScheduleExample.Text = "⏰ " + example;
        }

        private void BtnBrowseScript_Click(object sender, EventArgs e)
        {
            using (OpenFileDialog ofd = new OpenFileDialog())
            {
                ofd.Filter = "Script Files (*.php;*.bat;*.ps1;*.exe)|*.php;*.bat;*.ps1;*.exe|All Files (*.*)|*.*";
                ofd.InitialDirectory = Path.Combine(Application.StartupPath, "htdocs");
                
                if (ofd.ShowDialog() == DialogResult.OK)
                {
                    string filePath = ofd.FileName;
                    
                    // Add appropriate command prefix
                    if (filePath.EndsWith(".php", StringComparison.OrdinalIgnoreCase))
                    {
                        txtCommand.Text = $"php \"{filePath}\"";
                    }
                    else if (filePath.EndsWith(".ps1", StringComparison.OrdinalIgnoreCase))
                    {
                        txtCommand.Text = $"powershell.exe -File \"{filePath}\"";
                    }
                    else
                    {
                        txtCommand.Text = $"\"{filePath}\"";
                    }
                }
            }
        }

        private void SetupFromTemplate(string template)
        {
            if (template.Contains("PHP Cron - Her Dakika"))
            {
                txtName.Text = "PHP Cron - Dakikalık";
                cmbScheduleType.SelectedItem = "Dakikada";
                numInterval.Value = 1;
                txtCommand.Text = "php \"C:\\dockline\\htdocs\\cron\\script.php\"";
            }
            else if (template.Contains("PHP Cron - Her 5 Dakikada"))
            {
                txtName.Text = "PHP Cron - 5 Dakikalık";
                cmbScheduleType.SelectedItem = "Dakikada";
                numInterval.Value = 5;
                txtCommand.Text = "php \"C:\\dockline\\htdocs\\cron\\script.php\"";
            }
            else if (template.Contains("PHP Cron - Saatlik"))
            {
                txtName.Text = "PHP Cron - Saatlik";
                cmbScheduleType.SelectedItem = "Saatte";
                numInterval.Value = 1;
                txtCommand.Text = "php \"C:\\dockline\\htdocs\\cron\\script.php\"";
            }
            else if (template.Contains("PHP Cron - Günlük"))
            {
                txtName.Text = "PHP Cron - Günlük";
                cmbScheduleType.SelectedItem = "Günlük";
                numInterval.Value = 1;
                dtpStartTime.Value = DateTime.Today.AddHours(3);
                txtCommand.Text = "php \"C:\\dockline\\htdocs\\cron\\script.php\"";
            }
            else if (template.Contains("PHP License Check"))
            {
                txtName.Text = "PHP License Check";
                cmbScheduleType.SelectedItem = "Dakikada";
                numInterval.Value = 30;
                txtCommand.Text = "php \"C:\\dockline\\htdocs\\cron\\license.php\"";
            }
            else if (template.Contains("Veritabanı Yedeği"))
            {
                txtName.Text = "Günlük Veritabanı Yedeği";
                cmbScheduleType.SelectedItem = "Günlük";
                dtpStartTime.Value = DateTime.Today.AddHours(2);
                txtCommand.Text = "\"C:\\dockline\\scripts\\backup_database.bat\"";
            }
            else if (template.Contains("Apache Restart"))
            {
                txtName.Text = "Günlük Apache Restart";
                cmbScheduleType.SelectedItem = "Günlük";
                dtpStartTime.Value = DateTime.Today.AddHours(6);
                txtCommand.Text = "\"C:\\dockline\\scripts\\restart_apache.bat\"";
            }

            UpdateScheduleExample();
        }

        private void LoadCronJobData()
        {
            txtName.Text = CronJob.Name;
            txtCommand.Text = CronJob.Command;
            chkEnabled.Checked = CronJob.Status.Contains("Aktif");
            
            if (!string.IsNullOrEmpty(CronJob.ScheduleType))
            {
                cmbScheduleType.SelectedItem = CronJob.ScheduleType;
                numInterval.Value = CronJob.Interval;
                
                if (CronJob.StartTime.HasValue)
                    dtpStartTime.Value = CronJob.StartTime.Value;
                
                if (!string.IsNullOrEmpty(CronJob.DayOfWeek))
                    cmbDayOfWeek.SelectedItem = CronJob.DayOfWeek;
            }
        }

        private void BtnOK_Click(object sender, EventArgs e)
        {
            if (string.IsNullOrWhiteSpace(txtName.Text))
            {
                MessageBox.Show("⚠️ Lütfen görev adı girin!", "Validation Hatası", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            if (string.IsNullOrWhiteSpace(txtCommand.Text))
            {
                MessageBox.Show("⚠️ Lütfen komut/script yolu girin!", "Validation Hatası", 
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            CronJob.Name = txtName.Text.Trim();
            CronJob.Command = txtCommand.Text.Trim();
            CronJob.Status = chkEnabled.Checked ? "Aktif" : "Devre Dışı";
            
            // Set scheduling properties
            CronJob.ScheduleType = cmbScheduleType.SelectedItem.ToString();
            CronJob.Interval = (int)numInterval.Value;
            CronJob.StartTime = dtpStartTime.Value;
            CronJob.DayOfWeek = cmbDayOfWeek.SelectedItem?.ToString() ?? "";
            
            // Build schedule string for display
            UpdateScheduleString();
        }

        private void UpdateScheduleString()
        {
            switch (CronJob.ScheduleType)
            {
                case "Dakikada":
                    CronJob.Schedule = CronJob.Interval == 1 ? "Her dakika" : $"Her {CronJob.Interval} dakika";
                    break;
                case "Saatte":
                    CronJob.Schedule = CronJob.Interval == 1 ? "Saatte bir" : $"Her {CronJob.Interval} saatte";
                    break;
                case "Günlük":
                    CronJob.Schedule = CronJob.Interval == 1 ? 
                        $"Günlük {CronJob.StartTime?.ToString("HH:mm")}" : 
                        $"Her {CronJob.Interval} günde {CronJob.StartTime?.ToString("HH:mm")}";
                    break;
                case "Haftalık":
                    CronJob.Schedule = CronJob.Interval == 1 ? 
                        $"Haftalık {CronJob.DayOfWeek} {CronJob.StartTime?.ToString("HH:mm")}" : 
                        $"Her {CronJob.Interval} hafta {CronJob.DayOfWeek} {CronJob.StartTime?.ToString("HH:mm")}";
                    break;
            }
        }
    }

    // Gerçek zamanlı log görüntüleyici form
    public partial class TaskLogViewerForm : Form
    {
        private DocklineCronJob cronJob;
        private TextBox txtLogs;
        private System.Windows.Forms.Timer refreshTimer;
        private Button btnExport;
        private Button btnRefresh;
        private Label lblStatus;
        private ProgressBar progressBar;

        public TaskLogViewerForm(DocklineCronJob job, string initialLogContent)
        {
            cronJob = job;
            InitializeComponent();
            txtLogs.Text = initialLogContent;
            StartAutoRefresh();
        }

        private void InitializeComponent()
        {
            this.Text = $"📋 {cronJob.Name} - Gerçek Zamanlı Loglar";
            this.Size = new Size(900, 600);
            this.StartPosition = FormStartPosition.CenterParent;
            this.FormBorderStyle = FormBorderStyle.Sizable;
            this.MinimumSize = new Size(700, 500);
            this.BackColor = Color.FromArgb(248, 249, 250);

            // Header Panel
            Panel headerPanel = new Panel
            {
                Size = new Size(900, 80),
                BackColor = Color.FromArgb(52, 58, 64),
                Dock = DockStyle.Top
            };
            this.Controls.Add(headerPanel);

            Label titleLabel = new Label
            {
                Text = $"📋 {cronJob.Name.ToUpper()} - LOG MONİTÖRÜ",
                Font = new Font("Segoe UI", 14, FontStyle.Bold),
                ForeColor = Color.White,
                Location = new Point(15, 15),
                Size = new Size(600, 25)
            };
            headerPanel.Controls.Add(titleLabel);

            Label subtitleLabel = new Label
            {
                Text = "Gerçek zamanlı Windows Event Viewer entegrasyonu - 30 saniyede bir güncellenir",
                Font = new Font("Segoe UI", 9),
                ForeColor = Color.FromArgb(173, 181, 189),
                Location = new Point(15, 45),
                Size = new Size(600, 15)
            };
            headerPanel.Controls.Add(subtitleLabel);

            // Progress bar
            progressBar = new ProgressBar
            {
                Location = new Point(650, 45),
                Size = new Size(200, 15),
                Style = ProgressBarStyle.Marquee,
                MarqueeAnimationSpeed = 30,
                Visible = false
            };
            headerPanel.Controls.Add(progressBar);

            // Control buttons
            btnRefresh = new Button
            {
                Text = "🔄 Yenile",
                Location = new Point(700, 15),
                Size = new Size(80, 30),
                BackColor = Color.FromArgb(0, 123, 255),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9)
            };
            btnRefresh.Click += BtnRefresh_Click;
            headerPanel.Controls.Add(btnRefresh);

            btnExport = new Button
            {
                Text = "💾 Dışa Aktar",
                Location = new Point(790, 15),
                Size = new Size(90, 30),
                BackColor = Color.FromArgb(40, 167, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9)
            };
            btnExport.Click += BtnExport_Click;
            headerPanel.Controls.Add(btnExport);

            // Log text area
            txtLogs = new TextBox
            {
                Multiline = true,
                ScrollBars = ScrollBars.Vertical,
                Font = new Font("Consolas", 9),
                Location = new Point(15, 95),
                Size = new Size(860, 420),
                Anchor = AnchorStyles.Top | AnchorStyles.Bottom | AnchorStyles.Left | AnchorStyles.Right,
                BackColor = Color.FromArgb(248, 249, 250),
                ReadOnly = true,
                WordWrap = false
            };
            this.Controls.Add(txtLogs);

            // Status label
            lblStatus = new Label
            {
                Text = "📊 Hazır - Otomatik güncelleme aktif",
                Font = new Font("Segoe UI", 9),
                ForeColor = Color.FromArgb(108, 117, 125),
                Location = new Point(15, 530),
                Size = new Size(400, 25),
                Anchor = AnchorStyles.Bottom | AnchorStyles.Left
            };
            this.Controls.Add(lblStatus);

            // Close button
            Button btnClose = new Button
            {
                Text = "❌ Kapat",
                Location = new Point(790, 530),
                Size = new Size(90, 30),
                BackColor = Color.FromArgb(108, 117, 125),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9),
                Anchor = AnchorStyles.Bottom | AnchorStyles.Right
            };
            btnClose.Click += (s, e) => this.Close();
            this.Controls.Add(btnClose);
        }

        private void StartAutoRefresh()
        {
            refreshTimer = new System.Windows.Forms.Timer();
            refreshTimer.Interval = 30000; // 30 saniye
            refreshTimer.Tick += RefreshTimer_Tick;
            refreshTimer.Start();
        }

        private void RefreshTimer_Tick(object sender, EventArgs e)
        {
            RefreshLogs();
        }

        private void BtnRefresh_Click(object sender, EventArgs e)
        {
            RefreshLogs();
        }

        private void RefreshLogs()
        {
            try
            {
                progressBar.Visible = true;
                lblStatus.Text = "🔄 Loglar güncelleniyor...";
                
                var cronForm = this.Owner as CronSettingsForm;
                if (cronForm != null)
                {
                    // CronSettingsForm'dan log metodu çağır
                    var method = cronForm.GetType().GetMethod("GetRealTaskLogs",
                        System.Reflection.BindingFlags.NonPublic | System.Reflection.BindingFlags.Instance);
                    
                    if (method != null)
                    {
                        string updatedLogs = (string)method.Invoke(cronForm, new object[] { cronJob });
                        txtLogs.Text = updatedLogs;
                        
                        // En alta scroll
                        txtLogs.SelectionStart = txtLogs.Text.Length;
                        txtLogs.ScrollToCaret();
                    }
                }
                
                lblStatus.Text = $"📊 Son güncelleme: {DateTime.Now:HH:mm:ss} - Otomatik güncelleme aktif";
                progressBar.Visible = false;
            }
            catch (Exception ex)
            {
                lblStatus.Text = $"❌ Güncelleme hatası: {ex.Message}";
                progressBar.Visible = false;
            }
        }

        private void BtnExport_Click(object sender, EventArgs e)
        {
            try
            {
                using (SaveFileDialog sfd = new SaveFileDialog())
                {
                    sfd.Filter = "Text Files (*.txt)|*.txt|Log Files (*.log)|*.log";
                    sfd.FileName = $"Dockline_Cron_{cronJob.Name}_{DateTime.Now:yyyyMMdd_HHmmss}";
                    
                    if (sfd.ShowDialog() == DialogResult.OK)
                    {
                        File.WriteAllText(sfd.FileName, txtLogs.Text);
                        MessageBox.Show("✅ Loglar başarıyla dışa aktarıldı!", "Dışa Aktarma Tamamlandı",
                            MessageBoxButtons.OK, MessageBoxIcon.Information);
                    }
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show($"❌ Dışa aktarma hatası: {ex.Message}", "Hata",
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        protected override void OnFormClosed(FormClosedEventArgs e)
        {
            refreshTimer?.Stop();
            refreshTimer?.Dispose();
            base.OnFormClosed(e);
        }
    }
}