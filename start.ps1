# ============================================================
#  Integration Hub - Demo  |  Arranque (Windows / PowerShell)
# ============================================================
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

Write-Host ""
Write-Host "  Integration Hub - Demo de backend de integraciones" -ForegroundColor Cyan
Write-Host "  ---------------------------------------------------" -ForegroundColor DarkGray

# 1) Verificar PHP
$php = Get-Command php -ErrorAction SilentlyContinue
if (-not $php) {
    Write-Host ""
    Write-Host "  [X] PHP no esta instalado o no esta en el PATH." -ForegroundColor Red
    Write-Host "      Instala PHP 8.1+ (XAMPP, Laragon o https://windows.php.net)" -ForegroundColor Yellow
    Write-Host "      y volve a ejecutar este script." -ForegroundColor Yellow
    exit 1
}
Write-Host "  [OK] PHP detectado: $((& php -r 'echo PHP_VERSION;'))" -ForegroundColor Green

# 2) Cargar datos de demostracion
Write-Host ""
Write-Host "  Cargando datos de demostracion..." -ForegroundColor Cyan
& php database/seed.php

# 3) Iniciar el servidor
Write-Host ""
Write-Host "  Servidor iniciado en:  http://localhost:8000" -ForegroundColor Green
Write-Host "  (Ctrl+C para detener)" -ForegroundColor DarkGray
Write-Host ""
Start-Process "http://localhost:8000"
& php -S localhost:8000 -t public public/index.php
