@echo off
rem Starts both portals: Docker, and Vite for each in a minimized window. What already runs is left alone.
setlocal
title ABM portals
set "ADMIN=%~dp0."
set "STUDENT=%~dp0..\abm_student"

docker info >nul 2>&1 && goto containers
echo Starting Docker Desktop. This can take a minute or two...
start "" "%ProgramFiles%\Docker\Docker\Docker Desktop.exe"
set tries=0
:wait
ping -n 4 127.0.0.1 >nul
docker info >nul 2>&1 && goto containers
set /a tries+=1
if %tries% lss 60 goto wait
echo Docker did not start. Open Docker Desktop, then run this file again.
pause
exit /b 1

:containers
echo Starting the containers...
docker compose --project-directory "%ADMIN%" up -d
if errorlevel 1 (
    echo The containers did not start. The reason is above.
    pause
    exit /b 1
)

call :vite 5173 "Vite Admin App" "%ADMIN%"
call :vite 5174 "Vite Student" "%STUDENT%"

echo.
echo Admin App:  http://127.0.0.1:8001
echo Student:    http://localhost:8003
echo.
echo Keep the two minimized Vite windows open while you work.
pause
exit /b 0

:vite
netstat -ano | findstr /r /c:":%1 .*LISTENING" >nul && echo %~2 is already running.&& exit /b 0
echo Starting %~2...
start %2 /min /d %3 cmd /k npm run dev
exit /b 0
