@echo off
chcp 65001 >nul
title Dockline GUI Başlatılıyor

echo.
echo ========================================
echo    Dockline GUI Başlatılıyor
echo ========================================
echo.

cd /d "%~dp0"

if exist "bin\Release\net8.0-windows\DocklineGUI.exe" (
    echo GUI bulundu, başlatılıyor...
    start "" "bin\Release\net8.0-windows\DocklineGUI.exe"
    echo.
    echo ✅ Dockline GUI başlatıldı!
    echo.
    echo Uygulama sistem tepsisinde görünecek.
    echo.
) else (
    echo ❌ GUI bulunamadı!
    echo.
    echo Önce derleme yapın:
    echo   dotnet build -c Release
    echo.
    echo Veya build.bat dosyasını çalıştırın.
    echo.
)

pause

