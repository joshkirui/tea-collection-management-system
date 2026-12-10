# =====================================================================
#  Build the portable Windows package and the one-click installer.
#
#  Requires:
#    * XAMPP installed (PHP + MariaDB are copied from it)
#    * Inno Setup 6  (ISCC.exe)
#    * 7-Zip          (7z.exe)
#    * .NET Framework 4.x (csc.exe, present on Windows 10/11)
#
#  Usage:
#    powershell -ExecutionPolicy Bypass -File installer\build_installer.ps1
#
#  Output (dist\):
#    TeaCollectionSystem-Setup-<version>.exe
#    TeaCollectionSystem-Portable-<version>.zip
#    TeaCollectionSystem-Source-<version>.zip
# =====================================================================
param(
    [string]$XamppPath = "C:\xampp",
    [string]$Version = "1.0.0",
    [switch]$SkipInstaller
)

$ErrorActionPreference = "Stop"

$InstallerDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$RepoRoot = Split-Path -Parent $InstallerDir
$BuildDir = Join-Path $InstallerDir "build"
$Payload = Join-Path $BuildDir "payload"
$DistDir = Join-Path $RepoRoot "dist"

function Write-Step([string]$Text) {
    Write-Host ""
    Write-Host "==> $Text" -ForegroundColor Cyan
}

function Assert-Path([string]$Path, [string]$Label) {
    if (-not (Test-Path -LiteralPath $Path)) {
        throw "$Label not found: $Path"
    }
}

function Invoke-Robocopy {
    param(
        [string]$Source,
        [string]$Destination,
        [string[]]$ExcludeDirs = @(),
        [string[]]$ExcludeFiles = @()
    )
    $arguments = @($Source, $Destination, "/E", "/NFL", "/NDL", "/NJH", "/NJS", "/NP", "/R:1", "/W:1")
    if ($ExcludeDirs.Count -gt 0) { $arguments += "/XD"; $arguments += $ExcludeDirs }
    if ($ExcludeFiles.Count -gt 0) { $arguments += "/XF"; $arguments += $ExcludeFiles }
    & robocopy @arguments | Out-Null
    if ($LASTEXITCODE -ge 8) {
        throw "robocopy failed with exit code $LASTEXITCODE ($Source -> $Destination)"
    }
    $global:LASTEXITCODE = 0
}

function Test-PortFree([int]$Port) {
    $listener = $null
    try {
        $listener = New-Object System.Net.Sockets.TcpListener([System.Net.IPAddress]::Loopback, $Port)
        $listener.Start()
        $listener.Stop()
        return $true
    } catch {
        if ($listener) { try { $listener.Stop() } catch { } }
        return $false
    }
}

function Wait-Port([int]$Port, [int]$TimeoutSeconds) {
    $deadline = (Get-Date).AddSeconds($TimeoutSeconds)
    while ((Get-Date) -lt $deadline) {
        $client = $null
        try {
            $client = New-Object System.Net.Sockets.TcpClient
            $client.Connect("127.0.0.1", $Port)
            $client.Close()
            return $true
        } catch {
            if ($client) { try { $client.Close() } catch { } }
            Start-Sleep -Milliseconds 300
        }
    }
    return $false
}

function Wait-ProcessExit($Process, [int]$TimeoutSeconds) {
    if ($null -eq $Process) { return $true }
    return $Process.WaitForExit($TimeoutSeconds * 1000)
}

function Start-QuotedProcess {
    param([string]$FilePath, [string[]]$Arguments, [string]$WorkingDirectory)
    $quoted = ($Arguments | ForEach-Object { '"' + ($_ -replace '"', '\"') + '"' }) -join " "
    Start-Process -FilePath $FilePath -ArgumentList $quoted -WorkingDirectory $WorkingDirectory `
        -WindowStyle Hidden -PassThru
}

function Find-FreePort([int]$Start) {
    for ($port = $Start; $port -lt ($Start + 100); $port++) {
        if (Test-PortFree $port) { return $port }
    }
    throw "No free local port in range $Start-$($Start + 99)"
}

function Clear-RuntimeData([string]$AppRoot) {
    foreach ($relative in @("storage\sessions", "storage\logs", "assets\uploads")) {
        $path = Join-Path $AppRoot $relative
        if (Test-Path $path) {
            Get-ChildItem $path -File -ErrorAction SilentlyContinue |
                Where-Object { $_.Name -ne ".gitkeep" } |
                Remove-Item -Force -ErrorAction SilentlyContinue
        }
    }
}

# ---------------------------------------------------------------------
Assert-Path $XamppPath "XAMPP folder"
Assert-Path (Join-Path $XamppPath "php\php.exe") "PHP runtime"
Assert-Path (Join-Path $XamppPath "mysql\bin\mysqld.exe") "MariaDB runtime"
Assert-Path (Join-Path $RepoRoot "database\tea_collection_mysql.sql") "MySQL schema"
Assert-Path (Join-Path $RepoRoot "docs\Project_Documentation.pdf") "Project documentation PDF"
Assert-Path (Join-Path $RepoRoot "docs\User_Manual.pdf") "User manual PDF"
Assert-Path (Join-Path $InstallerDir "launcher\app.ico") "Application icon"

$sevenZip = @(
    "C:\Program Files\7-Zip\7z.exe",
    "C:\Program Files (x86)\7-Zip\7z.exe"
) | Where-Object { Test-Path $_ } | Select-Object -First 1
Assert-Path $sevenZip "7-Zip"

$iscc = @(
    "$env:LOCALAPPDATA\Programs\Inno Setup 6\ISCC.exe",
    "C:\Program Files (x86)\Inno Setup 6\ISCC.exe",
    "C:\Program Files\Inno Setup 6\ISCC.exe"
) | Where-Object { Test-Path $_ } | Select-Object -First 1
Assert-Path $iscc "Inno Setup compiler"

$csc = @(
    "$env:WINDIR\Microsoft.NET\Framework64\v4.0.30319\csc.exe",
    "$env:WINDIR\Microsoft.NET\Framework\v4.0.30319\csc.exe"
) | Where-Object { Test-Path $_ } | Select-Object -First 1
Assert-Path $csc "C# compiler"

# ---------------------------------------------------------------------
Write-Step "Cleaning build folder"
if (Test-Path $BuildDir) { Remove-Item $BuildDir -Recurse -Force }
New-Item -ItemType Directory -Path $Payload -Force | Out-Null
New-Item -ItemType Directory -Path $DistDir -Force | Out-Null

# ---------------------------------------------------------------------
Write-Step "Copying application files"
Invoke-Robocopy -Source $RepoRoot -Destination (Join-Path $Payload "app") `
    -ExcludeDirs @(
        (Join-Path $RepoRoot ".git"),
        (Join-Path $RepoRoot ".github"),
        (Join-Path $RepoRoot ".vscode"),
        (Join-Path $RepoRoot "api"),
        (Join-Path $RepoRoot "database"),
        (Join-Path $RepoRoot "dist"),
        (Join-Path $RepoRoot "docs"),
        (Join-Path $RepoRoot "installer"),
        (Join-Path $RepoRoot "node_modules")
    ) `
    -ExcludeFiles @("vercel.json", ".vercelignore", "*.pyc")

# Never ship local sessions, logs or uploaded files from the build machine.
Clear-RuntimeData (Join-Path $Payload "app")

$envFile = Join-Path $Payload "app\.env"
@(
    "# Portable Windows configuration (the launcher overrides the port at runtime)",
    "DB_DRIVER=mysql",
    "DB_HOST=127.0.0.1",
    "DB_PORT=3307",
    "DB_NAME=tea_collection_db",
    "DB_USER=root",
    "DB_PASS=",
    "",
    "APP_DEBUG=0",
    "APP_TIMEZONE=Africa/Nairobi"
) | Set-Content -LiteralPath $envFile -Encoding ASCII

# ---------------------------------------------------------------------
Write-Step "Copying PHP runtime"
$phpSource = Join-Path $XamppPath "php"
$phpDest = Join-Path $Payload "php"
Invoke-Robocopy -Source $phpSource -Destination $phpDest `
    -ExcludeDirs @(
        (Join-Path $phpSource "cfg"),
        (Join-Path $phpSource "CompatInfo"),
        (Join-Path $phpSource "data"),
        (Join-Path $phpSource "dev"),
        (Join-Path $phpSource "docs"),
        (Join-Path $phpSource "extras"),
        (Join-Path $phpSource "man"),
        (Join-Path $phpSource "pear"),
        (Join-Path $phpSource "scripts"),
        (Join-Path $phpSource "tests"),
        (Join-Path $phpSource "tmp"),
        (Join-Path $phpSource "windowsXamppPhp"),
        (Join-Path $phpSource "www")
    ) `
    -ExcludeFiles @(
        "php.ini", "php.ini-development", "php.ini-production",
        "php-cgi.exe", "phpdbg.exe", "deplister.exe",
        "php8apache2_4.dll", "php8phpdbg.dll", "php8embed.lib",
        "phpunit", "phpunit.bat", "pear.bat", "peardev.bat", "pecl.bat",
        "phar.phar.bat", "pharcommand.phar",
        "pci", "pci.bat", "pci.css", "pciconf", "pciconf.bat",
        "CompatInfo.php", "snapshot.txt", "news.txt",
        "README.md", "readme-redist-bins.txt", "webdriver-test-example.php"
    )

# PHP needs the Visual C++ runtime. MariaDB ships a private copy; reuse it.
foreach ($dll in @("vcruntime140.dll", "vcruntime140_1.dll", "msvcp140.dll", "concrt140.dll")) {
    $runtime = Join-Path $XamppPath "mysql\bin\$dll"
    if (Test-Path $runtime) {
        Copy-Item $runtime (Join-Path $phpDest $dll) -Force
    }
}

# ---------------------------------------------------------------------
Write-Step "Copying MariaDB runtime"
$mariaSource = Join-Path $XamppPath "mysql"
$mariaDest = Join-Path $Payload "mariadb"
$mariaBin = Join-Path $mariaDest "bin"
New-Item -ItemType Directory -Path $mariaBin -Force | Out-Null
foreach ($tool in @("mysqld.exe", "mysql.exe", "mysqladmin.exe", "mysqldump.exe", "mysql_install_db.exe")) {
    Copy-Item (Join-Path $mariaSource "bin\$tool") (Join-Path $mariaBin $tool) -Force
}
Get-ChildItem (Join-Path $mariaSource "bin\*.dll") | Copy-Item -Destination $mariaBin -Force
Invoke-Robocopy -Source (Join-Path $mariaSource "share") -Destination (Join-Path $mariaDest "share")
foreach ($file in @("COPYING", "CREDITS", "THIRDPARTY")) {
    Copy-Item (Join-Path $mariaSource $file) (Join-Path $mariaDest $file) -Force
}

# ---------------------------------------------------------------------
Write-Step "Initializing the database"
$dataDir = Join-Path $Payload "data"
$mysqlPort = Find-FreePort 3317
$mysqlExe = Join-Path $mariaBin "mysql.exe"
$mysqlAdmin = Join-Path $mariaBin "mysqladmin.exe"
$mysqldExe = Join-Path $mariaBin "mysqld.exe"
$mysqlLog = Join-Path $BuildDir "mysql-build.log"

& (Join-Path $mariaBin "mysql_install_db.exe") "--datadir=$dataDir" "--password=" "--silent"
if ($LASTEXITCODE -ne 0) { throw "mysql_install_db failed with exit code $LASTEXITCODE" }

$mysqlProcess = Start-QuotedProcess -FilePath $mysqldExe -WorkingDirectory $mariaBin -Arguments @(
    "--no-defaults",
    "--basedir=$mariaDest",
    "--datadir=$dataDir",
    "--port=$mysqlPort",
    "--bind-address=127.0.0.1",
    "--character-set-server=utf8mb4",
    "--collation-server=utf8mb4_unicode_ci",
    "--log-error=$mysqlLog"
)

if (-not (Wait-Port $mysqlPort 45)) {
    Get-Content $mysqlLog -Tail 20 -ErrorAction SilentlyContinue | ForEach-Object { Write-Host $_ }
    throw "The temporary build database did not start."
}

# The socket opens before InnoDB has finished recovery, so a plain TCP check
# can race with a slow first start. Poll mysqladmin until the server answers.
$mysqlReady = $false
for ($attempt = 0; $attempt -lt 60; $attempt++) {
    & $mysqlAdmin "--host=127.0.0.1" "--port=$mysqlPort" "--user=root" "ping" *> $null
    if ($LASTEXITCODE -eq 0) { $mysqlReady = $true; break }
    Start-Sleep -Seconds 1
}
if (-not $mysqlReady) {
    Get-Content $mysqlLog -Tail 20 -ErrorAction SilentlyContinue | ForEach-Object { Write-Host $_ }
    throw "The temporary build database did not become ready."
}

$schema = (Join-Path $RepoRoot "database\tea_collection_mysql.sql").Replace("\", "/")
& $mysqlExe "--host=127.0.0.1" "--port=$mysqlPort" "--user=root" "--execute=source $schema"
if ($LASTEXITCODE -ne 0) { throw "Importing the schema failed with exit code $LASTEXITCODE" }

& $mysqlExe "--host=127.0.0.1" "--port=$mysqlPort" "--user=root" "--execute=CREATE USER IF NOT EXISTS 'root'@'127.0.0.1' IDENTIFIED BY ''; GRANT ALL PRIVILEGES ON *.* TO 'root'@'127.0.0.1' WITH GRANT OPTION; FLUSH PRIVILEGES;"
if ($LASTEXITCODE -ne 0) { throw "Configuring the database account failed." }

$check = & $mysqlExe "--host=127.0.0.1" "--port=$mysqlPort" "--user=root" "--skip-column-names" `
    "--execute=SELECT COUNT(*) FROM tea_collection_db.users; SELECT COUNT(*) FROM tea_collection_db.system_settings;"
if ($LASTEXITCODE -ne 0) { throw "Verifying the seeded database failed." }
Write-Host ("    users={0} settings={1}" -f $check[0], $check[1])
if ($check[0] -ne "1" -or $check[1] -ne "9") {
    throw "Unexpected seed counts: users=$($check[0]) settings=$($check[1])"
}

& $mysqlExe "--host=127.0.0.1" "--port=$mysqlPort" "--user=root" "--execute=DROP DATABASE IF EXISTS test;"
if ($LASTEXITCODE -ne 0) { throw "Dropping the temporary test database failed." }

& $mysqlAdmin "--host=127.0.0.1" "--port=$mysqlPort" "--user=root" "shutdown"
$stopped = $false
try {
    $stopped = $mysqlProcess.WaitForExit(120000)
} catch {
    $stopped = $mysqlProcess.HasExited
}
if (-not $stopped) {
    Stop-Process -Id $mysqlProcess.Id -Force
    Start-Sleep -Seconds 2
    Write-Warning "The build database had to be stopped forcefully; InnoDB will recover the data on first launch."
}

# Remove temporary/absolute-path files so the data folder is portable.
foreach ($leftover in @("my.ini", "ib_buffer_pool")) {
    $path = Join-Path $dataDir $leftover
    if (Test-Path $path) { Remove-Item $path -Force }
}
Get-ChildItem (Join-Path $dataDir "*.err") -ErrorAction SilentlyContinue | Remove-Item -Force

# The installer/runtime does not need the bootstrap tool.
Remove-Item (Join-Path $mariaBin "mysql_install_db.exe") -Force

# ---------------------------------------------------------------------
Write-Step "Building the launcher"
$launcherSource = Join-Path $InstallerDir "launcher"
& $csc /nologo /target:winexe /platform:x64 /optimize+ `
    "/out:$Payload\TeaCollectionSystem.exe" `
    "/win32icon:$InstallerDir\launcher\app.ico" `
    /r:System.dll /r:System.Core.dll /r:System.Windows.Forms.dll /r:System.Drawing.dll `
    (Join-Path $launcherSource "TeaCollectionSystem.cs") `
    (Join-Path $launcherSource "AssemblyInfo.cs")
if ($LASTEXITCODE -ne 0) { throw "Compiling the launcher failed." }

Copy-Item (Join-Path $Payload "TeaCollectionSystem.exe") (Join-Path $Payload "StopTeaCollectionSystem.exe") -Force
Copy-Item (Join-Path $InstallerDir "router.php") (Join-Path $Payload "router.php") -Force
Copy-Item (Join-Path $InstallerDir "README-PORTABLE.txt") (Join-Path $Payload "README-PORTABLE.txt") -Force

New-Item -ItemType Directory -Path (Join-Path $Payload "docs") -Force | Out-Null
Copy-Item (Join-Path $RepoRoot "docs\Project_Documentation.pdf") (Join-Path $Payload "docs\Project_Documentation.pdf") -Force
Copy-Item (Join-Path $RepoRoot "docs\User_Manual.pdf") (Join-Path $Payload "docs\User_Manual.pdf") -Force
Copy-Item (Join-Path $InstallerDir "THIRD-PARTY-NOTICES.txt") (Join-Path $Payload "docs\THIRD-PARTY-NOTICES.txt") -Force

# Start from a clean runtime state.
foreach ($file in @("storage\php.ini", "storage\server.pid", "storage\mysqld.pid")) {
    $path = Join-Path $Payload $file
    if (Test-Path $path) { Remove-Item $path -Force }
}
New-Item -ItemType Directory -Path (Join-Path $Payload "storage\logs") -Force | Out-Null
New-Item -ItemType Directory -Path (Join-Path $Payload "storage\sessions") -Force | Out-Null

# ---------------------------------------------------------------------
Write-Step "Creating the portable ZIP"
$portableZip = Join-Path $DistDir "TeaCollectionSystem-Portable-$Version.zip"
if (Test-Path $portableZip) { Remove-Item $portableZip -Force }
Push-Location $Payload
try {
    & $sevenZip a -tzip -mx=5 $portableZip ".\*" | Out-Null
    if ($LASTEXITCODE -ne 0) { throw "7-Zip failed while creating the portable ZIP." }
} finally {
    Pop-Location
}
Write-Host ("    {0} ({1:N1} MB)" -f $portableZip, ((Get-Item $portableZip).Length / 1MB))

# ---------------------------------------------------------------------
Write-Step "Creating the source ZIP"
$sourceStage = Join-Path $BuildDir "source"
Invoke-Robocopy -Source $RepoRoot -Destination $sourceStage `
    -ExcludeDirs @(
        (Join-Path $RepoRoot ".git"),
        (Join-Path $RepoRoot ".github"),
        (Join-Path $RepoRoot ".vscode"),
        (Join-Path $RepoRoot "dist"),
        (Join-Path $RepoRoot "installer\build"),
        (Join-Path $RepoRoot "node_modules"),
        (Join-Path $RepoRoot "__pycache__")
    ) `
    -ExcludeFiles @("*.pyc", "*.log")

Clear-RuntimeData $sourceStage

$sourceZip = Join-Path $DistDir "TeaCollectionSystem-Source-$Version.zip"
if (Test-Path $sourceZip) { Remove-Item $sourceZip -Force }
Push-Location $sourceStage
try {
    & $sevenZip a -tzip -mx=7 $sourceZip ".\*" | Out-Null
    if ($LASTEXITCODE -ne 0) { throw "7-Zip failed while creating the source ZIP." }
} finally {
    Pop-Location
}
Write-Host ("    {0} ({1:N1} MB)" -f $sourceZip, ((Get-Item $sourceZip).Length / 1MB))

# ---------------------------------------------------------------------
if (-not $SkipInstaller) {
    Write-Step "Compiling the one-click installer"
    & $iscc "/DMyAppVersion=$Version" (Join-Path $InstallerDir "installer.iss")
    if ($LASTEXITCODE -ne 0) { throw "Inno Setup compilation failed." }
}

Write-Step "Done"
Write-Host ""
Get-ChildItem $DistDir | Sort-Object Name | Select-Object Name, @{n = "SizeMB"; e = { [math]::Round($_.Length / 1MB, 2) } } | Format-Table -AutoSize
