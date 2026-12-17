$ErrorActionPreference = 'Stop'

$port = 8000
$connections = @(Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue)
if (-not $connections) {
    Write-Host "No PHP server is running on port $port."
    exit 0
}

$connections | Select-Object -ExpandProperty OwningProcess -Unique | ForEach-Object {
    Stop-Process -Id $_ -Force
}
Write-Host "PHP server stopped."
