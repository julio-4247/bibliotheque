@echo off
setlocal

REM --- Dossiers principaux ---
set XAMPP_DIR=C:\xammp_amp
set APACHE_EXE=%XAMPP_DIR%\apache\bin\httpd.exe
set MYSQL_EXE=%XAMPP_DIR%\mysql\bin\mysqld.exe
set MYSQL_INI=%XAMPP_DIR%\mysql\bin\my.ini

REM --- Vérifier et démarrer Apache si nécessaire ---
tasklist /FI "IMAGENAME eq httpd.exe" | find /I "httpd.exe" >nul
if errorlevel 1 (
  echo Démarrage d'Apache...
  start "" "%APACHE_EXE%"
) else (
  echo Apache déjà démarré.
)

REM --- Vérifier et démarrer MySQL si nécessaire ---
tasklist /FI "IMAGENAME eq mysqld.exe" | find /I "mysqld.exe" >nul
if errorlevel 1 (
  echo Démarrage de MySQL...
  if exist "%MYSQL_INI%" (
    start "" "%MYSQL_EXE%" --defaults-file="%MYSQL_INI%"
  ) else (
    echo Fichier my.ini introuvable, lancement direct de MySQL...
    start "" "%MYSQL_EXE%"
  )
) else (
  echo MySQL déjà démarré.
)

REM --- Attendre un peu pour que les serveurs soient prêts ---
timeout /t 5 >nul

REM --- Ouvrir le navigateur sur ton projet ---
start "" "http://localhost/bibliotheque/"

endlocal
exit
