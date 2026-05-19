@echo off
REM ============================================================
REM  Integration Hub - Demo  ^|  Arranque (Windows / CMD)
REM ============================================================
cd /d "%~dp0"

echo.
echo   Integration Hub - Demo de backend de integraciones
echo   ---------------------------------------------------

where php >nul 2>nul
if errorlevel 1 (
    echo.
    echo   [X] PHP no esta instalado o no esta en el PATH.
    echo       Instala PHP 8.1+ ^(XAMPP, Laragon o windows.php.net^).
    pause
    exit /b 1
)

echo.
echo   Cargando datos de demostracion...
php database\seed.php

echo.
echo   Servidor iniciado en:  http://localhost:8000
echo   ^(Ctrl+C para detener^)
echo.
start "" "http://localhost:8000"
php -S localhost:8000 -t public public/index.php
