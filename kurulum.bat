@echo off
chcp 65001 >nul
title Dockline - XAMPP'ten Dosya Kopyalama
color 0B

echo.
echo ========================================
echo    Dockline - XAMPP'ten Dosya Kopyalama
echo ========================================
echo.

cd /d "%~dp0"

REM XAMPP olası konumları
set XAMPP_PATH1=C:\xampp
set XAMPP_PATH2=C:\Program Files\xampp
set "XAMPP_PATH3=%ProgramFiles(x86)%\xampp"
set DOCKLINE_PATH=%~dp0

set XAMPP_FOUND=0
set XAMPP_PATH=

REM XAMPP konumunu bul
if exist "%XAMPP_PATH1%" (
    set "XAMPP_PATH=%XAMPP_PATH1%"
    set XAMPP_FOUND=1
    goto :found
)

if exist "%XAMPP_PATH2%" (
    set "XAMPP_PATH=%XAMPP_PATH2%"
    set XAMPP_FOUND=1
    goto :found
)

if exist "%XAMPP_PATH3%" (
    set "XAMPP_PATH=%XAMPP_PATH3%"
    set XAMPP_FOUND=1
    goto :found
)

:found
if %XAMPP_FOUND% EQU 0 (
    echo ❌ XAMPP bulunamadı!
    echo.
    echo XAMPP şu konumlarda arandı:
    echo   - %XAMPP_PATH1%
    echo   - %XAMPP_PATH2%
    echo   - %XAMPP_PATH3%
    echo.
    echo Lütfen XAMPP'i kurun veya manuel kurulum yapın.
    echo Detaylı bilgi için BINARY_KURULUM.md dosyasına bakın.
    echo.
    pause
    exit /b 1
)

echo ✅ XAMPP bulundu: %XAMPP_PATH%
echo 📁 Hedef: %DOCKLINE_PATH%
echo.

REM Apache kopyalama
if exist "%XAMPP_PATH%\apache\bin\httpd.exe" (
    echo [1/3] Apache kopyalanıyor...
    xcopy "%XAMPP_PATH%\apache\*" "%DOCKLINE_PATH%apache\" /E /I /Y /Q
    if exist "apache\bin\httpd.exe" (
        echo     ✅ Apache kopyalandı
    ) else (
        echo     ❌ Apache kopyalama hatası!
    )
) else (
    echo [1/3] ⚠️  Apache bulunamadı, atlanıyor...
)

REM MySQL kopyalama
if exist "%XAMPP_PATH%\mysql\bin\mysqld.exe" (
    echo [2/3] MySQL kopyalanıyor...
    xcopy "%XAMPP_PATH%\mysql\*" "%DOCKLINE_PATH%mysql\" /E /I /Y /Q
    if exist "mysql\bin\mysqld.exe" (
        echo     ✅ MySQL kopyalandı
    ) else (
        echo     ❌ MySQL kopyalama hatası!
    )
) else (
    echo [2/3] ⚠️  MySQL bulunamadı, atlanıyor...
)

REM PHP kopyalama
if exist "%XAMPP_PATH%\php\php.exe" (
    echo [3/3] PHP kopyalanıyor...
    xcopy "%XAMPP_PATH%\php\*" "%DOCKLINE_PATH%php\" /E /I /Y /Q
    if exist "php\php.exe" (
        echo     ✅ PHP kopyalandı
    ) else (
        echo     ❌ PHP kopyalama hatası!
    )
) else (
    echo [3/3] ⚠️  PHP bulunamadı, atlanıyor...
)

echo.
echo ========================================
echo    ✅ Kopyalama işlemi tamamlandı!
echo ========================================
echo.

REM Dosya kontrolü
set CHECK_COUNT=0
if exist "apache\bin\httpd.exe" (
    echo ✅ Apache: apache\bin\httpd.exe
    set /a CHECK_COUNT+=1
) else (
    echo ❌ Apache: Eksik
)

if exist "mysql\bin\mysqld.exe" (
    echo ✅ MySQL: mysql\bin\mysqld.exe
    set /a CHECK_COUNT+=1
) else (
    echo ❌ MySQL: Eksik
)

if exist "php\php.exe" (
    echo ✅ PHP: php\php.exe
    set /a CHECK_COUNT+=1
) else (
    echo ❌ PHP: Eksik
)

echo.
if %CHECK_COUNT% EQU 3 (
    echo 🎉 Tüm dosyalar hazır! start.bat dosyasını çalıştırabilirsiniz.
) else (
    echo ⚠️  Bazı dosyalar eksik. Lütfen manuel kurulum yapın.
    echo 📖 Detaylı bilgi için BINARY_KURULUM.md dosyasına bakın.
)

echo.
pause

