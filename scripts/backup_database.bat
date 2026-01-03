@echo off
title Dockline Database Backup Script
echo ================================
echo   DOCKLINE DATABASE BACKUP
echo ================================
echo.

set BACKUP_DIR=C:\dockline\backups\database
set MYSQL_DIR=C:\dockline\mysql\bin
set DATE_TIME=%DATE:~-4%%DATE:~3,2%%DATE:~0,2%_%TIME:~0,2%%TIME:~3,2%
set DATE_TIME=%DATE_TIME: =0%
set BACKUP_FILE=%BACKUP_DIR%\dockline_backup_%DATE_TIME%.sql

echo 📅 Backup Date: %date% %time%
echo 📂 Backup Directory: %BACKUP_DIR%
echo 📄 Backup File: %BACKUP_FILE%
echo.

REM Create backup directory if not exists
if not exist "%BACKUP_DIR%" (
    echo 📁 Creating backup directory...
    mkdir "%BACKUP_DIR%"
)

REM Check if MySQL is running
tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I /N "mysqld.exe">NUL
if "%ERRORLEVEL%"=="0" (
    echo ✅ MySQL is running
) else (
    echo ❌ MySQL is not running! Starting MySQL...
    cd /d "%MYSQL_DIR%"
    start /wait mysqld --console
    timeout /t 5 >NUL
)

echo 🔄 Starting database backup...
echo.

REM Backup all databases
cd /d "%MYSQL_DIR%"
mysqldump -u root --all-databases --routines --triggers --events > "%BACKUP_FILE%" 2>&1

if %ERRORLEVEL% EQU 0 (
    echo ✅ Database backup completed successfully!
    echo 📊 Backup file size:
    for %%A in ("%BACKUP_FILE%") do echo    %%~zA bytes
    
    REM Compress backup (optional)
    if exist "C:\Program Files\WinRAR\WinRAR.exe" (
        echo 🗜️ Compressing backup...
        "C:\Program Files\WinRAR\WinRAR.exe" a -ep1 "%BACKUP_FILE%.rar" "%BACKUP_FILE%"
        if %ERRORLEVEL% EQU 0 (
            del "%BACKUP_FILE%"
            echo ✅ Backup compressed and original deleted
        )
    )
    
    REM Clean old backups (keep last 7 days)
    echo 🧹 Cleaning old backups...
    forfiles /p "%BACKUP_DIR%" /s /m *.sql /d -7 /c "cmd /c del @path" 2>NUL
    forfiles /p "%BACKUP_DIR%" /s /m *.rar /d -7 /c "cmd /c del @path" 2>NUL
    
    echo ✅ Backup process completed successfully!
    
) else (
    echo ❌ Database backup failed!
    echo Check MySQL connection and permissions
)

echo.
echo 📝 Backup log created at %time%
echo Process finished.
echo.

REM Log the backup operation
echo [%date% %time%] Backup completed: %BACKUP_FILE% >> "%BACKUP_DIR%\backup.log"

pause