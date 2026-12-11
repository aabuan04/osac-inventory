@echo off
cd /d "%~dp0"
powershell -NoProfile -Command "New-Item -ItemType Directory -Force backups | Out-Null; Copy-Item database\database.sqlite ('backups\database_' + (Get-Date -Format 'yyyy-MM-dd_HHmm') + '.sqlite')"
echo Tapos na ang backup. Tingnan ang folder na "backups".
pause
