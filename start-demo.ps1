# One-command demo startup. Run from the Laravel project root:
#   .\start-demo.ps1
# Starts MySQL (XAMPP), Docker Desktop, the AI service, waits until each is
# ready, then launches the Laravel dev server.

$ErrorActionPreference = "Continue"

Write-Host "1/4 Starting MySQL (XAMPP)..." -ForegroundColor Cyan
if (Test-Path "D:\xampp\mysql_start.bat") {
    Start-Process -FilePath "D:\xampp\mysql_start.bat" -WindowStyle Minimized
} else {
    Write-Host "  -> D:\xampp not found. Start MySQL from the XAMPP Control Panel manually." -ForegroundColor Yellow
}

Write-Host "2/4 Starting Docker Desktop..." -ForegroundColor Cyan
docker info 2>$null | Out-Null
if ($LASTEXITCODE -ne 0) {
    Start-Process -FilePath "C:\Program Files\Docker\Docker\Docker Desktop.exe"
    Write-Host "  waiting for Docker engine (up to 3 min)..."
    $tries = 0
    do {
        Start-Sleep -Seconds 5
        docker info 2>$null | Out-Null
        $tries++
    } until ($LASTEXITCODE -eq 0 -or $tries -ge 36)
    if ($LASTEXITCODE -ne 0) { Write-Host "  -> Docker didn't start. Open Docker Desktop manually, then rerun." -ForegroundColor Red; exit 1 }
}
Write-Host "  Docker engine running." -ForegroundColor Green

Write-Host "3/4 Starting AI service..." -ForegroundColor Cyan
Push-Location "$PSScriptRoot\ai-service"
docker compose up -d
Pop-Location
Write-Host "  waiting for AI service (loads the embedding model, up to 3 min)..."
$tries = 0
do {
    Start-Sleep -Seconds 5
    try { $ok = (Invoke-WebRequest -Uri "http://localhost:8001/health" -UseBasicParsing -TimeoutSec 3).StatusCode -eq 200 }
    catch { $ok = $false }
    $tries++
} until ($ok -or $tries -ge 36)
if ($ok) { Write-Host "  AI service healthy." -ForegroundColor Green }
else { Write-Host "  -> AI service not responding yet. Check: docker compose logs ai-service" -ForegroundColor Yellow }

Write-Host "4/4 Starting Laravel at http://localhost:8000 ..." -ForegroundColor Cyan
Write-Host ""
Write-Host ">>> Demo ready: open http://localhost:8000 and log in. <<<" -ForegroundColor Green
Write-Host "    (Keep this window open; Ctrl+C stops the Laravel server.)"
php artisan serve
