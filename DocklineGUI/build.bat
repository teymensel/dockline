@echo off
echo Dockline GUI Derleniyor...
cd /d "%~dp0"
dotnet build -c Release
if %ERRORLEVEL% EQU 0 (
    echo.
    echo ========================================
    echo    Derleme Basarili!
    echo ========================================
    echo.
    echo Dosya: bin\Release\net6.0-windows\DocklineGUI.exe
    echo.
    pause
) else (
    echo.
    echo Derleme hatasi!
    pause
)


