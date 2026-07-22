@echo off
setlocal
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0check-project.ps1"
if errorlevel 1 (
  echo.
  echo Project checks failed.
  pause
  exit /b 1
)
echo.
echo Project checks completed.
pause
