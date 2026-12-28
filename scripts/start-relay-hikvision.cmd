@echo off
rem Keep the Hikvision attendance relay running (no admin rights needed).
rem Listens on the WireGuard tunnel address 10.8.0.2:18080 and forwards to
rem the attendance terminal at 192.168.10.101:80.
rem If the relay exits for any reason, restart it after a short pause.
setlocal
set PY=C:\Users\sizub\AppData\Local\Python\pythoncore-3.15-64\python.exe
if not exist "%PY%" set PY=C:\Users\sizub\.workbuddy-ai\binaries\python\versions\3.13.12\python.exe
if not exist "%PY%" set PY=python.exe
set SCRIPT=E:\wamp64\www\wsit-school-management-system\scripts\relay-hikvision.py
set LOG=E:\wamp64\www\wsit-school-management-system\storage\relay.log

if not exist "%SCRIPT%" (
  echo [%date% %time%] relay script missing: %SCRIPT% >> "%LOG%"
  exit /b 1
)

:loop
echo [%date% %time%] starting relay >> "%LOG%"
"%PY%" "%SCRIPT%" >> "%LOG%" 2>&1
set RC=%errorlevel%
echo [%date% %time%] relay exited with code %RC%; restarting in 5s >> "%LOG%"
rem A relay that fails immediately (e.g. port still held by another copy)
rem would otherwise spin; back off a little longer in that case.
if "%RC%"=="5" (
  timeout /t 30 /nobreak >nul
) else (
  timeout /t 5 /nobreak >nul
)
goto loop
