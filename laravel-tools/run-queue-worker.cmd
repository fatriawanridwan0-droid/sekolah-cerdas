@echo off
cd /d D:\sekolah-cerdas\laravel
:loop
..\laravel-tools\php.cmd artisan queue:work database --tries=3 --timeout=120 --sleep=2 >> storage\logs\queue-worker.log 2>&1
timeout /t 5 /nobreak >nul
goto loop
