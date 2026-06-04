@echo off
REM Delete old rules
netsh interface portproxy delete v4tov4 listenport=8080 listenaddress=0.0.0.0 >nul 2>&1
netsh interface portproxy delete v4tov4 listenport=8080 listenaddress=192.168.1.11 >nul 2>&1

REM Get WSL IP
for /f "tokens=2 delims=: " %%a in ('wsl -- ip -4 addr show eth0 ^| findstr "inet "') do set WSL_IP=%%a
set WSL_IP=%WSL_IP:/=%

REM Add port forward
netsh interface portproxy add v4tov4 listenport=8080 listenaddress=192.168.1.11 connectport=8080 connectaddress=%WSL_IP%

echo Port forward: 192.168.1.11:8080 -^> %WSL_IP%:8080