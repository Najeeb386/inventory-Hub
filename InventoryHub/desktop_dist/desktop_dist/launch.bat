@echo off
setlocal
cd /d "%~dp0"

:: Configuration
set DB_PORT=3307
set MYSQL_BIN=mysql\bin

:: Start MariaDB
echo Starting Database Server on port %DB_PORT%...
if not exist "%MYSQL_BIN%\mysqld.exe" (
    echo [ERROR] MySQL executable not found in %MYSQL_BIN%.
    echo Please ensure you have placed the 'mysql' folder correctly.
    pause
    exit /b 1
)

:: Start MySQL in a minimized window
start "JapanSolarDB" /min "%MYSQL_BIN%\mysqld.exe" --port=%DB_PORT% --datadir="%~dp0mysql\data" --console

:: Wait for DB to warm up
timeout /t 3 /nobreak >nul

:: Start PHP Desktop
echo Starting Application...
if not exist "phpdesktop-chrome.exe" (
    echo [ERROR] phpdesktop-chrome.exe not found.
    echo Please ensure you have placed the PHP Desktop files correctly.
    pause
    goto :shutdown
)

:: Run the application and wait for it to close
start /wait "" "phpdesktop-chrome.exe"

:shutdown
:: Stop MariaDB gracefully
echo Shutting down Database...
if exist "%MYSQL_BIN%\mysqladmin.exe" (
    "%MYSQL_BIN%\mysqladmin.exe" --port=%DB_PORT% -u root shutdown
)

:: Force kill if it's still running (safety net)
taskkill /F /IM mysqld.exe /FI "WINDOWTITLE eq JapanSolarDB*" >nul 2>&1

endlocal
