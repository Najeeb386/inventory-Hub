@echo off
setlocal
cd /d "%~dp0"

set DB_PORT=3307
set MYSQL_BIN=mysql\bin
set SQL_FILE=..\database.sql

echo Starting Database for Setup...
if not exist "%MYSQL_BIN%\mysqld.exe" (
    echo [ERROR] MySQL executable not found in %MYSQL_BIN%
    pause
    exit /b 1
)

start "JapanSolarDB_Setup" /min "%MYSQL_BIN%\mysqld.exe" --port=%DB_PORT% --datadir="%~dp0mysql\data" --console
timeout /t 5 /nobreak >nul

echo Creating Database...
"%MYSQL_BIN%\mysql.exe" --port=%DB_PORT% -u root -e "DROP DATABASE IF EXISTS japansolarfinal; CREATE DATABASE japansolarfinal;"

echo Importing Database...
if not exist "%SQL_FILE%" (
    echo [ERROR] database.sql not found in project root.
    goto :shutdown
)

"%MYSQL_BIN%\mysql.exe" --port=%DB_PORT% -u root japansolarfinal < "%SQL_FILE%"
if %ERRORLEVEL% EQU 0 (
    echo Database imported successfully!
) else (
    echo [ERROR] Database import failed.
)

:shutdown
echo Shutting down Database...
"%MYSQL_BIN%\mysqladmin.exe" --port=%DB_PORT% -u root shutdown
taskkill /F /IM mysqld.exe /FI "WINDOWTITLE eq JapanSolarDB_Setup*" >nul 2>&1

pause
endlocal
