@echo off
setlocal
cd /d "%~dp0"
powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "%~dp0commit-and-push.ps1"
set "EXIT_CODE=%ERRORLEVEL%"
echo.
if not "%EXIT_CODE%"=="0" (
  echo GitHub upload failed. Read the error above.
  pause
  exit /b %EXIT_CODE%
)
pause
exit /b 0
