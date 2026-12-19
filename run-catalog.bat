@echo off
rem Build the glass catalog + per-log extracts under work\ from a glass folder
rem (GLASS_LOGS_ROOT, or .\glass in this ROM). Only needed for the IMPORTS rooms.
setlocal
cd /d "%~dp0"
if not defined GLASS_LOGS_ROOT set "GLASS_LOGS_ROOT=%~dp0glass"
echo Building catalog from glass into work\
echo OT: %GLASS_LOGS_ROOT%\ot\conversations.json
echo NT: %GLASS_LOGS_ROOT%\nt
python tools\tree_core_catalog.py
if errorlevel 1 (
  echo catalog build failed
  exit /b 1
)
echo Done. catalog + glass extracts under work\
exit /b 0
