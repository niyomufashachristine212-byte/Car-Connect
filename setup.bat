@echo off
rem Car Connect setup for Windows: double-click this file, or run  setup.bat --reset  to reload the demo data.
setlocal
cd /d "%~dp0"

set "PHP_EXE="
where php >nul 2>nul && set "PHP_EXE=php"
if not defined PHP_EXE if exist "C:\xampp\php\php.exe" set "PHP_EXE=C:\xampp\php\php.exe"
if not defined PHP_EXE if exist "C:\php\php.exe" set "PHP_EXE=C:\php\php.exe"
if not defined PHP_EXE for /d %%D in ("C:\laragon\bin\php\php-*") do set "PHP_EXE=%%D\php.exe"
if not defined PHP_EXE for /d %%D in ("C:\wamp64\bin\php\php*") do set "PHP_EXE=%%D\php.exe"

if not defined PHP_EXE (
    echo PHP was not found. Install PHP 8.1+ ^(or XAMPP^) and add it to PATH, then run this again.
    pause
    exit /b 1
)

"%PHP_EXE%" database\setup.php %*
set "CODE=%ERRORLEVEL%"
echo.
pause
exit /b %CODE%
