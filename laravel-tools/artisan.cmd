@echo off
pushd "%~dp0..\laravel"
call "%~dp0php.cmd" artisan %*
popd
