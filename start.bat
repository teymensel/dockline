@echo off
chcp 65001 >nul
title Dockline - Servisleri Başlat
color 0A

echo.
echo ========================================
echo    Dockline - Servisleri Başlatılıyor
echo ========================================
echo.

cd /d "%~dp0"

set APACHE_EXE=apache\bin\httpd.exe
set MYSQL_EXE=mysql\bin\mysqld.exe
set ERROR_COUNT=0

REM Apache kontrolü ve başlatma
if exist "%APACHE_EXE%" (
    echo [1/3] Apache başlatılıyor...
    
    REM Eski Apache process'lerini durdur
    taskkill /F /IM httpd.exe >nul 2>&1
    timeout /t 1 /nobreak >nul
    
    REM Apache yapılandırmasını test et
    "%APACHE_EXE%" -t >nul 2>&1
    if errorlevel 1 (
        echo     ❌ Apache yapılandırma hatası!
        echo     📋 Hata detayları:
        "%APACHE_EXE%" -t
        set /a ERROR_COUNT+=1
    ) else (
        REM Apache'yi başlat (servis olarak değil, doğrudan)
        cd /d "%~dp0"
        start "Dockline Apache" /MIN "%APACHE_EXE%" -f "%~dp0apache\conf\httpd.conf"
        timeout /t 3 /nobreak >nul
        
        REM Apache'nin çalışıp çalışmadığını kontrol et
        tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I /N "httpd.exe">NUL
        if "%ERRORLEVEL%"=="0" (
            echo     ✅ Apache başlatıldı
        ) else (
            echo     ❌ Apache başlatılamadı!
            echo     📋 Log dosyasını kontrol edin: apache\logs\error.log
            set /a ERROR_COUNT+=1
        )
    )
) else (
    echo [1/3] ❌ Apache bulunamadı!
    echo     ⚠️  %APACHE_EXE% dosyası mevcut değil
    echo     📖 Kurulum için KURULUM.md dosyasına bakın
    set /a ERROR_COUNT+=1
)

REM MySQL kontrolü ve başlatma
if exist "%MYSQL_EXE%" (
    echo [2/3] MySQL başlatılıyor...
    
    REM Eski MySQL process'lerini durdur
    taskkill /F /IM mysqld.exe >nul 2>&1
    timeout /t 1 /nobreak >nul
    
    REM MySQL'yi başlat
    cd /d "%~dp0"
    start "Dockline MySQL" /MIN "%MYSQL_EXE%" --defaults-file="mysql\my.ini" --standalone
    timeout /t 3 /nobreak >nul
    
    REM MySQL'nin çalışıp çalışmadığını kontrol et
    tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I /N "mysqld.exe">NUL
    if "%ERRORLEVEL%"=="0" (
        echo     ✅ MySQL başlatıldı
    ) else (
        echo     ❌ MySQL başlatılamadı!
        echo     📋 Log dosyasını kontrol edin: mysql\data\error.log
        set /a ERROR_COUNT+=1
    )
) else (
    echo [2/3] ❌ MySQL bulunamadı!
    echo     ⚠️  %MYSQL_EXE% dosyası mevcut değil
    echo     📖 Kurulum için KURULUM.md dosyasına bakın
    set /a ERROR_COUNT+=1
)

echo [3/3] Servisler kontrol ediliyor...
timeout /t 2 /nobreak >nul

REM Port kontrolü
netstat -ano | findstr ":80" | findstr "LISTENING" >nul
if "%ERRORLEVEL%"=="0" (
    echo     ✅ Port 80 dinleniyor
) else (
    echo     ⚠️  Port 80 dinlenmiyor - Apache çalışmıyor olabilir
    if %ERROR_COUNT% EQU 0 set /a ERROR_COUNT+=1
)

echo.
echo ========================================
if %ERROR_COUNT% EQU 0 (
    echo    ✅ Tüm servisler başlatıldı!
    echo.
    echo 🌐 Web Tarayıcınızda: http://localhost
    echo 📊 phpMyAdmin: http://localhost/phpmyadmin
) else (
    echo    ⚠️  Bazı servisler başlatılamadı!
    echo.
    echo 📋 Eksik dosyalar:
    if not exist "%APACHE_EXE%" echo    - Apache (httpd.exe)
    if not exist "%MYSQL_EXE%" echo    - MySQL (mysqld.exe)
    echo.
    echo 📖 Detaylı kurulum bilgisi için KURULUM.md dosyasını okuyun
    echo 🔗 İndirme linkleri için BINARY_KURULUM.md dosyasına bakın
)
echo ========================================
echo.
echo Servisleri durdurmak için stop.bat dosyasını çalıştırın.
echo.
pause

