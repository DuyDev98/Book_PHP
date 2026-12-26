@echo off
setlocal
echo ========================================================
echo    KHOI DONG HE THONG WEBSITE BAN SACH BOOKSTORE
echo ========================================================
echo.

cd /d "%~dp0"

docker --version >nul 2>&1
if errorlevel 1 (
    echo [LOI] Docker chua duoc cai dat hoac khong co trong PATH.
    pause
    exit /b 1
)

docker compose version >nul 2>&1
if errorlevel 1 (
    echo [LOI] Docker Compose chua kha dung.
    pause
    exit /b 1
)

echo 1. Dang khoi dong Docker Compose...
docker compose up -d --build
if errorlevel 1 (
    echo [LOI] Khong the khoi dong duoc cac container.
    echo Hay mo Docker Desktop va thu lai.
    pause
    exit /b 1
)

echo.
echo 2. Dang cho Backend va Frontend san sang...
set "ready="
for /l %%i in (1,1,30) do (
    curl -fsS http://127.0.0.1:8000/up >nul 2>&1
    if not errorlevel 1 (
        set "ready=1"
        goto ready
    )
    timeout /t 2 /nobreak >nul
)

:ready
if not defined ready (
    echo [LOI] Backend chua phan hoi sau 60 giay.
    docker compose ps
    docker compose logs --tail=50 backend
    pause
    exit /b 1
)

echo.
echo ========================================================
echo [HOAN TAT] He thong da san sang hoat dong:
echo - Website Khach Hang: http://localhost:3000
echo - Trang Quan Tri Admin: http://localhost:3000/admin/index.html
echo - Backend RESTful API: http://localhost:8000/api
echo - MySQL: 127.0.0.1:3308
echo ========================================================
echo.
start http://localhost:3000
