@echo off
cd /d "%~dp0"
if exist C:\xampp\php\php.exe (set PHPEXE=C:\xampp\php\php.exe) else (set PHPEXE=php)
echo Sinisimulan ang Inventory System...
echo Huwag isara ang window na ito habang ginagamit ang system.
timeout /t 3 >nul
start "" http://127.0.0.1:8000
"%PHPEXE%" artisan serve
