@echo off
setlocal
cd /d "%~dp0"

REM Step 3: full path to php.exe if it is not on your PATH (change if you installed elsewhere)
set "PHP_EXE=C:\php\php.exe"

if exist "%PHP_EXE%" (
    set "PHP_CMD=%PHP_EXE%"
) else (
    where php >nul 2>&1
    if errorlevel 1 (
        echo.
        echo [ERROR] PHP not found at %PHP_EXE% and not in your PATH.
        echo Edit this file and set PHP_EXE to your php.exe location, or add PHP to PATH.
        echo Download: https://windows.php.net/download/
        echo In php.ini enable: extension=pdo_pgsql
        echo.
        pause
        exit /b 1
    )
    set "PHP_CMD=php"
)

echo.
echo NYC TaxiTrack — PHP built-in server
echo Open in your browser: http://localhost:8080/
echo Press Ctrl+C in this window to stop.
echo.
"%PHP_CMD%" -S localhost:8080
echo.
pause
