@echo off
pushd "%~dp0..\laravel\public"
call "%~dp0php.cmd" -S 127.0.0.1:8081 -t . "%~dp0..\laravel\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
popd
