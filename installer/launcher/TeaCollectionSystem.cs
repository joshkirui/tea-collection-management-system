using System;
using System.Collections.Generic;
using System.Diagnostics;
using System.Globalization;
using System.IO;
using System.Linq;
using System.Net;
using System.Net.Sockets;
using System.Text;
using System.Threading;
using System.Windows.Forms;

internal static class Program
{
    private static readonly string Root = Path.GetFullPath(AppDomain.CurrentDomain.BaseDirectory);
    private static readonly string StateFile = Path.Combine(Root, @"storage\server.pid");
    private static Mutex _mutex;

    [STAThread]
    private static int Main(string[] args)
    {
        bool stop = Has(args, "--stop") || Path.GetFileNameWithoutExtension(Application.ExecutablePath)
            .StartsWith("Stop", StringComparison.OrdinalIgnoreCase);
        bool quiet = Has(args, "--quiet");
        bool noBrowser = Has(args, "--no-browser");

        try
        {
            if (stop)
            {
                StopServers(quiet);
                return 0;
            }

            bool created;
            _mutex = new Mutex(true, @"Local\TeaCollectionSystemLauncher", out created);
            if (!created)
            {
                // Another launch is already in progress: wait briefly, then reuse it.
                Thread.Sleep(4000);
                var state = ReadState();
                int existingPort;
                if (state.ContainsKey("http_port") && int.TryParse(state["http_port"], out existingPort)
                    && !noBrowser && WaitPort(existingPort, 1000))
                {
                    OpenBrowser(existingPort);
                }
                return 0;
            }

            return StartServers(quiet, noBrowser);
        }
        catch (Exception ex)
        {
            if (!quiet)
            {
                MessageBox.Show(
                    "The system could not be started.\r\n\r\n" + ex.Message +
                    "\r\n\r\nTechnical details are written to:\r\n" + Path.Combine(Root, @"storage\logs"),
                    "Tea Collection Management System",
                    MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
            return 1;
        }
        finally
        {
            GC.KeepAlive(_mutex);
        }
    }

    private static int StartServers(bool quiet, bool noBrowser)
    {
        var state = ReadState();
        int httpPort, mysqlPort, phpPid, mysqldPid;

        if (state.ContainsKey("http_port") && state.ContainsKey("mysql_port")
            && state.ContainsKey("php_pid") && state.ContainsKey("mysqld_pid")
            && int.TryParse(state["http_port"], out httpPort)
            && int.TryParse(state["mysql_port"], out mysqlPort)
            && int.TryParse(state["php_pid"], out phpPid)
            && int.TryParse(state["mysqld_pid"], out mysqldPid)
            && AliveNamed(phpPid, "php") && AliveNamed(mysqldPid, "mysqld")
            && WaitPort(httpPort, 1200) && WaitPort(mysqlPort, 1200))
        {
            if (!noBrowser)
            {
                OpenBrowser(httpPort);
            }
            return 0;
        }

        // Clean up anything left behind by an interrupted previous run.
        StopServers(true);

        EnsureDirectories();
        mysqlPort = FindFreePort(3307);
        httpPort = FindFreePort(8080);

        string phpIni = Path.Combine(Root, @"storage\php.ini");
        File.WriteAllText(phpIni, BuildPhpIni(), new UTF8Encoding(false));

        string mysqlLog = Path.Combine(Root, @"storage\logs\mysql-error.log");
        string mysqlExe = Path.Combine(Root, @"mariadb\bin\mysqld.exe");
        string phpExe = Path.Combine(Root, @"php\php.exe");
        if (!File.Exists(mysqlExe))
        {
            throw new FileNotFoundException("The bundled database engine is missing.", mysqlExe);
        }
        if (!File.Exists(phpExe))
        {
            throw new FileNotFoundException("The bundled PHP runtime is missing.", phpExe);
        }

        var mysqlInfo = new ProcessStartInfo(mysqlExe);
        mysqlInfo.UseShellExecute = false;
        mysqlInfo.CreateNoWindow = true;
        mysqlInfo.WindowStyle = ProcessWindowStyle.Hidden;
        mysqlInfo.WorkingDirectory = Path.Combine(Root, "mariadb");
        mysqlInfo.Arguments = Arguments(
            "--no-defaults",
            "--basedir=" + Path.Combine(Root, "mariadb"),
            "--datadir=" + Path.Combine(Root, "data"),
            "--port=" + mysqlPort.ToString(CultureInfo.InvariantCulture),
            "--bind-address=127.0.0.1",
            "--character-set-server=utf8mb4",
            "--collation-server=utf8mb4_unicode_ci",
            "--max-connections=60",
            "--innodb-buffer-pool-size=64M",
            "--log-error=" + mysqlLog,
            "--pid-file=" + Path.Combine(Root, @"storage\mysqld.pid"));

        Process mysqlProcess = Process.Start(mysqlInfo);
        if (!WaitPort(mysqlPort, 45000))
        {
            KillTree(mysqlProcess);
            throw new Exception("The database engine did not start within 45 seconds.\r\n\r\n" + ReadTail(mysqlLog, 12));
        }

        var phpInfo = new ProcessStartInfo(phpExe);
        phpInfo.UseShellExecute = false;
        phpInfo.CreateNoWindow = true;
        phpInfo.WindowStyle = ProcessWindowStyle.Hidden;
        phpInfo.WorkingDirectory = Path.Combine(Root, "app");
        phpInfo.EnvironmentVariables["DB_DRIVER"] = "mysql";
        phpInfo.EnvironmentVariables["DB_HOST"] = "127.0.0.1";
        phpInfo.EnvironmentVariables["DB_PORT"] = mysqlPort.ToString(CultureInfo.InvariantCulture);
        phpInfo.EnvironmentVariables["DB_NAME"] = "tea_collection_db";
        phpInfo.EnvironmentVariables["DB_USER"] = "root";
        phpInfo.EnvironmentVariables["DB_PASS"] = "";
        phpInfo.Arguments = Arguments(
            "-c", phpIni,
            "-S", "127.0.0.1:" + httpPort.ToString(CultureInfo.InvariantCulture),
            "-t", Path.Combine(Root, "app"),
            Path.Combine(Root, "router.php"));

        Process phpProcess = Process.Start(phpInfo);
        if (!WaitPort(httpPort, 25000))
        {
            KillTree(phpProcess);
            KillTree(mysqlProcess);
            throw new Exception(
                "The web server did not start within 25 seconds.\r\n\r\n" +
                ReadTail(Path.Combine(Root, @"storage\logs\php-error.log"), 12));
        }

        WriteState(mysqlPort, httpPort, mysqlProcess.Id, phpProcess.Id);

        if (!noBrowser)
        {
            OpenBrowser(httpPort);
        }
        return 0;
    }

    private static void StopServers(bool quiet)
    {
        var state = ReadState();
        int phpPid = 0, mysqldPid = 0, mysqlPort = 0;
        bool hasPhp = state.ContainsKey("php_pid") && int.TryParse(state["php_pid"], out phpPid);
        bool hasMysql = state.ContainsKey("mysqld_pid") && int.TryParse(state["mysqld_pid"], out mysqldPid);
        bool hasPort = state.ContainsKey("mysql_port") && int.TryParse(state["mysql_port"], out mysqlPort);

        if (hasPhp && AliveNamed(phpPid, "php"))
        {
            KillTree(phpPid);
        }

        // Ask MySQL for a clean shutdown first so InnoDB is not left dirty.
        if (hasMysql && AliveNamed(mysqldPid, "mysqld"))
        {
            string admin = Path.Combine(Root, @"mariadb\bin\mysqladmin.exe");
            if (hasPort && File.Exists(admin) && WaitPort(mysqlPort, 800))
            {
                try
                {
                    var info = new ProcessStartInfo(admin);
                    info.UseShellExecute = false;
                    info.CreateNoWindow = true;
                    info.WindowStyle = ProcessWindowStyle.Hidden;
                    info.Arguments = Arguments(
                        "--no-defaults",
                        "--protocol=TCP",
                        "--host=127.0.0.1",
                        "--port=" + mysqlPort.ToString(CultureInfo.InvariantCulture),
                        "--user=root",
                        "shutdown");
                    Process p = Process.Start(info);
                    if (p != null)
                    {
                        p.WaitForExit(15000);
                    }
                }
                catch
                {
                }
            }

            for (int i = 0; i < 30 && AliveNamed(mysqldPid, "mysqld"); i++)
            {
                Thread.Sleep(500);
            }
            if (AliveNamed(mysqldPid, "mysqld"))
            {
                KillTree(mysqldPid);
            }
        }

        DeleteIfExists(StateFile);
        DeleteIfExists(Path.Combine(Root, @"storage\mysqld.pid"));

        if (!quiet)
        {
            MessageBox.Show("Tea Collection Management System has been stopped.",
                "Tea Collection Management System", MessageBoxButtons.OK, MessageBoxIcon.Information);
        }
    }

    private static void EnsureDirectories()
    {
        string[] dirs =
        {
            Path.Combine(Root, "data"),
            Path.Combine(Root, @"storage\logs"),
            Path.Combine(Root, @"storage\sessions"),
            Path.Combine(Root, @"app\storage\logs"),
            Path.Combine(Root, @"app\storage\sessions"),
            Path.Combine(Root, @"app\assets\uploads")
        };
        foreach (string dir in dirs)
        {
            Directory.CreateDirectory(dir);
        }
    }

    private static string BuildPhpIni()
    {
        string root = Root.TrimEnd('\\', '/').Replace('\\', '/');
        return string.Join("\r\n", new[]
        {
            "[PHP]",
            "engine = On",
            "short_open_tag = Off",
            "output_buffering = 4096",
            "zlib.output_compression = Off",
            "implicit_flush = Off",
            "serialize_precision = -1",
            "max_execution_time = 120",
            "max_input_time = 60",
            "memory_limit = 256M",
            "error_reporting = E_ALL",
            "display_errors = Off",
            "display_startup_errors = Off",
            "log_errors = On",
            "error_log = \"" + root + "/storage/logs/php-error.log\"",
            "post_max_size = 10M",
            "upload_max_filesize = 8M",
            "max_file_uploads = 20",
            "default_socket_timeout = 60",
            "date.timezone = Africa/Nairobi",
            "extension_dir = \"" + root + "/php/ext\"",
            "extension=pdo_mysql",
            "extension=mbstring",
            "extension=openssl",
            "extension=fileinfo",
            "extension=curl",
            "",
            "[Session]",
            "session.save_handler = files",
            "session.gc_maxlifetime = 86400",
            "session.use_strict_mode = 0",
            "session.use_only_cookies = 1",
            "session.cookie_httponly = 1",
            ""
        });
    }

    private static Dictionary<string, string> ReadState()
    {
        var data = new Dictionary<string, string>(StringComparer.OrdinalIgnoreCase);
        try
        {
            if (!File.Exists(StateFile))
            {
                return data;
            }
            foreach (string raw in File.ReadAllLines(StateFile))
            {
                string line = raw.Trim();
                int split = line.IndexOf('=');
                if (split > 0)
                {
                    data[line.Substring(0, split).Trim()] = line.Substring(split + 1).Trim();
                }
            }
        }
        catch
        {
        }
        return data;
    }

    private static void WriteState(int mysqlPort, int httpPort, int mysqldPid, int phpPid)
    {
        string[] lines =
        {
            "mysql_port=" + mysqlPort.ToString(CultureInfo.InvariantCulture),
            "http_port=" + httpPort.ToString(CultureInfo.InvariantCulture),
            "mysqld_pid=" + mysqldPid.ToString(CultureInfo.InvariantCulture),
            "php_pid=" + phpPid.ToString(CultureInfo.InvariantCulture),
            "started=" + DateTime.Now.ToString("yyyy-MM-dd HH:mm:ss", CultureInfo.InvariantCulture),
            ""
        };
        File.WriteAllText(StateFile, string.Join("\r\n", lines), new UTF8Encoding(false));
    }

    private static bool AliveNamed(int pid, string expectedName)
    {
        try
        {
            Process p = Process.GetProcessById(pid);
            return !p.HasExited && p.ProcessName.IndexOf(expectedName, StringComparison.OrdinalIgnoreCase) >= 0;
        }
        catch
        {
            return false;
        }
    }

    private static int FindFreePort(int start)
    {
        for (int port = start; port < start + 100; port++)
        {
            TcpListener listener = null;
            try
            {
                listener = new TcpListener(IPAddress.Loopback, port);
                listener.Start();
                listener.Stop();
                return port;
            }
            catch
            {
                if (listener != null)
                {
                    try { listener.Stop(); } catch { }
                }
            }
        }
        throw new Exception("No free local network port was found.");
    }

    private static bool WaitPort(int port, int timeoutMs)
    {
        DateTime deadline = DateTime.UtcNow.AddMilliseconds(timeoutMs);
        while (DateTime.UtcNow < deadline)
        {
            TcpClient client = null;
            try
            {
                client = new TcpClient();
                IAsyncResult result = client.BeginConnect(IPAddress.Loopback, port, null, null);
                if (result.AsyncWaitHandle.WaitOne(400))
                {
                    client.EndConnect(result);
                    return true;
                }
            }
            catch
            {
            }
            finally
            {
                if (client != null)
                {
                    client.Close();
                }
            }
            Thread.Sleep(300);
        }
        return false;
    }

    private static void KillTree(Process process)
    {
        if (process == null)
        {
            return;
        }
        try
        {
            KillTree(process.Id);
        }
        catch
        {
        }
    }

    private static void KillTree(int pid)
    {
        try
        {
            var info = new ProcessStartInfo(Path.Combine(Environment.SystemDirectory, "taskkill.exe"));
            info.UseShellExecute = false;
            info.CreateNoWindow = true;
            info.WindowStyle = ProcessWindowStyle.Hidden;
            info.Arguments = "/PID " + pid.ToString(CultureInfo.InvariantCulture) + " /T /F";
            Process p = Process.Start(info);
            if (p != null)
            {
                p.WaitForExit(8000);
            }
        }
        catch
        {
        }
    }

    private static void OpenBrowser(int port)
    {
        string url = "http://127.0.0.1:" + port.ToString(CultureInfo.InvariantCulture) + "/login.php";
        try
        {
            Process.Start(new ProcessStartInfo(url) { UseShellExecute = true });
        }
        catch
        {
        }
    }

    private static string ReadTail(string path, int lines)
    {
        try
        {
            if (!File.Exists(path))
            {
                return "(no log file yet)";
            }
            using (var stream = new FileStream(path, FileMode.Open, FileAccess.Read, FileShare.ReadWrite))
            using (var reader = new StreamReader(stream))
            {
                var all = new List<string>();
                string line;
                while ((line = reader.ReadLine()) != null)
                {
                    all.Add(line);
                }
                return string.Join("\r\n", all.Skip(Math.Max(0, all.Count - lines)).ToArray());
            }
        }
        catch
        {
            return "(log could not be read)";
        }
    }

    private static void DeleteIfExists(string path)
    {
        try
        {
            if (File.Exists(path))
            {
                File.Delete(path);
            }
        }
        catch
        {
        }
    }

    private static bool Has(string[] args, string value)
    {
        return args.Any(a => string.Equals(a, value, StringComparison.OrdinalIgnoreCase));
    }

    private static string Arguments(params string[] values)
    {
        return string.Join(" ", values.Select(Quote).ToArray());
    }

    private static string Quote(string value)
    {
        return "\"" + value.Replace("\"", "\\\"") + "\"";
    }
}

