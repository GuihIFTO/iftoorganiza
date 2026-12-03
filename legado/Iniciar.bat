@echo off
cd /d "%~dp0"
python server.py
if errorlevel 1 (
  echo.
  echo Nao foi possivel iniciar. Verifique se o Python esta instalado e adicionado ao PATH.
  pause
)
