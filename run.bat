@echo off
rem The Terminal Cross (mira.ttc) desk on 127.0.0.1:43362
rem Opens in the ROM DECK Deck Host when it sits beside this ROM in a Pocket ROM
rem collection; otherwise starts standalone and opens in your browser.
rem Needs PHP 8+ (php on PATH, C:\xampp\php\php.exe, or SDK_IMPORT_PHP).
setlocal
cd /d "%~dp0"
set "PORT=43362"
if defined TTC_PORT set "PORT=%TTC_PORT%"

netstat -ano -p tcp | findstr /R /C:":%PORT% .*LISTENING" >nul && (
  echo The Terminal Cross: port %PORT% already has a listener, not starting a second one.
  exit /b 0
)

if exist "%~dp0..\..\Maker_CC\ROM_DECK\shell\deck_host.py" (
  python run-in-deck-host.py %*
) else (
  python run-standalone.py %*
)
if errorlevel 1 pause
