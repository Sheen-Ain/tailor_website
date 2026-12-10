$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $MyInvocation.MyCommand.Path
$app = Join-Path $root 'app'
$php = Join-Path $root 'runtime\php'
$phpExe = Join-Path $php 'php.exe'
$data = Join-Path $root 'data'
$backups = Join-Path $data 'backups'
$browserData = Join-Path $data 'browser-profile'
$port = 8765
$url = "http://127.0.0.1:$port"
$server = $null

function Show-Error([string]$text) {
    Add-Type -AssemblyName System.Windows.Forms
    [void][System.Windows.Forms.MessageBox]::Show($text, 'Glamour Stitch', 'OK', 'Error')
}

function Test-Port {
    $client = New-Object System.Net.Sockets.TcpClient
    try {
        $client.Connect('127.0.0.1', $port)
        return $true
    } catch {
        return $false
    } finally {
        $client.Close()
    }
}

try {
    New-Item -ItemType Directory -Force -Path $data, $backups, $browserData | Out-Null

    # PHP settings, written fresh each time so the paths are always right
    $ini = @"
extension_dir = "$php\ext"
extension=curl
extension=fileinfo
extension=mbstring
extension=openssl
extension=pdo_sqlite
extension=sqlite3
extension=sodium
date.timezone = Asia/Karachi
memory_limit = 256M
upload_max_filesize = 100M
post_max_size = 105M
display_errors = Off
log_errors = On
error_log = "$data\php-errors.log"
"@
    Set-Content -Path (Join-Path $php 'php.ini') -Value $ini -Encoding ASCII

    # Settings for the app, passed as environment variables
    $env:APP_ENV = 'production'
    $env:APP_DEBUG = 'false'
    $env:DB_CONNECTION = 'sqlite'
    $env:DB_DATABASE = Join-Path $data 'database.sqlite'
    $env:LICENSE_PATH = Join-Path $data 'license.key'

    if (-not (Test-Path $env:DB_DATABASE)) {
        New-Item -ItemType File -Path $env:DB_DATABASE | Out-Null
    }

    if (-not (Test-Port)) {
        # One backup copy per day, keeping the newest 30
        $target = Join-Path $backups ("database-{0}.sqlite" -f (Get-Date -Format 'yyyy-MM-dd'))
        if (-not (Test-Path $target)) {
            Copy-Item $env:DB_DATABASE $target
        }
        Get-ChildItem $backups -Filter 'database-*.sqlite' | Sort-Object Name -Descending | Select-Object -Skip 30 | Remove-Item -Force

        # Create or update the database tables
        $migrate = Start-Process -FilePath $phpExe -ArgumentList 'artisan', 'migrate', '--force' -WorkingDirectory $app -WindowStyle Hidden -Wait -PassThru -RedirectStandardOutput (Join-Path $data 'migrate.log') -RedirectStandardError (Join-Path $data 'migrate-error.log')
        if ($migrate.ExitCode -ne 0) {
            throw 'The database could not be prepared. Please call the developer.'
        }

        # Start the program in the background
        $server = Start-Process -FilePath $phpExe -ArgumentList '-S', "127.0.0.1:$port", (Join-Path $app 'launcher-router.php') -WorkingDirectory (Join-Path $app 'public') -WindowStyle Hidden -PassThru

        $deadline = (Get-Date).AddSeconds(30)
        while (-not (Test-Port)) {
            if ($server.HasExited) {
                throw 'The program stopped unexpectedly. Please call the developer.'
            }
            if ((Get-Date) -gt $deadline) {
                throw 'The program did not start in time. Please call the developer.'
            }
            Start-Sleep -Milliseconds 300
        }
    }

    $browser = @(
        "${env:ProgramFiles(x86)}\Microsoft\Edge\Application\msedge.exe",
        "$env:ProgramFiles\Microsoft\Edge\Application\msedge.exe",
        "$env:ProgramFiles\Google\Chrome\Application\chrome.exe",
        "${env:ProgramFiles(x86)}\Google\Chrome\Application\chrome.exe",
        "$env:LOCALAPPDATA\Google\Chrome\Application\chrome.exe"
    ) | Where-Object { Test-Path $_ } | Select-Object -First 1

    if (-not $browser) {
        throw 'Microsoft Edge or Google Chrome is needed to open the program.'
    }

    Start-Process -FilePath $browser -ArgumentList "--app=$url", "--user-data-dir=`"$browserData`"", '--no-first-run', '--no-default-browser-check', '--start-maximized'

    # Stop the background program when the last window is closed
    Start-Sleep -Seconds 6
    do {
        Start-Sleep -Seconds 3
       	$ids = @(Get-CimInstance Win32_Process | Where-Object { $_.Name -in 'msedge.exe', 'chrome.exe' -and $_.CommandLine -like "*$browserData*" } | ForEach-Object { $_.ProcessId })
        $open = 0
        if ($ids.Count -gt 0) {
            $open = @(Get-Process -Id $ids -ErrorAction SilentlyContinue | Where-Object { $_.MainWindowHandle -ne 0 }).Count
        }
    } while ($open -gt 0)

    if ($server -and -not $server.HasExited) {
        Stop-Process -Id $server.Id -Force
    }
}
catch {
    Add-Content -Path (Join-Path $data 'launcher-error.log') -Value ("{0}  {1}" -f (Get-Date), $_)
    if ($server -and -not $server.HasExited) {
        Stop-Process -Id $server.Id -Force
    }
    Show-Error $_.Exception.Message
}
