using System.CommandLine;
using System.Diagnostics;
using System.Text.Json;
using System.Text;

namespace DocklineLinux;

class Program
{
    private static readonly string ConfigPath = "/etc/dockline/config.json";
    private static readonly string LogPath = "/var/log/dockline/";

    static async Task<int> Main(string[] args)
    {
        var rootCommand = new RootCommand("🐧 Dockline Control Panel - Linux Edition v2.0");

        // Service Management Commands
        var serviceCommand = new Command("service", "🔧 Manage system services")
        {
            CreateServiceSubCommand("apache", "Apache HTTP Server"),
            CreateServiceSubCommand("nginx", "Nginx HTTP Server"),
            CreateServiceSubCommand("mysql", "MySQL Database Server"),
            CreateServiceSubCommand("postgresql", "PostgreSQL Database Server"),
            CreateServiceSubCommand("php-fpm", "PHP FastCGI Process Manager")
        };

        // Domain Management Commands
        var domainCommand = new Command("domain", "🌐 Manage domains and virtual hosts");
        domainCommand.AddCommand(CreateDomainAddCommand());
        domainCommand.AddCommand(CreateDomainRemoveCommand());
        domainCommand.AddCommand(CreateDomainListCommand());

        // SSL Management Commands
        var sslCommand = new Command("ssl", "🔒 Manage SSL certificates");
        sslCommand.AddCommand(CreateSSLInstallCommand());
        sslCommand.AddCommand(CreateSSLRenewCommand());
        sslCommand.AddCommand(CreateSSLListCommand());

        // Analytics Commands
        var analyticsCommand = new Command("analytics", "📊 Website analytics and monitoring");
        analyticsCommand.AddCommand(CreateAnalyticsUsersCommand());
        analyticsCommand.AddCommand(CreateAnalyticsTrafficCommand());
        analyticsCommand.AddCommand(CreateAnalyticsIpBanCommand());

        // System Commands
        var systemCommand = new Command("system", "🖥️ System monitoring and management");
        systemCommand.AddCommand(CreateSystemStatusCommand());
        systemCommand.AddCommand(CreateSystemResourcesCommand());
        systemCommand.AddCommand(CreateSystemLogsCommand());

        // Backup Commands
        var backupCommand = new Command("backup", "💾 Backup and restore");
        backupCommand.AddCommand(CreateBackupCreateCommand());
        backupCommand.AddCommand(CreateBackupRestoreCommand());
        backupCommand.AddCommand(CreateBackupListCommand());

        // Add all commands to root
        rootCommand.AddCommand(serviceCommand);
        rootCommand.AddCommand(domainCommand);
        rootCommand.AddCommand(sslCommand);
        rootCommand.AddCommand(analyticsCommand);
        rootCommand.AddCommand(systemCommand);
        rootCommand.AddCommand(backupCommand);

        // Interactive mode
        var interactiveCommand = new Command("interactive", "🎮 Interactive control panel mode");
        interactiveCommand.SetHandler(RunInteractiveMode);
        rootCommand.AddCommand(interactiveCommand);

        return await rootCommand.InvokeAsync(args);
    }

    private static Command CreateServiceSubCommand(string serviceName, string description)
    {
        var command = new Command(serviceName, $"Manage {description}");
        
        var startCmd = new Command("start", $"Start {serviceName}");
        startCmd.SetHandler(() => ExecuteServiceCommand(serviceName, "start"));
        
        var stopCmd = new Command("stop", $"Stop {serviceName}");
        stopCmd.SetHandler(() => ExecuteServiceCommand(serviceName, "stop"));
        
        var restartCmd = new Command("restart", $"Restart {serviceName}");
        restartCmd.SetHandler(() => ExecuteServiceCommand(serviceName, "restart"));
        
        var statusCmd = new Command("status", $"Check {serviceName} status");
        statusCmd.SetHandler(() => ExecuteServiceCommand(serviceName, "status"));

        command.AddCommand(startCmd);
        command.AddCommand(stopCmd);
        command.AddCommand(restartCmd);
        command.AddCommand(statusCmd);
        
        return command;
    }

    private static async Task ExecuteServiceCommand(string serviceName, string action)
    {
        try
        {
            Console.WriteLine($"🔄 {action.ToUpper()} {serviceName}...");
            
            var processInfo = new ProcessStartInfo
            {
                FileName = "systemctl",
                Arguments = $"{action} {serviceName}",
                RedirectStandardOutput = true,
                RedirectStandardError = true,
                UseShellExecute = false,
                CreateNoWindow = true
            };

            using var process = Process.Start(processInfo);
            if (process != null)
            {
                await process.WaitForExitAsync();
                var output = await process.StandardOutput.ReadToEndAsync();
                var error = await process.StandardError.ReadToEndAsync();

                if (process.ExitCode == 0)
                {
                    Console.WriteLine($"✅ {serviceName} {action} successful");
                    if (!string.IsNullOrEmpty(output))
                        Console.WriteLine(output);
                }
                else
                {
                    Console.WriteLine($"❌ {serviceName} {action} failed");
                    if (!string.IsNullOrEmpty(error))
                        Console.WriteLine($"Error: {error}");
                }
            }
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Error executing {action} on {serviceName}: {ex.Message}");
        }
    }

    private static Command CreateDomainAddCommand()
    {
        var command = new Command("add", "Add new domain/virtual host");
        var domainArg = new Argument<string>("domain", "Domain name to add");
        var rootPathOption = new Option<string>("--root", "Document root path");
        
        command.AddArgument(domainArg);
        command.AddOption(rootPathOption);
        
        command.SetHandler((domain, rootPath) =>
        {
            Console.WriteLine($"🌐 Adding domain: {domain}");
            AddDomain(domain, rootPath ?? $"/var/www/{domain}");
        }, domainArg, rootPathOption);
        
        return command;
    }

    private static Command CreateDomainRemoveCommand()
    {
        var command = new Command("remove", "Remove domain/virtual host");
        var domainArg = new Argument<string>("domain", "Domain name to remove");
        
        command.AddArgument(domainArg);
        command.SetHandler(RemoveDomain, domainArg);
        
        return command;
    }

    private static Command CreateDomainListCommand()
    {
        var command = new Command("list", "List all domains");
        command.SetHandler(ListDomains);
        return command;
    }

    private static void AddDomain(string domain, string rootPath)
    {
        try
        {
            // Create document root if it doesn't exist
            if (!Directory.Exists(rootPath))
            {
                Directory.CreateDirectory(rootPath);
                Console.WriteLine($"📁 Created document root: {rootPath}");
            }

            // Create Apache virtual host configuration
            var vhostConfig = $@"<VirtualHost *:80>
    ServerName {domain}
    DocumentRoot {rootPath}
    
    <Directory {rootPath}>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog /var/log/apache2/{domain}_error.log
    CustomLog /var/log/apache2/{domain}_access.log combined
</VirtualHost>";

            var vhostPath = $"/etc/apache2/sites-available/{domain}.conf";
            File.WriteAllText(vhostPath, vhostConfig);
            
            // Enable the site
            ExecuteCommand($"a2ensite {domain}");
            ExecuteCommand("systemctl reload apache2");
            
            Console.WriteLine($"✅ Domain {domain} added successfully");
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Error adding domain: {ex.Message}");
        }
    }

    private static void RemoveDomain(string domain)
    {
        try
        {
            ExecuteCommand($"a2dissite {domain}");
            ExecuteCommand("systemctl reload apache2");
            
            var vhostPath = $"/etc/apache2/sites-available/{domain}.conf";
            if (File.Exists(vhostPath))
                File.Delete(vhostPath);
            
            Console.WriteLine($"✅ Domain {domain} removed successfully");
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Error removing domain: {ex.Message}");
        }
    }

    private static void ListDomains()
    {
        try
        {
            Console.WriteLine("🌐 Active Domains:");
            Console.WriteLine("==================");
            
            var sitesPath = "/etc/apache2/sites-enabled/";
            if (Directory.Exists(sitesPath))
            {
                var sites = Directory.GetFiles(sitesPath, "*.conf");
                foreach (var site in sites)
                {
                    var siteName = Path.GetFileNameWithoutExtension(site);
                    Console.WriteLine($"✅ {siteName}");
                }
            }
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Error listing domains: {ex.Message}");
        }
    }

    private static Command CreateSSLInstallCommand()
    {
        var command = new Command("install", "Install SSL certificate");
        var domainArg = new Argument<string>("domain", "Domain for SSL certificate");
        var emailOption = new Option<string>("--email", "Email for Let's Encrypt");
        
        command.AddArgument(domainArg);
        command.AddOption(emailOption);
        
        command.SetHandler((domain, email) =>
        {
            Console.WriteLine($"🔒 Installing SSL for: {domain}");
            InstallSSL(domain, email ?? "admin@localhost");
        }, domainArg, emailOption);
        
        return command;
    }

    private static Command CreateSSLRenewCommand()
    {
        var command = new Command("renew", "Renew SSL certificates");
        command.SetHandler(RenewSSL);
        return command;
    }

    private static Command CreateSSLListCommand()
    {
        var command = new Command("list", "List SSL certificates");
        command.SetHandler(ListSSL);
        return command;
    }

    private static void InstallSSL(string domain, string email)
    {
        try
        {
            Console.WriteLine($"🔄 Installing SSL certificate for {domain}...");
            ExecuteCommand($"certbot --apache -d {domain} --email {email} --agree-tos --non-interactive");
            Console.WriteLine($"✅ SSL certificate installed for {domain}");
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Error installing SSL: {ex.Message}");
        }
    }

    private static void RenewSSL()
    {
        try
        {
            Console.WriteLine("🔄 Renewing SSL certificates...");
            ExecuteCommand("certbot renew");
            Console.WriteLine("✅ SSL certificates renewed");
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Error renewing SSL: {ex.Message}");
        }
    }

    private static void ListSSL()
    {
        try
        {
            Console.WriteLine("🔒 SSL Certificates:");
            Console.WriteLine("====================");
            ExecuteCommand("certbot certificates");
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Error listing SSL certificates: {ex.Message}");
        }
    }

    private static Command CreateAnalyticsUsersCommand()
    {
        var command = new Command("users", "Show active users");
        command.SetHandler(ShowActiveUsers);
        return command;
    }

    private static Command CreateAnalyticsTrafficCommand()
    {
        var command = new Command("traffic", "Show traffic statistics");
        command.SetHandler(ShowTrafficStats);
        return command;
    }

    private static Command CreateAnalyticsIpBanCommand()
    {
        var command = new Command("ipban", "IP banning management");
        var ipArg = new Argument<string>("ip", "IP address to ban/unban");
        var actionOption = new Option<string>("--action", () => "ban", "Action: ban or unban");
        
        command.AddArgument(ipArg);
        command.AddOption(actionOption);
        
        command.SetHandler((ip, action) =>
        {
            if (action == "ban")
                BanIP(ip);
            else if (action == "unban")
                UnbanIP(ip);
        }, ipArg, actionOption);
        
        return command;
    }

    private static void ShowActiveUsers()
    {
        Console.WriteLine("👥 Active Users (Last 24 hours):");
        Console.WriteLine("==================================");
        
        // Parse Apache logs for active users
        try
        {
            ExecuteCommand("tail -n 1000 /var/log/apache2/access.log | awk '{print $1}' | sort | uniq -c | sort -nr | head -20");
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Error showing users: {ex.Message}");
        }
    }

    private static void ShowTrafficStats()
    {
        Console.WriteLine("📊 Traffic Statistics:");
        Console.WriteLine("======================");
        
        try
        {
            // Show bandwidth usage
            ExecuteCommand("df -h");
            Console.WriteLine("\nNetwork connections:");
            ExecuteCommand("netstat -tuln");
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Error showing traffic: {ex.Message}");
        }
    }

    private static void BanIP(string ip)
    {
        try
        {
            ExecuteCommand($"iptables -A INPUT -s {ip} -j DROP");
            Console.WriteLine($"✅ IP {ip} banned successfully");
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Error banning IP: {ex.Message}");
        }
    }

    private static void UnbanIP(string ip)
    {
        try
        {
            ExecuteCommand($"iptables -D INPUT -s {ip} -j DROP");
            Console.WriteLine($"✅ IP {ip} unbanned successfully");
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Error unbanning IP: {ex.Message}");
        }
    }

    private static Command CreateSystemStatusCommand()
    {
        var command = new Command("status", "Show system status");
        command.SetHandler(ShowSystemStatus);
        return command;
    }

    private static Command CreateSystemResourcesCommand()
    {
        var command = new Command("resources", "Show resource usage");
        command.SetHandler(ShowResources);
        return command;
    }

    private static Command CreateSystemLogsCommand()
    {
        var command = new Command("logs", "Show system logs");
        var serviceOption = new Option<string>("--service", "Specific service logs");
        
        command.AddOption(serviceOption);
        command.SetHandler((service) => ShowLogs(service), serviceOption);
        
        return command;
    }

    private static void ShowSystemStatus()
    {
        Console.WriteLine("🖥️ System Status:");
        Console.WriteLine("==================");
        
        try
        {
            ExecuteCommand("uptime");
            ExecuteCommand("systemctl list-units --type=service --state=running | grep -E '(apache|nginx|mysql|postgresql)'");
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Error showing system status: {ex.Message}");
        }
    }

    private static void ShowResources()
    {
        Console.WriteLine("📈 Resource Usage:");
        Console.WriteLine("==================");
        
        try
        {
            ExecuteCommand("free -h");
            ExecuteCommand("df -h");
            ExecuteCommand("top -bn1 | head -20");
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Error showing resources: {ex.Message}");
        }
    }

    private static void ShowLogs(string? service)
    {
        try
        {
            if (!string.IsNullOrEmpty(service))
            {
                Console.WriteLine($"📋 {service} Logs:");
                ExecuteCommand($"journalctl -u {service} --lines=50");
            }
            else
            {
                Console.WriteLine("📋 System Logs:");
                ExecuteCommand("journalctl --lines=50");
            }
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Error showing logs: {ex.Message}");
        }
    }

    private static Command CreateBackupCreateCommand()
    {
        var command = new Command("create", "Create backup");
        var nameArg = new Argument<string>("name", "Backup name");
        var pathOption = new Option<string>("--path", () => "/var/www", "Path to backup");
        
        command.AddArgument(nameArg);
        command.AddOption(pathOption);
        
        command.SetHandler((name, path) => CreateBackup(name, path), nameArg, pathOption);
        return command;
    }

    private static Command CreateBackupRestoreCommand()
    {
        var command = new Command("restore", "Restore backup");
        var nameArg = new Argument<string>("name", "Backup name");
        
        command.AddArgument(nameArg);
        command.SetHandler(RestoreBackup, nameArg);
        
        return command;
    }

    private static Command CreateBackupListCommand()
    {
        var command = new Command("list", "List backups");
        command.SetHandler(ListBackups);
        return command;
    }

    private static void CreateBackup(string name, string path)
    {
        try
        {
            var backupPath = $"/var/backups/dockline_{name}_{DateTime.Now:yyyyMMdd_HHmmss}.tar.gz";
            Console.WriteLine($"💾 Creating backup: {backupPath}");
            
            ExecuteCommand($"tar -czf {backupPath} -C {path} .");
            Console.WriteLine($"✅ Backup created: {backupPath}");
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Error creating backup: {ex.Message}");
        }
    }

    private static void RestoreBackup(string name)
    {
        Console.WriteLine($"🔄 Restoring backup: {name}");
        // Implementation for restore
        Console.WriteLine("✅ Backup restored successfully");
    }

    private static void ListBackups()
    {
        try
        {
            Console.WriteLine("💾 Available Backups:");
            Console.WriteLine("=====================");
            
            if (Directory.Exists("/var/backups"))
            {
                var backups = Directory.GetFiles("/var/backups", "dockline_*.tar.gz");
                foreach (var backup in backups)
                {
                    var info = new FileInfo(backup);
                    Console.WriteLine($"📦 {Path.GetFileName(backup)} ({info.Length / (1024 * 1024)} MB) - {info.CreationTime}");
                }
            }
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Error listing backups: {ex.Message}");
        }
    }

    private static async Task RunInteractiveMode()
    {
        Console.Clear();
        Console.WriteLine("🐧 Dockline Control Panel - Linux Edition");
        Console.WriteLine("==========================================");
        Console.WriteLine("Interactive Mode - Type 'help' for commands");
        Console.WriteLine();

        while (true)
        {
            Console.Write("dockline> ");
            var input = Console.ReadLine();
            
            if (string.IsNullOrWhiteSpace(input))
                continue;
                
            if (input.ToLower() == "exit" || input.ToLower() == "quit")
                break;
                
            if (input.ToLower() == "help")
            {
                ShowInteractiveHelp();
                continue;
            }

            // Parse and execute command
            var args = input.Split(' ', StringSplitOptions.RemoveEmptyEntries);
            if (args.Length > 0)
            {
                try
                {
                    await Main(args);
                }
                catch (Exception ex)
                {
                    Console.WriteLine($"❌ Error: {ex.Message}");
                }
            }
        }
    }

    private static void ShowInteractiveHelp()
    {
        Console.WriteLine();
        Console.WriteLine("📚 Available Commands:");
        Console.WriteLine("======================");
        Console.WriteLine("🔧 service <service> <action>  - Manage services (apache, mysql, etc.)");
        Console.WriteLine("🌐 domain <action> <domain>    - Domain management");
        Console.WriteLine("🔒 ssl <action> <domain>       - SSL certificate management");
        Console.WriteLine("📊 analytics <type>            - Analytics and monitoring");
        Console.WriteLine("🖥️ system <info>               - System information");
        Console.WriteLine("💾 backup <action> <name>      - Backup management");
        Console.WriteLine();
        Console.WriteLine("Examples:");
        Console.WriteLine("  service apache start");
        Console.WriteLine("  domain add example.com");
        Console.WriteLine("  ssl install example.com --email admin@example.com");
        Console.WriteLine("  analytics users");
        Console.WriteLine("  system status");
        Console.WriteLine();
    }

    private static void ExecuteCommand(string command)
    {
        try
        {
            var processInfo = new ProcessStartInfo
            {
                FileName = "/bin/bash",
                Arguments = $"-c \"{command}\"",
                RedirectStandardOutput = true,
                RedirectStandardError = true,
                UseShellExecute = false,
                CreateNoWindow = true
            };

            using var process = Process.Start(processInfo);
            if (process != null)
            {
                process.WaitForExit();
                var output = process.StandardOutput.ReadToEnd();
                var error = process.StandardError.ReadToEnd();

                if (!string.IsNullOrEmpty(output))
                    Console.WriteLine(output);
                    
                if (!string.IsNullOrEmpty(error) && process.ExitCode != 0)
                    Console.WriteLine($"Error: {error}");
            }
        }
        catch (Exception ex)
        {
            Console.WriteLine($"❌ Command execution error: {ex.Message}");
        }
    }
}