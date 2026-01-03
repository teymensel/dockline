@echo off
chcp 65001 >nul
title Dockline - Servisleri Durdur
color 0C

echo.
echo ========================================
echo    Dockline - Servisleri Durduruluyor
echo ========================================
echo.

cd /d "%~dp0"

set APACHE_EXE=apache\bin\httpd.exe
set STOPPED_COUNT=0

REM Apache durdurma
tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I /N "httpd.exe">NUL
if "%ERRORLEVEL%"=="0" (
    echo [1/2] Apache durduruluyor...
    taskkill /F /IM httpd.exe >nul 2>&1
    timeout /t 1 /nobreak >nul
    echo     ✅ Apache durduruldu
    set /a STOPPED_COUNT+=1
) else (
    echo [1/2] Apache çalışmıyor, atlanıyor...
)

REM MySQL durdurma
tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I /N "mysqld.exe">NUL
if "%ERRORLEVEL%"=="0" (
    echo [2/2] MySQL durduruluyor...
    taskkill /F /IM mysqld.exe >nul 2>&1
    timeout /t 1 /nobreak >nul
    echo     ✅ MySQL durduruldu
    set /a STOPPED_COUNT+=1
) else (
    echo [2/2] MySQL çalışmıyor, atlanıyor...
)

echo.
echo ========================================
if %STOPPED_COUNT% GTR 0 (
    echo    ✅ Servisler durduruldu!
) else (
    echo    ℹ️  Çalışan servis bulunamadı
)
echo ========================================
echo.
pause

