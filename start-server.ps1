$ErrorActionPreference = 'Stop'

$projectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$port = 8000
$php = (Get-Command php -ErrorAction Stop).Source
$logs = Join-Path $projectRoot 'logs'
$stdoutLog = Join-Path $logs 'php-server.out.log'
$stderrLog = Join-Path $logs 'php-server.err.log'

New-Item -ItemType Directory -Force -Path $logs | Out-Null

$running = Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue
if ($running) {
    Write-Host "Student Management API is already running on http://localhost:$port"
    exit 0
}

Start-Process `
    -FilePath $php `
    -ArgumentList @('-S', "localhost:$port", '-t', 'public') `
    -WorkingDirectory $projectRoot `
    -WindowStyle Hidden `
    -RedirectStandardOutput $stdoutLog `
    -RedirectStandardError $stderrLog

Start-Sleep -Seconds 2
$running = Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue
if (-not $running) {
    throw "PHP server did not start. Check $stderrLog"
}

Write-Host "Student Management API is running in the background."
Write-Host "Swagger UI: http://localhost:$port/swagger.html"
Write-Host "Health check: http://localhost:$port/health"
