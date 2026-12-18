@echo off
chcp 65001 >nul
cd /d "%~dp0"
where php >nul 2>nul || (echo PHP est introuvable. Installez PHP 8.2+ puis ajoutez-le au PATH. & pause & exit /b 1)
if not exist .env (echo Fichier .env absent : copiez celui du dossier parent ^(..\.env^) dans ce dossier, puis relancez. & pause & exit /b 1)
php -r "exit(extension_loaded('pdo_mysql') ? 0 : 1);" || (echo Activez "extension=pdo_mysql" dans votre php.ini, puis relancez. & pause & exit /b 1)
rem Base MySQL de XAMPP (utilisateur root sans mot de passe). Prioritaire sur le fichier .env.
set "DATABASE_URL=mysql://root:@127.0.0.1:3306/crowdfunding?serverVersion=10.4.32-MariaDB&charset=utf8mb4"
if not exist vendor\autoload_runtime.php (
  if exist ..\vendor\autoload_runtime.php (
    echo Copie des dependances depuis le projet existant...
    robocopy ..\vendor vendor /E /NFL /NDL /NJH /NJS /NP >nul
  ) else (
    echo Installation des dependances avec Composer...
    call composer install
  )
)
if not exist vendor\autoload_runtime.php (echo Dependances absentes : lancez "composer install". & pause & exit /b 1)
php bin\preparer-mysql.php
if errorlevel 11 (pause & exit /b 1)
if errorlevel 10 (
  php bin\console app:maj-base || (pause & exit /b 1)
  php bin\console app:mots-de-passe
) else (
  if errorlevel 1 (pause & exit /b 1)
  php bin\console app:maj-base || (pause & exit /b 1)
)
rem Projets de demonstration supplementaires (ajoutes une seule fois).
php bin\console app:projets-demo
rem Photos du site : copie locale (une seule fois) pour un affichage meme sans internet.
php bin\console app:photos
if exist comptes-demo.txt echo Mots de passe des comptes : comptes-demo.txt
echo.
echo Application : http://localhost:8000   (Ctrl+C pour arreter)
start "" http://localhost:8000
php -d variables_order=EGPCS -S localhost:8000 -t public
pause
