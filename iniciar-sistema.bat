@echo off
chcp 65001 >nul
title Sistema TCC - iniciando

REM ---------------------------------------------------------------------
REM  Sobe as duas aplicacoes do projeto, cada uma em sua janela.
REM
REM  Existem dois servidores porque o projeto tem duas aplicacoes: a API em
REM  Laravel (pasta backend) e a interface em Vue (pasta frontend). Por isso
REM  o arquivo "artisan" nao esta na raiz: ele pertence ao Laravel, que vive
REM  dentro de backend.
REM
REM  Este .bat tambem contorna dois tropecos comuns no Windows:
REM    - o PHP fica em C:\dev\php84 e pode nao estar no PATH
REM    - o PowerShell bloqueia npm.ps1 por politica de execucao, entao
REM      chamamos npm.cmd, que nao passa por essa politica
REM
REM  O diretorio de cada janela e definido pelo /d do start, e nao por um
REM  "cd" dentro do comando: aspas aninhadas em "cmd /k" quebram silenciosamente.
REM ---------------------------------------------------------------------

set "PROJETO=%~dp0"
set "PHP=php"

REM Usa o PHP do PATH se existir; senao, o caminho conhecido da instalacao.
where php >nul 2>&1 || set "PHP=C:\dev\php84\php.exe"

if not exist "%PROJETO%backend\artisan" (
    echo.
    echo  ERRO: nao encontrei backend\artisan
    echo  Este arquivo precisa ficar na raiz do projeto, junto das pastas
    echo  backend e frontend.
    echo.
    pause
    exit /b 1
)

if not exist "%PROJETO%frontend\node_modules" (
    echo.
    echo  AVISO: frontend\node_modules nao existe.
    echo  Rode primeiro:  cd frontend  e depois  npm install
    echo.
    pause
    exit /b 1
)

echo.
echo  Subindo a API em Laravel...
start "API Laravel - porta 8000" /d "%PROJETO%backend" cmd /k %PHP% artisan serve

echo  Subindo a interface em Vue...
start "Interface Vue - porta 5173" /d "%PROJETO%frontend" cmd /k npm.cmd run dev

echo.
echo  Aguardando os servidores responderem...
timeout /t 12 /nobreak >nul

start http://localhost:5173

echo.
echo  ---------------------------------------------------------------
echo   Sistema no ar em http://localhost:5173
echo.
echo   Usuarios de exemplo: secao "Usuarios de exemplo" do README.
echo   As senhas ficam em SEED_SENHA_* no backend\.env.
echo.
echo   As duas janelas que abriram precisam ficar abertas. Fechar
echo   qualquer uma derruba a parte correspondente do sistema.
echo  ---------------------------------------------------------------
echo.
timeout /t 8 /nobreak >nul
