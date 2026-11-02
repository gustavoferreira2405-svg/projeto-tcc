@echo off
chcp 65001 >nul
title Sistema TCC - Tunel para o celular

where cloudflared >nul 2>&1 || (
    echo.
    echo  O cloudflared nao foi encontrado. Instale com o comando abaixo,
    echo  feche esta janela e abra de novo:
    echo.
    echo    winget install --id Cloudflare.cloudflared
    echo.
    pause
    exit /b 1
)

set "PORTA="
curl.exe -s -o nul http://localhost:8080 && set "PORTA=8080"
if not defined PORTA (
    curl.exe -s -o nul http://localhost:4173 && set "PORTA=4173"
)

if not defined PORTA (
    echo.
    echo  O sistema nao esta no ar. Suba antes com o iniciar-docker.bat, na
    echo  porta 8080, ou sem Docker com o npm run preview, na porta 4173.
    echo  O npm run dev, na porta 5173, nao aceita o endereco do tunel.
    echo.
    pause
    exit /b 1
)

echo.
echo  Abrindo o tunel para http://localhost:%PORTA%
echo.
echo  Procure abaixo a linha com https://...trycloudflare.com e abra esse
echo  endereco no navegador do celular.
echo.
echo  Enquanto esta janela estiver aberta, o sistema fica acessivel pela
echo  internet. Use so na demonstracao e feche a janela depois.
echo.
cloudflared tunnel --url http://localhost:%PORTA%
