using System;
using System.Diagnostics;
using System.IO;
using System.Linq;
using System.Runtime.InteropServices;
using System.Security.Principal;
using System.Threading;
using System.Windows.Forms;

namespace DocklineGUI
{
    static class Program
    {
        private static Mutex mutex = null;
        
        // Windows API functions
        [DllImport("user32.dll")]
        private static extern bool ShowWindow(IntPtr hWnd, int nCmdShow);
        
        [DllImport("user32.dll")]
        private static extern bool SetForegroundWindow(IntPtr hWnd);
        
        [DllImport("user32.dll")]
        private static extern IntPtr FindWindow(string lpClassName, string lpWindowName);
        
        [STAThread]
        static void Main()
        {
            const string appName = "DocklineControlPanel_SingleInstance";
            bool createdNew;

            // Tek instance kontrolü için Mutex kullan
            mutex = new Mutex(true, appName, out createdNew);
            
            if (!createdNew)
            {
                // Uygulama zaten çalışıyor - Akıllı Instance Yönetimi
                HandleExistingInstance();
                return;
            }

            try
            {
                Application.EnableVisualStyles();
                Application.SetCompatibleTextRenderingDefault(false);
                Application.Run(new MainForm());
            }
            finally
            {
                // Uygulama kapatılırken mutex'i güvenli şekilde serbest bırak
                SafeReleaseMutex();
            }
        }
        
        private static void HandleExistingInstance()
        {
            try
            {
                // Mevcut uygulamanın admin yetkisi durumunu kontrol et
                bool currentIsAdmin = IsRunningAsAdmin();
                
                if (currentIsAdmin)
                {
                    // Yönetici olarak açıldıysa, otomatik olarak eski uygulamayı kapat ve devam et
                    if (CloseExistingInstance())
                    {
                        // Kısa bir süre bekle
                        Thread.Sleep(1500);
                        
                        // Mutex'i güvenli şekilde serbest bırak
                        SafeReleaseMutex();
                        
                        // Kısa süre daha bekle
                        Thread.Sleep(500);
                        
                        // Yönetici yetkisiyle yeniden başlat
                        RestartApplication(true);
                        return;
                    }
                }
                
                // Normal kullanıcı olarak açıldıysa, mevcut uygulamayı öne getir ve çık
                BringExistingInstanceToFront();
                
                // Kısa bilgi mesajı (opsiyonel)
                MessageBox.Show(
                    "🖥️ Dockline Control Panel zaten çalışıyor!\n\nMevcut uygulama öne getirildi.",
                    "Uygulama Zaten Çalışıyor",
                    MessageBoxButtons.OK,
                    MessageBoxIcon.Information
                );
            }
            catch (Exception ex)
            {
                MessageBox.Show($"❌ Instance yönetim hatası: {ex.Message}", "Sistem Hatası",
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
            finally
            {
                // HandleExistingInstance'da mutex release etme - sadece ana akışta yap
            }
        }
        
        
        private static bool IsRunningAsAdmin()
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
        
        
        private static bool CloseExistingInstance()
        {
            try
            {
                // Mevcut Dockline process'lerini bul ve kapat
                var processes = Process.GetProcessesByName("DocklineGUI")
                    .Where(p => p.Id != Process.GetCurrentProcess().Id)
                    .ToArray();

                foreach (var process in processes)
                {
                    try
                    {
                        // Önce nazikçe kapatmayı dene
                        process.CloseMainWindow();
                        
                        // 3 saniye bekle
                        if (!process.WaitForExit(3000))
                        {
                            // Zorla kapat
                            process.Kill();
                            process.WaitForExit(2000);
                        }
                    }
                    catch
                    {
                        // Eğer CloseMainWindow başarısız olursa direkt kill et
                        try
                        {
                            process.Kill();
                            process.WaitForExit(2000);
                        }
                        catch { }
                    }
                    finally
                    {
                        process.Dispose();
                    }
                }

                return true;
            }
            catch
            {
                return false;
            }
        }
        
        private static void BringExistingInstanceToFront()
        {
            try
            {
                // Window handle'ını bul ve öne getir
                IntPtr hWnd = FindWindow(null, "Dockline Control Panel");
                
                if (hWnd == IntPtr.Zero)
                {
                    // Alternatif başlık arayışları
                    hWnd = FindWindow(null, "⚙️ Dockline Control Panel v1.0.0");
                }
                
                if (hWnd != IntPtr.Zero)
                {
                    ShowWindow(hWnd, 9); // SW_RESTORE
                    SetForegroundWindow(hWnd);
                }
            }
            catch { }
        }
        
        private static void RestartApplication(bool asAdmin)
        {
            try
            {
                var startInfo = new ProcessStartInfo
                {
                    UseShellExecute = true,
                    WorkingDirectory = Environment.CurrentDirectory,
                    FileName = Application.ExecutablePath
                };

                if (asAdmin)
                {
                    startInfo.Verb = "runas";
                }

                Process.Start(startInfo);
            }
            catch (Exception ex)
            {
                MessageBox.Show($"❌ Uygulama yeniden başlatılamadı: {ex.Message}", "Başlatma Hatası",
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }
        
        private static void SafeReleaseMutex()
        {
            try
            {
                if (mutex != null)
                {
                    mutex.ReleaseMutex();
                    mutex.Dispose();
                    mutex = null;
                }
            }
            catch (Exception)
            {
                // Mutex release hatalarını sessizce geç
                // Bu normal bir durum olabilir
            }
        }
    }
}


