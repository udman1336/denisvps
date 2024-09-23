@echo off
cd /D "%~dp0"
setlocal enabledelayedexpansion

REM Generate a random serial number consisting of 9 digits
set "serial="
for /l %%i in (1,1,9) do (
    set /a digit=!random! %% 10
    set "serial=!serial!!digit!"
)

AMIDEWINx64.EXE /SS %serial%

exit
