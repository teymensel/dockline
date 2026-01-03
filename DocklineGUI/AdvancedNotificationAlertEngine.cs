using System;
using System.Collections.Generic;
using System.Drawing;
using System.IO;
using System.Linq;
using System.Net;
using System.Net.Mail;
using System.Text.Json;
using System.Threading;
using System.Threading.Tasks;
using System.Windows.Forms;

namespace DocklineGUI
{
    // Alert severity levels
    public enum AlertSeverity
    {
        Info = 1,
        Warning = 2,
        Error = 3,
        Critical = 4,
        Emergency = 5
    }

    // Alert categories
    public enum AlertCategory
    {
        System,
        Service,
        Security,
        Performance,
        Network,
        Storage,
        Application,
        User
    }

    // Notification delivery methods
    public enum NotificationMethod
    {
        Desktop,
        Email,
        SMS,
        Webhook,
        Sound,
        Popup
    }

    // Alert status
    public enum AlertStatus
    {
        New,
        Acknowledged,
        InProgress,
        Resolved,
        Escalated,
        Suppressed
    }

    // Alert model
    public class Alert
    {
        public string Id { get; set; } = Guid.NewGuid().ToString();
        public string Title { get; set; } = "";
        public string Description { get; set; } = "";
        public AlertSeverity Severity { get; set; } = AlertSeverity.Info;
        public AlertCategory Category { get; set; } = AlertCategory.System;
        public AlertStatus Status { get; set; } = AlertStatus.New;
        public DateTime CreatedAt { get; set; } = DateTime.Now;
        public DateTime? AcknowledgedAt { get; set; }
        public DateTime? ResolvedAt { get; set; }
        public string Source { get; set; } = "";
        public Dictionary<string, object> Metadata { get; set; } = new Dictionary<string, object>();
        public List<AlertAction> Actions { get; set; } = new List<AlertAction>();
        public int EscalationLevel { get; set; } = 0;
        public string AssignedTo { get; set; } = "";
        public List<string> Tags { get; set; } = new List<string>();
    }

    // Alert action (like notifications sent, escalations, etc.)
    public class AlertAction
    {
        public string Id { get; set; } = Guid.NewGuid().ToString();
        public string AlertId { get; set; } = "";
        public DateTime Timestamp { get; set; } = DateTime.Now;
        public string ActionType { get; set; } = "";
        public string Description { get; set; } = "";
        public bool Success { get; set; } = false;
        public string ErrorMessage { get; set; } = "";
        public Dictionary<string, object> Details { get; set; } = new Dictionary<string, object>();
    }

    // Notification rule
    public class NotificationRule
    {
        public string Id { get; set; } = Guid.NewGuid().ToString();
        public string Name { get; set; } = "";
        public string Description { get; set; } = "";
        public bool IsEnabled { get; set; } = true;
        public AlertSeverity MinimumSeverity { get; set; } = AlertSeverity.Warning;
        public List<AlertCategory> Categories { get; set; } = new List<AlertCategory>();
        public List<string> SourceFilters { get; set; } = new List<string>();
        public List<string> TagFilters { get; set; } = new List<string>();
        public List<NotificationMethod> Methods { get; set; } = new List<NotificationMethod>();
        public List<string> Recipients { get; set; } = new List<string>();
        public TimeSpan? SuppressDuration { get; set; }
        public Dictionary<string, string> Templates { get; set; } = new Dictionary<string, string>();
        public EscalationSettings Escalation { get; set; } = new EscalationSettings();
    }

    // Escalation settings
    public class EscalationSettings
    {
        public bool IsEnabled { get; set; } = false;
        public TimeSpan EscalationDelay { get; set; } = TimeSpan.FromMinutes(30);
        public int MaxEscalationLevel { get; set; } = 3;
        public List<string> EscalationContacts { get; set; } = new List<string>();
        public Dictionary<int, List<string>> LevelContacts { get; set; } = new Dictionary<int, List<string>>();
    }

    // Notification channel configuration
    public class NotificationChannelConfig
    {
        public string Name { get; set; } = "";
        public NotificationMethod Method { get; set; }
        public bool IsEnabled { get; set; } = true;
        public Dictionary<string, string> Settings { get; set; } = new Dictionary<string, string>();
    }

    // Email settings
    public class EmailSettings
    {
        public string SmtpServer { get; set; } = "";
        public int SmtpPort { get; set; } = 587;
        public bool UseSsl { get; set; } = true;
        public string Username { get; set; } = "";
        public string Password { get; set; } = "";
        public string FromEmail { get; set; } = "";
        public string FromName { get; set; } = "Dockline Control Panel";
    }

    // SMS settings
    public class SmsSettings
    {
        public string Provider { get; set; } = "";
        public string ApiKey { get; set; } = "";
        public string ApiSecret { get; set; } = "";
        public string FromNumber { get; set; } = "";
    }

    // Advanced Notification & Alert Engine
    public class AdvancedNotificationAlertEngine
    {
        private static AdvancedNotificationAlertEngine _instance;
        public static AdvancedNotificationAlertEngine Instance => _instance ??= new AdvancedNotificationAlertEngine();

        private readonly List<Alert> alerts = new List<Alert>();
        private readonly List<NotificationRule> rules = new List<NotificationRule>();
        private readonly List<NotificationChannelConfig> channels = new List<NotificationChannelConfig>();
        private readonly Dictionary<string, DateTime> suppressionTracker = new Dictionary<string, DateTime>();
        private readonly System.Threading.Timer escalationTimer;
        private readonly string configDirectory;
        private readonly string alertsFilePath;
        private readonly string rulesFilePath;
        private readonly string channelsFilePath;

        // Settings
        public EmailSettings EmailConfig { get; set; } = new EmailSettings();
        public SmsSettings SmsConfig { get; set; } = new SmsSettings();

        // Events
        public event EventHandler<AlertEventArgs> AlertCreated;
        public event EventHandler<AlertEventArgs> AlertAcknowledged;
        public event EventHandler<AlertEventArgs> AlertResolved;
        public event EventHandler<AlertEventArgs> AlertEscalated;
        public event EventHandler<NotificationEventArgs> NotificationSent;

        private AdvancedNotificationAlertEngine()
        {
            configDirectory = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.ApplicationData), "Dockline", "Alerts");
            alertsFilePath = Path.Combine(configDirectory, "alerts.json");
            rulesFilePath = Path.Combine(configDirectory, "rules.json");
            channelsFilePath = Path.Combine(configDirectory, "channels.json");

            Directory.CreateDirectory(configDirectory);

            // Initialize escalation timer (runs every 5 minutes)
            escalationTimer = new System.Threading.Timer(ProcessEscalations, null, TimeSpan.Zero, TimeSpan.FromMinutes(5));

            LoadConfiguration();
            InitializeDefaultChannels();
            InitializeDefaultRules();
        }

        public async Task<string> CreateAlertAsync(string title, string description, AlertSeverity severity, AlertCategory category, string source = "", Dictionary<string, object> metadata = null)
        {
            var alert = new Alert
            {
                Title = title,
                Description = description,
                Severity = severity,
                Category = category,
                Source = source,
                Metadata = metadata ?? new Dictionary<string, object>()
            };

            alerts.Add(alert);
            await SaveAlertsAsync();

            AlertCreated?.Invoke(this, new AlertEventArgs(alert));
            await ProcessNotificationRulesAsync(alert);

            LogMessage($"Alert created: {alert.Title} (Severity: {alert.Severity})");
            return alert.Id;
        }

        public async Task<bool> AcknowledgeAlertAsync(string alertId, string acknowledgedBy = "")
        {
            var alert = alerts.FirstOrDefault(a => a.Id == alertId);
            if (alert == null || alert.Status != AlertStatus.New)
                return false;

            alert.Status = AlertStatus.Acknowledged;
            alert.AcknowledgedAt = DateTime.Now;
            alert.AssignedTo = acknowledgedBy;

            var action = new AlertAction
            {
                AlertId = alertId,
                ActionType = "Acknowledged",
                Description = $"Alert acknowledged by {acknowledgedBy}",
                Success = true
            };
            alert.Actions.Add(action);

            await SaveAlertsAsync();
            AlertAcknowledged?.Invoke(this, new AlertEventArgs(alert));

            LogMessage($"Alert acknowledged: {alert.Title} by {acknowledgedBy}");
            return true;
        }

        public async Task<bool> ResolveAlertAsync(string alertId, string resolvedBy = "", string resolution = "")
        {
            var alert = alerts.FirstOrDefault(a => a.Id == alertId);
            if (alert == null || alert.Status == AlertStatus.Resolved)
                return false;

            alert.Status = AlertStatus.Resolved;
            alert.ResolvedAt = DateTime.Now;
            alert.AssignedTo = resolvedBy;

            var action = new AlertAction
            {
                AlertId = alertId,
                ActionType = "Resolved",
                Description = $"Alert resolved by {resolvedBy}: {resolution}",
                Success = true,
                Details = new Dictionary<string, object> { ["resolution"] = resolution }
            };
            alert.Actions.Add(action);

            await SaveAlertsAsync();
            AlertResolved?.Invoke(this, new AlertEventArgs(alert));

            LogMessage($"Alert resolved: {alert.Title} by {resolvedBy}");
            return true;
        }

        private async Task ProcessNotificationRulesAsync(Alert alert)
        {
            var applicableRules = rules.Where(r => r.IsEnabled && ShouldRuleApply(r, alert)).ToList();

            foreach (var rule in applicableRules)
            {
                // Check suppression
                string suppressionKey = $"{rule.Id}:{alert.Source}:{alert.Category}";
                if (rule.SuppressDuration.HasValue && suppressionTracker.ContainsKey(suppressionKey))
                {
                    var suppressUntil = suppressionTracker[suppressionKey].Add(rule.SuppressDuration.Value);
                    if (DateTime.Now < suppressUntil)
                    {
                        LogMessage($"Notification suppressed for rule: {rule.Name}");
                        continue;
                    }
                }

                await ProcessNotificationMethodsAsync(alert, rule);

                // Update suppression tracker
                if (rule.SuppressDuration.HasValue)
                {
                    suppressionTracker[suppressionKey] = DateTime.Now;
                }
            }
        }

        private bool ShouldRuleApply(NotificationRule rule, Alert alert)
        {
            if (alert.Severity < rule.MinimumSeverity)
                return false;

            if (rule.Categories.Any() && !rule.Categories.Contains(alert.Category))
                return false;

            if (rule.SourceFilters.Any() && !rule.SourceFilters.Any(filter => alert.Source.Contains(filter, StringComparison.OrdinalIgnoreCase)))
                return false;

            if (rule.TagFilters.Any() && !rule.TagFilters.Any(filter => alert.Tags.Contains(filter)))
                return false;

            return true;
        }

        private async Task ProcessNotificationMethodsAsync(Alert alert, NotificationRule rule)
        {
            foreach (var method in rule.Methods)
            {
                try
                {
                    bool success = false;
                    string errorMessage = "";

                    switch (method)
                    {
                        case NotificationMethod.Desktop:
                            success = await SendDesktopNotificationAsync(alert, rule);
                            break;
                        case NotificationMethod.Email:
                            success = await SendEmailNotificationAsync(alert, rule);
                            break;
                        case NotificationMethod.SMS:
                            success = await SendSmsNotificationAsync(alert, rule);
                            break;
                        case NotificationMethod.Webhook:
                            success = await SendWebhookNotificationAsync(alert, rule);
                            break;
                        case NotificationMethod.Sound:
                            success = await PlayNotificationSoundAsync(alert);
                            break;
                        case NotificationMethod.Popup:
                            success = await ShowPopupNotificationAsync(alert, rule);
                            break;
                    }

                    var action = new AlertAction
                    {
                        AlertId = alert.Id,
                        ActionType = $"Notification_{method}",
                        Description = $"Notification sent via {method} for rule: {rule.Name}",
                        Success = success,
                        ErrorMessage = errorMessage
                    };
                    alert.Actions.Add(action);

                    NotificationSent?.Invoke(this, new NotificationEventArgs(alert, method, success, errorMessage));
                }
                catch (Exception ex)
                {
                    LogMessage($"Notification method {method} failed: {ex.Message}");
                }
            }
        }

        private async Task<bool> SendDesktopNotificationAsync(Alert alert, NotificationRule rule)
        {
            try
            {
                var icon = GetSeverityIcon(alert.Severity);
                var title = FormatTemplate(rule.Templates.GetValueOrDefault("desktop_title", "{Title}"), alert);
                var message = FormatTemplate(rule.Templates.GetValueOrDefault("desktop_message", "{Description}"), alert);

                // Use Windows 10/11 Toast Notifications if available, otherwise fallback to balloon tip
                if (Environment.OSVersion.Version.Major >= 10)
                {
                    await ShowToastNotificationAsync(title, message, icon);
                }
                else
                {
                    ShowBalloonTip(title, message, icon);
                }

                return true;
            }
            catch (Exception ex)
            {
                LogMessage($"Desktop notification failed: {ex.Message}");
                return false;
            }
        }

        private async Task<bool> SendEmailNotificationAsync(Alert alert, NotificationRule rule)
        {
            try
            {
                if (string.IsNullOrEmpty(EmailConfig.SmtpServer) || !rule.Recipients.Any())
                    return false;

                using (var client = new SmtpClient(EmailConfig.SmtpServer, EmailConfig.SmtpPort))
                {
                    client.EnableSsl = EmailConfig.UseSsl;
                    client.Credentials = new NetworkCredential(EmailConfig.Username, EmailConfig.Password);

                    var subject = FormatTemplate(rule.Templates.GetValueOrDefault("email_subject", "[{Severity}] {Title}"), alert);
                    var body = FormatTemplate(rule.Templates.GetValueOrDefault("email_body", GetDefaultEmailTemplate()), alert);

                    foreach (var recipient in rule.Recipients)
                    {
                        var message = new MailMessage(EmailConfig.FromEmail, recipient, subject, body)
                        {
                            IsBodyHtml = true
                        };

                        await client.SendMailAsync(message);
                    }
                }

                return true;
            }
            catch (Exception ex)
            {
                LogMessage($"Email notification failed: {ex.Message}");
                return false;
            }
        }

        private async Task<bool> SendSmsNotificationAsync(Alert alert, NotificationRule rule)
        {
            try
            {
                // SMS implementation would depend on the provider (Twilio, etc.)
                // This is a placeholder for SMS functionality
                var message = FormatTemplate(rule.Templates.GetValueOrDefault("sms_message", "{Title}: {Description}"), alert);
                
                // Log SMS attempt (actual implementation would send via SMS provider API)
                LogMessage($"SMS notification would be sent: {message}");
                
                return true;
            }
            catch (Exception ex)
            {
                LogMessage($"SMS notification failed: {ex.Message}");
                return false;
            }
        }

        private async Task<bool> SendWebhookNotificationAsync(Alert alert, NotificationRule rule)
        {
            try
            {
                var webhookUrl = rule.Templates.GetValueOrDefault("webhook_url", "");
                if (string.IsNullOrEmpty(webhookUrl))
                    return false;

                var payload = new
                {
                    alert = new
                    {
                        id = alert.Id,
                        title = alert.Title,
                        description = alert.Description,
                        severity = alert.Severity.ToString(),
                        category = alert.Category.ToString(),
                        status = alert.Status.ToString(),
                        createdAt = alert.CreatedAt,
                        source = alert.Source,
                        metadata = alert.Metadata,
                        tags = alert.Tags
                    },
                    rule = new
                    {
                        id = rule.Id,
                        name = rule.Name
                    },
                    timestamp = DateTime.UtcNow
                };

                using (var client = new WebClient())
                {
                    client.Headers[HttpRequestHeader.ContentType] = "application/json";
                    string json = JsonSerializer.Serialize(payload);
                    await client.UploadStringTaskAsync(webhookUrl, "POST", json);
                }

                return true;
            }
            catch (Exception ex)
            {
                LogMessage($"Webhook notification failed: {ex.Message}");
                return false;
            }
        }

        private async Task<bool> PlayNotificationSoundAsync(Alert alert)
        {
            try
            {
                // Play different sounds based on severity
                switch (alert.Severity)
                {
                    case AlertSeverity.Info:
                        System.Media.SystemSounds.Beep.Play();
                        break;
                    case AlertSeverity.Warning:
                        System.Media.SystemSounds.Exclamation.Play();
                        break;
                    case AlertSeverity.Error:
                    case AlertSeverity.Critical:
                    case AlertSeverity.Emergency:
                        System.Media.SystemSounds.Hand.Play();
                        break;
                }

                return true;
            }
            catch (Exception ex)
            {
                LogMessage($"Sound notification failed: {ex.Message}");
                return false;
            }
        }

        private async Task<bool> ShowPopupNotificationAsync(Alert alert, NotificationRule rule)
        {
            try
            {
                var title = FormatTemplate(rule.Templates.GetValueOrDefault("popup_title", "{Title}"), alert);
                var message = FormatTemplate(rule.Templates.GetValueOrDefault("popup_message", "{Description}"), alert);
                var icon = GetSeverityMessageBoxIcon(alert.Severity);

                // Show popup on UI thread
                if (Application.OpenForms.Count > 0)
                {
                    Application.OpenForms[0].Invoke(new Action(() =>
                    {
                        MessageBox.Show(message, title, MessageBoxButtons.OK, icon);
                    }));
                }

                return true;
            }
            catch (Exception ex)
            {
                LogMessage($"Popup notification failed: {ex.Message}");
                return false;
            }
        }

        private async Task ShowToastNotificationAsync(string title, string message, ToolTipIcon icon)
        {
            // Windows Toast Notification implementation would go here
            // For now, fall back to balloon tip
            ShowBalloonTip(title, message, icon);
        }

        private void ShowBalloonTip(string title, string message, ToolTipIcon icon)
        {
            try
            {
                // Find main form's NotifyIcon if available
                if (Application.OpenForms.Count > 0)
                {
                    var mainForm = Application.OpenForms[0];
                    var notifyIcon = mainForm.Controls.OfType<NotifyIcon>().FirstOrDefault();
                    
                    if (notifyIcon == null)
                    {
                        // Create temporary NotifyIcon for notification
                        notifyIcon = new NotifyIcon
                        {
                            Icon = SystemIcons.Information,
                            Visible = true,
                            Text = "Dockline Control Panel"
                        };

                        // Auto-dispose after showing
                        System.Threading.Timer disposeTimer = null;
                        disposeTimer = new System.Threading.Timer((state) =>
                        {
                            notifyIcon?.Dispose();
                            disposeTimer?.Dispose();
                        }, null, TimeSpan.FromSeconds(10), Timeout.InfiniteTimeSpan);
                    }

                    notifyIcon.ShowBalloonTip(5000, title, message, icon);
                }
            }
            catch (Exception ex)
            {
                LogMessage($"Balloon tip failed: {ex.Message}");
            }
        }

        private void ProcessEscalations(object state)
        {
            try
            {
                var escalatableAlerts = alerts.Where(a => 
                    a.Status == AlertStatus.New || a.Status == AlertStatus.Acknowledged).ToList();

                foreach (var alert in escalatableAlerts)
                {
                    var applicableRules = rules.Where(r => 
                        r.IsEnabled && 
                        r.Escalation.IsEnabled && 
                        ShouldRuleApply(r, alert)).ToList();

                    foreach (var rule in applicableRules)
                    {
                        if (ShouldEscalateAlert(alert, rule))
                        {
                            EscalateAlert(alert, rule);
                        }
                    }
                }
            }
            catch (Exception ex)
            {
                LogMessage($"Escalation processing error: {ex.Message}");
            }
        }

        private bool ShouldEscalateAlert(Alert alert, NotificationRule rule)
        {
            if (alert.EscalationLevel >= rule.Escalation.MaxEscalationLevel)
                return false;

            var timeSinceCreated = DateTime.Now - alert.CreatedAt;
            var requiredDelay = TimeSpan.FromTicks(rule.Escalation.EscalationDelay.Ticks * (alert.EscalationLevel + 1));

            return timeSinceCreated >= requiredDelay;
        }

        private async void EscalateAlert(Alert alert, NotificationRule rule)
        {
            try
            {
                alert.EscalationLevel++;
                alert.Status = AlertStatus.Escalated;

                var escalationContacts = rule.Escalation.LevelContacts.GetValueOrDefault(alert.EscalationLevel, rule.Escalation.EscalationContacts);

                var escalationRule = new NotificationRule
                {
                    Name = $"{rule.Name}_Escalation_Level_{alert.EscalationLevel}",
                    Methods = rule.Methods,
                    Recipients = escalationContacts,
                    Templates = rule.Templates
                };

                await ProcessNotificationMethodsAsync(alert, escalationRule);

                var action = new AlertAction
                {
                    AlertId = alert.Id,
                    ActionType = "Escalated",
                    Description = $"Alert escalated to level {alert.EscalationLevel}",
                    Success = true
                };
                alert.Actions.Add(action);

                await SaveAlertsAsync();
                AlertEscalated?.Invoke(this, new AlertEventArgs(alert));

                LogMessage($"Alert escalated: {alert.Title} to level {alert.EscalationLevel}");
            }
            catch (Exception ex)
            {
                LogMessage($"Alert escalation failed: {ex.Message}");
            }
        }

        // Utility methods
        private string FormatTemplate(string template, Alert alert)
        {
            if (string.IsNullOrEmpty(template))
                return "";

            var formatted = template
                .Replace("{Id}", alert.Id)
                .Replace("{Title}", alert.Title)
                .Replace("{Description}", alert.Description)
                .Replace("{Severity}", alert.Severity.ToString())
                .Replace("{Category}", alert.Category.ToString())
                .Replace("{Status}", alert.Status.ToString())
                .Replace("{Source}", alert.Source)
                .Replace("{CreatedAt}", alert.CreatedAt.ToString("yyyy-MM-dd HH:mm:ss"))
                .Replace("{EscalationLevel}", alert.EscalationLevel.ToString())
                .Replace("{AssignedTo}", alert.AssignedTo);

            // Replace metadata placeholders
            foreach (var meta in alert.Metadata)
            {
                formatted = formatted.Replace($"{{Meta.{meta.Key}}}", meta.Value?.ToString() ?? "");
            }

            return formatted;
        }

        private ToolTipIcon GetSeverityIcon(AlertSeverity severity)
        {
            return severity switch
            {
                AlertSeverity.Info => ToolTipIcon.Info,
                AlertSeverity.Warning => ToolTipIcon.Warning,
                AlertSeverity.Error => ToolTipIcon.Error,
                AlertSeverity.Critical => ToolTipIcon.Error,
                AlertSeverity.Emergency => ToolTipIcon.Error,
                _ => ToolTipIcon.None
            };
        }

        private MessageBoxIcon GetSeverityMessageBoxIcon(AlertSeverity severity)
        {
            return severity switch
            {
                AlertSeverity.Info => MessageBoxIcon.Information,
                AlertSeverity.Warning => MessageBoxIcon.Warning,
                AlertSeverity.Error => MessageBoxIcon.Error,
                AlertSeverity.Critical => MessageBoxIcon.Error,
                AlertSeverity.Emergency => MessageBoxIcon.Error,
                _ => MessageBoxIcon.None
            };
        }

        private string GetDefaultEmailTemplate()
        {
            return @"
<html>
<body>
<h2 style='color: {SeverityColor};'>{Title}</h2>
<p><strong>Severity:</strong> {Severity}</p>
<p><strong>Category:</strong> {Category}</p>
<p><strong>Source:</strong> {Source}</p>
<p><strong>Created:</strong> {CreatedAt}</p>
<hr>
<p>{Description}</p>
<hr>
<p><em>This alert was generated by Dockline Control Panel</em></p>
</body>
</html>";
        }

        // Data persistence
        private async Task SaveAlertsAsync()
        {
            try
            {
                var json = JsonSerializer.Serialize(alerts, new JsonSerializerOptions { WriteIndented = true });
                await File.WriteAllTextAsync(alertsFilePath, json);
            }
            catch (Exception ex)
            {
                LogMessage($"Failed to save alerts: {ex.Message}");
            }
        }

        private void LoadConfiguration()
        {
            try
            {
                // Load alerts
                if (File.Exists(alertsFilePath))
                {
                    var alertsJson = File.ReadAllText(alertsFilePath);
                    var loadedAlerts = JsonSerializer.Deserialize<List<Alert>>(alertsJson);
                    if (loadedAlerts != null)
                    {
                        alerts.Clear();
                        alerts.AddRange(loadedAlerts);
                    }
                }

                // Load rules
                if (File.Exists(rulesFilePath))
                {
                    var rulesJson = File.ReadAllText(rulesFilePath);
                    var loadedRules = JsonSerializer.Deserialize<List<NotificationRule>>(rulesJson);
                    if (loadedRules != null)
                    {
                        rules.Clear();
                        rules.AddRange(loadedRules);
                    }
                }

                // Load channels
                if (File.Exists(channelsFilePath))
                {
                    var channelsJson = File.ReadAllText(channelsFilePath);
                    var loadedChannels = JsonSerializer.Deserialize<List<NotificationChannelConfig>>(channelsJson);
                    if (loadedChannels != null)
                    {
                        channels.Clear();
                        channels.AddRange(loadedChannels);
                    }
                }
            }
            catch (Exception ex)
            {
                LogMessage($"Configuration load error: {ex.Message}");
            }
        }

        private void InitializeDefaultChannels()
        {
            if (!channels.Any())
            {
                channels.AddRange(new[]
                {
                    new NotificationChannelConfig { Name = "Desktop Notifications", Method = NotificationMethod.Desktop, IsEnabled = true },
                    new NotificationChannelConfig { Name = "Email Notifications", Method = NotificationMethod.Email, IsEnabled = false },
                    new NotificationChannelConfig { Name = "SMS Alerts", Method = NotificationMethod.SMS, IsEnabled = false },
                    new NotificationChannelConfig { Name = "Sound Alerts", Method = NotificationMethod.Sound, IsEnabled = true },
                    new NotificationChannelConfig { Name = "Popup Alerts", Method = NotificationMethod.Popup, IsEnabled = true }
                });
            }
        }

        private void InitializeDefaultRules()
        {
            if (!rules.Any())
            {
                rules.AddRange(new[]
                {
                    new NotificationRule
                    {
                        Name = "Critical System Alerts",
                        Description = "All critical and emergency system alerts",
                        MinimumSeverity = AlertSeverity.Critical,
                        Categories = new List<AlertCategory> { AlertCategory.System },
                        Methods = new List<NotificationMethod> { NotificationMethod.Desktop, NotificationMethod.Sound, NotificationMethod.Popup },
                        Escalation = new EscalationSettings { IsEnabled = true, EscalationDelay = TimeSpan.FromMinutes(15) }
                    },
                    new NotificationRule
                    {
                        Name = "Service Failures",
                        Description = "Service failure notifications",
                        MinimumSeverity = AlertSeverity.Error,
                        Categories = new List<AlertCategory> { AlertCategory.Service },
                        Methods = new List<NotificationMethod> { NotificationMethod.Desktop, NotificationMethod.Sound }
                    },
                    new NotificationRule
                    {
                        Name = "Security Alerts",
                        Description = "All security-related alerts",
                        MinimumSeverity = AlertSeverity.Warning,
                        Categories = new List<AlertCategory> { AlertCategory.Security },
                        Methods = new List<NotificationMethod> { NotificationMethod.Desktop, NotificationMethod.Popup },
                        Escalation = new EscalationSettings { IsEnabled = true, EscalationDelay = TimeSpan.FromMinutes(30) }
                    }
                });
            }
        }

        // Public API methods
        public List<Alert> GetAlerts(AlertStatus? status = null, AlertSeverity? severity = null, AlertCategory? category = null)
        {
            var query = alerts.AsEnumerable();

            if (status.HasValue)
                query = query.Where(a => a.Status == status.Value);

            if (severity.HasValue)
                query = query.Where(a => a.Severity == severity.Value);

            if (category.HasValue)
                query = query.Where(a => a.Category == category.Value);

            return query.OrderByDescending(a => a.CreatedAt).ToList();
        }

        public List<NotificationRule> GetNotificationRules()
        {
            return rules.ToList();
        }

        public async Task SaveNotificationRulesAsync(List<NotificationRule> updatedRules)
        {
            try
            {
                rules.Clear();
                rules.AddRange(updatedRules);

                var json = JsonSerializer.Serialize(rules, new JsonSerializerOptions { WriteIndented = true });
                await File.WriteAllTextAsync(rulesFilePath, json);
            }
            catch (Exception ex)
            {
                LogMessage($"Failed to save notification rules: {ex.Message}");
            }
        }

        public List<NotificationChannelConfig> GetNotificationChannels()
        {
            return channels.ToList();
        }

        public async Task SaveNotificationChannelsAsync(List<NotificationChannelConfig> updatedChannels)
        {
            try
            {
                channels.Clear();
                channels.AddRange(updatedChannels);

                var json = JsonSerializer.Serialize(channels, new JsonSerializerOptions { WriteIndented = true });
                await File.WriteAllTextAsync(channelsFilePath, json);
            }
            catch (Exception ex)
            {
                LogMessage($"Failed to save notification channels: {ex.Message}");
            }
        }

        public void TestNotification(AlertSeverity severity = AlertSeverity.Info)
        {
            CreateAlertAsync(
                "Test Notification",
                "This is a test notification to verify the alert system is working correctly.",
                severity,
                AlertCategory.System,
                "Test Source"
            );
        }

        private void LogMessage(string message)
        {
            System.Diagnostics.Debug.WriteLine($"[NotificationEngine] {DateTime.Now:yyyy-MM-dd HH:mm:ss} {message}");
            // Integration with main application logging would go here
        }

        public void Dispose()
        {
            escalationTimer?.Dispose();
        }
    }

    // Event argument classes
    public class AlertEventArgs : EventArgs
    {
        public Alert Alert { get; }
        
        public AlertEventArgs(Alert alert)
        {
            Alert = alert;
        }
    }

    public class NotificationEventArgs : EventArgs
    {
        public Alert Alert { get; }
        public NotificationMethod Method { get; }
        public bool Success { get; }
        public string ErrorMessage { get; }
        
        public NotificationEventArgs(Alert alert, NotificationMethod method, bool success, string errorMessage = "")
        {
            Alert = alert;
            Method = method;
            Success = success;
            ErrorMessage = errorMessage;
        }
    }

    // Advanced Notification Management Form
    public partial class AdvancedNotificationManagementForm : Form
    {
        // Modern Professional Color Palette
        private readonly Color PrimaryColor = Color.FromArgb(13, 27, 42);
        private readonly Color SecondaryColor = Color.FromArgb(27, 40, 56);
        private readonly Color AccentColor = Color.FromArgb(0, 184, 169);
        private readonly Color SuccessColor = Color.FromArgb(46, 160, 67);
        private readonly Color WarningColor = Color.FromArgb(255, 159, 28);
        private readonly Color DangerColor = Color.FromArgb(239, 83, 80);
        private readonly Color BackgroundColor = Color.FromArgb(248, 249, 250);
        private readonly Color CardColor = Color.White;

        private TabControl mainTabControl;
        private ListView alertsListView;
        private ListView rulesListView;
        private Button testNotificationButton, acknowledgeButton, resolveButton, createRuleButton;

        public AdvancedNotificationManagementForm()
        {
            InitializeComponent();
            LoadData();
            
            // Subscribe to notification engine events
            AdvancedNotificationAlertEngine.Instance.AlertCreated += OnAlertCreated;
            AdvancedNotificationAlertEngine.Instance.NotificationSent += OnNotificationSent;
        }

        private void InitializeComponent()
        {
            // Form settings
            this.Text = "Advanced Notification & Alert Management";
            this.Size = new Size(1200, 800);
            this.StartPosition = FormStartPosition.CenterScreen;
            this.BackColor = BackgroundColor;
            this.Font = new Font("Segoe UI", 9F);
            this.MinimumSize = new Size(1000, 600);

            // Header Panel
            var headerPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 80,
                BackColor = PrimaryColor,
                Padding = new Padding(20, 15, 20, 15)
            };
            this.Controls.Add(headerPanel);

            var titleLabel = new Label
            {
                Text = "🔔 ADVANCED NOTIFICATION & ALERT ENGINE",
                Font = new Font("Segoe UI", 18F, FontStyle.Bold),
                ForeColor = Color.White,
                AutoSize = true,
                Location = new Point(20, 10)
            };
            headerPanel.Controls.Add(titleLabel);

            var descriptionLabel = new Label
            {
                Text = "Real-time alert management with intelligent notifications, escalation rules, and multi-channel delivery",
                Font = new Font("Segoe UI", 10F),
                ForeColor = Color.FromArgb(200, 200, 200),
                AutoSize = true,
                Location = new Point(20, 40)
            };
            headerPanel.Controls.Add(descriptionLabel);

            // Main Tab Control
            mainTabControl = new TabControl
            {
                Dock = DockStyle.Fill,
                Font = new Font("Segoe UI", 10F),
                Location = new Point(15, 8)
            };
            this.Controls.Add(mainTabControl);

            CreateAlertsTab();
            CreateRulesTab();
            CreateChannelsTab();
            CreateDashboardTab();
        }

        private void CreateAlertsTab()
        {
            var tabPage = new TabPage("🚨 Active Alerts");
            tabPage.BackColor = BackgroundColor;
            mainTabControl.TabPages.Add(tabPage);

            // Control buttons panel
            var buttonPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 50,
                BackColor = CardColor,
                Padding = new Padding(10)
            };
            tabPage.Controls.Add(buttonPanel);

            testNotificationButton = CreateStyledButton("Test Alert", AccentColor, 10, 10, 100);
            testNotificationButton.Click += TestNotificationButton_Click;
            buttonPanel.Controls.Add(testNotificationButton);

            acknowledgeButton = CreateStyledButton("Acknowledge", SuccessColor, 120, 10, 100);
            acknowledgeButton.Click += AcknowledgeButton_Click;
            acknowledgeButton.Enabled = false;
            buttonPanel.Controls.Add(acknowledgeButton);

            resolveButton = CreateStyledButton("Resolve", WarningColor, 230, 10, 100);
            resolveButton.Click += ResolveButton_Click;
            resolveButton.Enabled = false;
            buttonPanel.Controls.Add(resolveButton);

            // Alerts ListView
            alertsListView = new ListView
            {
                Dock = DockStyle.Fill,
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                Font = new Font("Segoe UI", 9F),
                BackColor = CardColor
            };
            alertsListView.Columns.Add("Severity", 80);
            alertsListView.Columns.Add("Title", 200);
            alertsListView.Columns.Add("Category", 100);
            alertsListView.Columns.Add("Status", 100);
            alertsListView.Columns.Add("Source", 120);
            alertsListView.Columns.Add("Created", 130);
            alertsListView.Columns.Add("Escalation", 80);
            alertsListView.Columns.Add("Description", 300);
            alertsListView.SelectedIndexChanged += AlertsListView_SelectedIndexChanged;
            tabPage.Controls.Add(alertsListView);
        }

        private void CreateRulesTab()
        {
            var tabPage = new TabPage("⚙️ Notification Rules");
            tabPage.BackColor = BackgroundColor;
            mainTabControl.TabPages.Add(tabPage);

            // Control buttons
            var buttonPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 50,
                BackColor = CardColor,
                Padding = new Padding(10)
            };
            tabPage.Controls.Add(buttonPanel);

            createRuleButton = CreateStyledButton("Create Rule", AccentColor, 10, 10, 100);
            createRuleButton.Click += CreateRuleButton_Click;
            buttonPanel.Controls.Add(createRuleButton);

            // Rules ListView
            rulesListView = new ListView
            {
                Dock = DockStyle.Fill,
                View = View.Details,
                FullRowSelect = true,
                GridLines = true,
                Font = new Font("Segoe UI", 9F),
                BackColor = CardColor
            };
            rulesListView.Columns.Add("Name", 200);
            rulesListView.Columns.Add("Enabled", 80);
            rulesListView.Columns.Add("Min Severity", 100);
            rulesListView.Columns.Add("Categories", 120);
            rulesListView.Columns.Add("Methods", 150);
            rulesListView.Columns.Add("Recipients", 100);
            rulesListView.Columns.Add("Escalation", 80);
            rulesListView.Columns.Add("Description", 300);
            tabPage.Controls.Add(rulesListView);
        }

        private void CreateChannelsTab()
        {
            var tabPage = new TabPage("📡 Channels");
            tabPage.BackColor = BackgroundColor;
            mainTabControl.TabPages.Add(tabPage);

            var infoLabel = new Label
            {
                Text = "Configure notification channels and delivery methods",
                Dock = DockStyle.Top,
                Height = 30,
                TextAlign = ContentAlignment.MiddleLeft,
                Font = new Font("Segoe UI", 10F),
                ForeColor = Color.FromArgb(108, 117, 125),
                Padding = new Padding(10, 5, 10, 5)
            };
            tabPage.Controls.Add(infoLabel);
        }

        private void CreateDashboardTab()
        {
            var tabPage = new TabPage("📊 Dashboard");
            tabPage.BackColor = BackgroundColor;
            mainTabControl.TabPages.Add(tabPage);

            var dashboardLabel = new Label
            {
                Text = "Alert statistics and notification performance metrics",
                Dock = DockStyle.Fill,
                TextAlign = ContentAlignment.MiddleCenter,
                Font = new Font("Segoe UI", 12F),
                ForeColor = Color.FromArgb(108, 117, 125)
            };
            tabPage.Controls.Add(dashboardLabel);
        }

        private Button CreateStyledButton(string text, Color backColor, int x, int y, int width = 100)
        {
            return new Button
            {
                Text = text,
                Location = new Point(x, y),
                Size = new Size(width, 30),
                BackColor = backColor,
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9F, FontStyle.Bold),
                Cursor = Cursors.Hand,
                FlatAppearance = { BorderSize = 0 }
            };
        }

        private void LoadData()
        {
            LoadAlerts();
            LoadRules();
        }

        private void LoadAlerts()
        {
            alertsListView.Items.Clear();
            var alerts = AdvancedNotificationAlertEngine.Instance.GetAlerts();

            foreach (var alert in alerts)
            {
                var item = new ListViewItem(alert.Severity.ToString());
                item.SubItems.Add(alert.Title);
                item.SubItems.Add(alert.Category.ToString());
                item.SubItems.Add(alert.Status.ToString());
                item.SubItems.Add(alert.Source);
                item.SubItems.Add(alert.CreatedAt.ToString("yyyy-MM-dd HH:mm"));
                item.SubItems.Add(alert.EscalationLevel.ToString());
                item.SubItems.Add(alert.Description);
                item.Tag = alert;

                // Color coding based on severity
                switch (alert.Severity)
                {
                    case AlertSeverity.Emergency:
                    case AlertSeverity.Critical:
                        item.ForeColor = DangerColor;
                        item.Font = new Font(item.Font, FontStyle.Bold);
                        break;
                    case AlertSeverity.Error:
                        item.ForeColor = DangerColor;
                        break;
                    case AlertSeverity.Warning:
                        item.ForeColor = WarningColor;
                        break;
                    case AlertSeverity.Info:
                        item.ForeColor = AccentColor;
                        break;
                }

                alertsListView.Items.Add(item);
            }
        }

        private void LoadRules()
        {
            rulesListView.Items.Clear();
            var rules = AdvancedNotificationAlertEngine.Instance.GetNotificationRules();

            foreach (var rule in rules)
            {
                var item = new ListViewItem(rule.Name);
                item.SubItems.Add(rule.IsEnabled ? "Yes" : "No");
                item.SubItems.Add(rule.MinimumSeverity.ToString());
                item.SubItems.Add(string.Join(", ", rule.Categories));
                item.SubItems.Add(string.Join(", ", rule.Methods));
                item.SubItems.Add(rule.Recipients.Count.ToString());
                item.SubItems.Add(rule.Escalation.IsEnabled ? "Yes" : "No");
                item.SubItems.Add(rule.Description);
                item.Tag = rule;

                if (!rule.IsEnabled)
                {
                    item.ForeColor = Color.Gray;
                }

                rulesListView.Items.Add(item);
            }
        }

        private void AlertsListView_SelectedIndexChanged(object sender, EventArgs e)
        {
            bool hasSelection = alertsListView.SelectedItems.Count > 0;
            acknowledgeButton.Enabled = hasSelection;
            resolveButton.Enabled = hasSelection;
        }

        private void TestNotificationButton_Click(object sender, EventArgs e)
        {
            var severities = new[] { AlertSeverity.Info, AlertSeverity.Warning, AlertSeverity.Error };
            var random = new Random();
            var testSeverity = severities[random.Next(severities.Length)];
            
            AdvancedNotificationAlertEngine.Instance.TestNotification(testSeverity);
            LoadAlerts();
        }

        private async void AcknowledgeButton_Click(object sender, EventArgs e)
        {
            if (alertsListView.SelectedItems.Count > 0)
            {
                var selectedAlert = alertsListView.SelectedItems[0].Tag as Alert;
                if (selectedAlert != null)
                {
                    bool success = await AdvancedNotificationAlertEngine.Instance.AcknowledgeAlertAsync(selectedAlert.Id, "User");
                    if (success)
                    {
                        LoadAlerts();
                    }
                }
            }
        }

        private async void ResolveButton_Click(object sender, EventArgs e)
        {
            if (alertsListView.SelectedItems.Count > 0)
            {
                var selectedAlert = alertsListView.SelectedItems[0].Tag as Alert;
                if (selectedAlert != null)
                {
                    bool success = await AdvancedNotificationAlertEngine.Instance.ResolveAlertAsync(selectedAlert.Id, "User", "Resolved via management interface");
                    if (success)
                    {
                        LoadAlerts();
                    }
                }
            }
        }

        private void CreateRuleButton_Click(object sender, EventArgs e)
        {
            MessageBox.Show("Rule creation dialog would be implemented here.", "Create Rule", 
                MessageBoxButtons.OK, MessageBoxIcon.Information);
        }

        private void OnAlertCreated(object sender, AlertEventArgs e)
        {
            if (this.InvokeRequired)
            {
                this.Invoke(new Action(() => LoadAlerts()));
            }
            else
            {
                LoadAlerts();
            }
        }

        private void OnNotificationSent(object sender, NotificationEventArgs e)
        {
            // Could update UI to show notification delivery status
        }

        protected override void Dispose(bool disposing)
        {
            if (disposing)
            {
                AdvancedNotificationAlertEngine.Instance.AlertCreated -= OnAlertCreated;
                AdvancedNotificationAlertEngine.Instance.NotificationSent -= OnNotificationSent;
            }
            base.Dispose(disposing);
        }
    }
}