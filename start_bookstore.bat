@echo off
setlocal
echo ========================================================
echo    KHOI DONG HE THONG WEBSITE BAN SACH BOOKSTORE
echo ========================================================
echo.

set "MYSQL_DIR=C:\xampp\mysql\bin"
set "MYSQL_INI=C:\xampp\mysql\bin\my.ini"
set "WINGET_PHP=C:\Users\Owner\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.2_Microsoft.Winget.Source_8wekyb3d8bbwe"
set "XAMPP_PHP=C:\xampp\php"

if exist "%WINGET_PHP%\php.exe" (
    set "PATH=%WINGET_PHP%;%MYSQL_DIR%;%PATH%"
) else (
    set "PATH=%XAMPP_PHP%;%MYSQL_DIR%;%PATH%"
)

echo 1. Kiem tra va khoi dong MySQL Server (XAMPP)...
netstat -ano | findstr ":3306 " | findstr "LISTENING" >nul
if %errorlevel%==0 (
    echo    [OK] MySQL XAMPP dang chay tren cong 3306.
) else (
    start "XAMPP MySQL Server" /min "%MYSQL_DIR%\mysqld.exe" --defaults-file="%MYSQL_INI%" --console
    timeout /t 3 /nobreak >nul
)

echo 2. Khoi dong Laravel Backend API (Port 8000)...
netstat -ano | findstr ":8000 " | findstr "LISTENING" >nul
if %errorlevel%==0 (
    echo    [OK] Backend API dang chay tren cong 8000.
) else (
    start "Laravel Backend API" /min cmd /k "cd /d A:\bookPHP\backend && php artisan serve --port=8000"
    timeout /t 2 /nobreak >nul
)

echo 3. Khoi dong Frontend Web Server (Port 3000)...
netstat -ano | findstr ":3000 " | findstr "LISTENING" >nul
if %errorlevel%==0 (
    echo    [OK] Frontend Web dang chay tren cong 3000.
) else (
    start "Frontend Web Client" /min cmd /k "cd /d A:\bookPHP\frontend && php -S 127.0.0.1:3000"
    timeout /t 1 /nobreak >nul
)

echo.
echo ========================================================
echo [HOAN TAT] He thong da san sang hoat dong:
echo - Website Khach Hang: http://127.0.0.1:3000
echo - Trang Quan Tri Admin: http://127.0.0.1:3000/admin/index.html
echo - Backend RESTful API: http://127.0.0.1:8000/api
echo.
echo Tai khoan dang nhap mau:
echo + Quan tri vien (Admin): admin / 123456
echo + Khach hang (Customer): khachhang1 / 123456
echo ========================================================
echo.
start http://127.0.0.1:3000
pause
