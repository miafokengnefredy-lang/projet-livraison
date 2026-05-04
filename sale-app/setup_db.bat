@echo off
echo Suppression et recreation de la base de donnees E-Delivery Hub...

REM Chemin vers MySQL
set MYSQL_PATH="c:\wamp64\bin\mysql\mysql8.0.31\bin\mysql.exe"

REM Supprimer l'ancienne base si elle existe
%MYSQL_PATH% -u root -e "DROP DATABASE IF EXISTS e_delivery_hub;"

REM Creer la nouvelle base
%MYSQL_PATH% -u root -e "CREATE DATABASE e_delivery_hub;"

REM Importer le schema
%MYSQL_PATH% -u root e_delivery_hub < "c:\wamp64\www\Projet Prési\sale-app\sql\database.sql"

echo Base de donnees recreee avec succes !
pause