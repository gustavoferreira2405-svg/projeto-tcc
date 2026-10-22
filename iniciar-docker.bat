@echo off
chcp 65001 >nul
title Sistema TCC - Docker

cd /d "%~dp0"

where docker >nul 2>&1 || (
    echo.
    echo  O Docker nao foi encontrado. Instale e abra o Docker Desktop antes.
    echo.
    pause
    exit /b 1
)

if not exist "backend\.env" (
    echo.
    echo  Falta o arquivo backend\.env. Copie backend\.env.example e preencha.
    echo.
    pause
    exit /b 1
)

docker compose --env-file backend\.env up -d --build
if errorlevel 1 (
    echo.
    echo  Os conteineres nao subiram. Veja o erro acima.
    echo.
    pause
    exit /b 1
)

echo.
echo  Sistema no ar em http://localhost:8080
echo  Para desligar: docker compose --env-file backend\.env down
echo.
start "" http://localhost:8080
